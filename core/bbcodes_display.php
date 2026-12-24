<?php
/**
 *
 * Advanced BBCode Box
 *
 * @copyright (c) 2013 Matt Friedman
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace vse\abbc3\core;

use phpbb\auth\auth;
use phpbb\config\config;
use phpbb\db\driver\driver_interface;
use phpbb\extension\manager;
use phpbb\textformatter\s9e\parser;
use phpbb\textformatter\s9e\renderer;
use phpbb\user;
use s9e\TextFormatter\Utils;

/**
 * ABBC3 core BBCodes display class
 */
class bbcodes_display
{
	private const SEARCH_REDACTION_PLACEHOLDER = ' ';

	/** @var array|null */
	protected $icon_sets;

	/** @var auth */
	protected $auth;

	/** @var config */
	protected $config;

	/** @var driver_interface */
	protected $db;

	/** @var manager */
	protected $extension_manager;

	/** @var user */
	protected $user;

	/** @var toolbar_repository */
	protected $toolbar_repository;

	/** @var array */
	protected $memberships;

	/** @var array */
	protected $render_params_set = [];

	/**
	 * Constructor
	 *
	 * @param auth                    $auth               Auth object
	 * @param config                  $config             Config object
	 * @param driver_interface        $db                 Database connection
	 * @param manager                 $extension_manager  Extension manager object
	 * @param user                    $user               User object
	 * @param toolbar_repository $toolbar_repository Toolbar layout and group rules
	 * @access public
	 */
	public function __construct(auth $auth, config $config, driver_interface $db, manager $extension_manager, user $user, toolbar_repository $toolbar_repository)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->extension_manager = $extension_manager;
		$this->user = $user;
		$this->toolbar_repository = $toolbar_repository;
	}

	/**
	 * Add group permissions and insertion markup to custom BBCode template data.
	 *
	 * @param array $custom_tags Template data of the bbcode
	 * @param array $row         The data of the bbcode
	 * @return array Update template data of the bbcode
	 * @access public
	 */
	public function display_custom_bbcodes($custom_tags, $row)
	{
		$groups = $this->toolbar_repository->get_group_ids((int) $row['bbcode_id']);
		$custom_tags['S_CUSTOM_BBCODE_ALLOWED'] = !$groups || $this->user_in_bbcode_group($groups);
		$tag = rtrim($row['bbcode_tag'], '=');
		$match = $row['bbcode_match'] ?? '';
		$parameterized = $tag !== $row['bbcode_tag'] || preg_match('/^\[' . preg_quote($tag, '/') . '\s*=/i', ltrim($match));
		$custom_tags['ABBC3_OPEN'] = '[' . $tag . ($parameterized ? '=' : '') . ']';
		$custom_tags['ABBC3_CLOSE'] = !isset($row['bbcode_match']) || stripos($row['bbcode_match'], '[/' . $tag . ']') !== false ? '[/' . $tag . ']' : '';

		return $custom_tags;
	}

	/**
	 * Disable custom BBCodes restricted by the current group rules.
	 *
	 * @param parser $service Object from the text_formatter.parser service
	 * @return void
	 */
	public function allow_custom_bbcodes(parser $service)
	{
		foreach ($this->restricted_bbcodes() as $bbcode_name)
		{
			$service->disable_bbcode($bbcode_name);
		}
	}

	/**
	 * Get the custom BBCodes the current user cannot use.
	 *
	 * @return string[] Names of restricted custom BBCodes
	 */
	protected function restricted_bbcodes(): array
	{
		$restricted = [];
		foreach ($this->toolbar_repository->get_all_group_rules() as $bbcode_name => $groups)
		{
			if (!$this->user_in_bbcode_group($groups))
			{
				$restricted[] = rtrim($bbcode_name, '=');
			}
		}
		return $restricted;
	}

	/**
	 * Prepare a stored post for quoting with the current user's BBCode permissions.
	 *
	 * @param string $text Stored post text in TextFormatter or legacy BBCode format
	 * @param string $uid Post BBCode UID used to match legacy tags
	 * @param string $label Localized label for omitted content
	 * @return string Quote source with restricted BBCode markers stripped and hidden content redacted as needed
	 */
	public function prepare_quote_text(string $text, string $uid, string $label): string
	{
		$restricted = array_fill_keys(array_map('strtolower', $this->restricted_bbcodes()), true);
		if (isset($restricted['hidden']) || !$this->can_view_hidden_content())
		{
			$text = $this->redact_hidden_text($text, $uid, ' (' . $label . ') ');
		}
		if (!$restricted || $text === '')
		{
			return $text;
		}

		if (!preg_match('#^<[rt][ >]#', $text))
		{
			if ($uid === '')
			{
				return $text;
			}
			$pattern = '#\[/?([\w-]+)(?:=[^\]]*)?:' . preg_quote($uid, '#') . '\]#i';
			return preg_replace_callback($pattern, static function ($match) use ($restricted) {
				return isset($restricted[strtolower($match[1])]) ? '' : $match[0];
			}, $text);
		}

		// s9e stores paired BBCode syntax in s/e elements and standalone syntax as the entire tag body.
		$marker = '<([se])>\[/?([\w-]+)(?=[\]\s=:/])[^<]*\]</\1>';
		// Match up to the XML closing tag because quoted BBCode attributes can contain brackets.
		$standalone = '<([A-Z][A-Z0-9_:-]*)(?: [^>]*)?>\[([\w-]+)(?=[\]\s=:/])[^<>]*\]</\3>';
		return preg_replace_callback('#' . $marker . '|' . $standalone . '#', static function ($match) use ($restricted) {
			$bbcode = strtolower($match[4] ?? $match[2]);
			return ($match[3] ?? '') !== 'CODE' && isset($restricted[$bbcode]) ? '' : $match[0];
		}, $text);
	}

	/**
	 * Set parameter variables for use in bbcode templates
	 *
	 * @param renderer $renderer
	 * @param array $params Key-value pairs for renderer parameters
	 * @return void
	 */
	public function set_renderer_params($renderer, $params)
	{
		$params_to_set = array_diff_key($params, $this->render_params_set);

		if ($params_to_set)
		{
			$renderer->get_renderer()->setParameters($params_to_set);
			$this->render_params_set = array_merge($this->render_params_set, $params_to_set);
		}
	}

	/**
	 * Remove inline attachments inside [hidden] for guests and bots.
	 *
	 * @param array $attachments Parsed attachments grouped by post ID
	 * @param array $row Post row containing original parsed text
	 * @return array
	 */
	public function remove_hidden_attachments(array $attachments, array $row)
	{
		if ($this->can_view_hidden_content() || empty($row['post_text']))
		{
			return $attachments;
		}

		$post_id = $row['post_id'];
		foreach ($this->hidden_attachment_indexes($row['post_text']) as $index)
		{
			unset($attachments[$post_id][(int) $index]);
		}

		return $attachments;
	}

	/** Check whether the requested post attachment is hidden from the current viewer. */
	public function is_hidden_attachment(array $attachment): bool
	{
		if ($this->can_view_hidden_content() || $attachment['in_message'] || $attachment['is_orphan'])
		{
			return false;
		}

		// Read the post and its inline index together. Viewtopic orders attachments by descending ID.
		$sql = 'SELECT p.post_text, p.bbcode_uid, (
				SELECT COUNT(*)
				FROM ' . ATTACHMENTS_TABLE . ' a
				WHERE a.post_msg_id = p.post_id
					AND a.in_message = 0
					AND a.attach_id > ' . (int) $attachment['attach_id'] . '
			) AS attachment_index
			FROM ' . POSTS_TABLE . ' p
			WHERE p.post_id = ' . (int) $attachment['post_msg_id'];
		$result = $this->db->sql_query($sql);
		$post = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$post)
		{
			return false;
		}
		$hidden_indexes = $this->hidden_attachment_indexes($post['post_text'], $post['bbcode_uid']);
		return in_array((int) $post['attachment_index'], array_map('intval', $hidden_indexes), true);
	}

	/**
	 * Suppress attachments when phpBB would append hidden files to a guest feed item.
	 *
	 * @param array $row Feed item data
	 * @param string $text_key Row key containing the parsed post text
	 * @return array Feed item data with attachment fields adjusted when needed
	 */
	public function filter_feed_attachments(array $row, $text_key): array
	{
		if ($this->can_view_hidden_content() || empty($row['post_attachment']) || empty($row[$text_key])
			|| !$this->hidden_attachment_indexes($row[$text_key]))
		{
			return $row;
		}

		$row['post_attachment'] = 0;
		$row[$text_key] = Utils::removeTag($row[$text_key], 'ATTACHMENT');
		return $row;
	}

	/**
	 * Find attachment indexes referenced inside [hidden] with no visible reference.
	 *
	 * @param string $text Parsed TextFormatter markup or legacy post text
	 * @param string $uid Post BBCode UID for legacy markup
	 * @return string[] Index values with hidden references only
	 */
	protected function hidden_attachment_indexes(string $text, string $uid = ''): array
	{
		if ($uid !== '' && stripos($text, '[hidden:' . $uid . ']') !== false && !preg_match('#^<[rt][ >]#', $text))
		{
			$pattern = '#\[attachment=([0-9]+):' . preg_quote($uid, '#') . '\]#i';
			preg_match_all($pattern, $text, $all);
			preg_match_all($pattern, $this->redact_hidden_text($text, $uid, null), $visible);
			return array_diff($all[1], $visible[1]);
		}

		$indexes = Utils::getAttributeValues($text, 'ATTACHMENT', 'index');
		return $indexes ? array_diff($indexes, Utils::getAttributeValues(Utils::removeTag($text, 'HIDDEN'), 'ATTACHMENT', 'index')) : [];
	}

	/**
	 * Remove hidden content from search results for guests and bots.
	 *
	 * @param string $text Stored post text in TextFormatter or legacy BBCode format
	 * @param string $uid Post BBCode UID used to match legacy tags
	 * @return string Post text with hidden content removed for guests and bots, or an empty string if redaction fails
	 */
	public function redact_hidden_search_text($text, $uid)
	{
		return $this->can_view_hidden_content() ? $text : $this->redact_hidden_text($text, $uid, null);
	}

	/**
	 * Remove hidden content, optionally keeping the login notice in rendered results.
	 *
	 * @param string $text Post text
	 * @param string $uid Post BBCode UID used to match legacy tags
	 * @param string|null $replacement Replacement text, or null to remove hidden content
	 * @return string Redacted post text, or an empty string if redaction fails
	 */
	protected function redact_hidden_text(string $text, string $uid, $replacement): string
	{
		if (preg_match('#^<[rt][ >]#', $text))
		{
			if (!preg_match('#<HIDDEN[\s/>]#', $text))
			{
				return $text;
			}

			try
			{
				$dom = new \DOMDocument();
				if (!$dom->loadXML($text, LIBXML_NONET | LIBXML_PARSEHUGE | LIBXML_NOERROR | LIBXML_NOWARNING))
				{
					return '';
				}

				$xpath = new \DOMXPath($dom);
				$hidden_blocks = $xpath->query('//HIDDEN[not(ancestor::HIDDEN)]');
				if ($hidden_blocks === false)
				{
					return '';
				}

				foreach ($hidden_blocks as $hidden)
				{
					if ($replacement === null)
					{
						$hidden->textContent = self::SEARCH_REDACTION_PLACEHOLDER;
					}
					else
					{
						$hidden->parentNode->replaceChild($dom->createTextNode($replacement), $hidden);
					}
				}

				$redacted = $dom->saveXML($dom->documentElement);
			}
			catch (\DOMException $e)
			{
				return '';
			}

			return $redacted === false ? '' : Utils::encodeUnicodeSupplementaryCharacters($redacted);
		}

		if ($uid === '' || stripos($text, '[hidden:' . $uid . ']') === false)
		{
			return $text;
		}

		$parts = preg_split('#(\[/?hidden:' . preg_quote($uid, '#') . '\])#i', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
		$replacement = htmlspecialchars($replacement ?? self::SEARCH_REDACTION_PLACEHOLDER, ENT_COMPAT, 'UTF-8');
		$visible = '';
		$depth = 0;
		foreach ($parts as $index => $part)
		{
			if ($index % 2)
			{
				if ($part[1] === '/')
				{
					$depth = max(0, $depth - 1);
				}
				else
				{
					if ($depth === 0)
					{
						$visible .= $replacement;
					}
					$depth++;
				}
			}
			else if ($depth === 0)
			{
				$visible .= $part;
			}
		}

		return $visible;
	}

	/**
	 * Check whether the current viewer can read content inside [hidden].
	 *
	 * @return bool True for signed-in users other than bots
	 */
	protected function can_view_hidden_content()
	{
		return ANONYMOUS !== (int) $this->user->data['user_id'] && empty($this->user->data['is_bot']);
	}

	/**
	 * Determine if a user is in a group allowed to use a custom BBCode
	 *
	 * @param string|array $group_ids Allowed group IDs, comma separated string or array
	 * @return bool Return true if allowed to use BBCode
	 * @access public
	 */
	public function user_in_bbcode_group($group_ids = '')
	{
		if ($group_ids)
		{
			// Convert string to an array
			if (!is_array($group_ids))
			{
				$group_ids = explode(',', $group_ids);
			}

			// Load the user's group memberships
			$this->load_memberships();

			return (bool) count(array_intersect($this->memberships, $group_ids));
		}

		// If we get here, there were no group restrictions so everyone can use this BBCode
		return true;
	}

	/**
	 * Check the current user’s group access to a custom BBCode.
	 *
	 * @param int $bbcode_id Custom BBCode ID
	 * @return bool True if the user can use the BBCode
	 */
	public function user_can_use_bbcode($bbcode_id)
	{
		return $this->user_in_bbcode_group($this->toolbar_repository->get_group_ids($bbcode_id));
	}

	/**
	 * Get paths/names to ABBC3's BBCode icons.
	 * Search in ABBC3's icons dir and also the core's images dir.
	 *
	 * @return array Array of icon paths: ['foo' => './ext/vse/abbc3/images/icons/foo.png']
	 * @access public
	 */
	public function get_icons()
	{
		if ($this->icon_sets === null)
		{
			$paths = toolbar_icons::discover($this->extension_manager)['paths'];
			$this->icon_sets = [
				'png' => $paths['png'] + $paths['svg'],
				'svg' => $paths['svg'] + $paths['png'],
			];
		}

		$type = $this->config['abbc3_icons_type'] === 'svg' ? 'svg' : 'png';
		return $this->icon_sets[$type];
	}

	/**
	 * Load this user's group memberships if it's not cached already
	 *
	 * @return void
	 * @access protected
	 */
	protected function load_memberships()
	{
		if ($this->memberships !== null)
		{
			return;
		}

		$this->memberships = [];
		$sql = 'SELECT group_id
			FROM ' . USER_GROUP_TABLE . '
			WHERE user_id = ' . (int) $this->user->data['user_id'] . '
			AND user_pending = 0';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$this->memberships[] = $row['group_id'];
		}
		$this->db->sql_freeresult($result);
	}

	/**
	 * Set BBCode statuses for posting IMG, URL, FLASH and QUOTE in a forum.
	 *
	 * @param int $forum_id The forum identifier
	 * @return array An array containing booleans for each BBCode status
	 */
	public function bbcode_statuses($forum_id)
	{
		$bbcode_status = $this->config['allow_bbcode'] && $this->auth->acl_get('f_bbcode', $forum_id);
		$url_status = $this->config['allow_post_links'];
		$img_status = $flash_status = false;
		$quote_status = true;

		if ($bbcode_status)
		{
			$img_status = $this->auth->acl_get('f_img', $forum_id);
			$flash_status = $this->auth->acl_get('f_flash', $forum_id) && $this->config['allow_post_flash'];

			display_custom_bbcodes();
		}

		return [
			'S_BBCODE_ALLOWED' => $bbcode_status,
			'S_BBCODE_IMG'     => $img_status,
			'S_BBCODE_FLASH'   => $flash_status,
			'S_BBCODE_QUOTE'   => $quote_status,
			'S_LINKS_ALLOWED'  => $url_status,
		];
	}
}
