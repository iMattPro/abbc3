<?php
/**
 *
 * Advanced BBCode Box
 *
 * @copyright (c) 2013 Matt Friedman
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace vse\abbc3\event;

use phpbb\config\config;
use phpbb\config\db_text;
use phpbb\language\language;
use phpbb\routing\helper;
use phpbb\template\template;
use phpbb\user;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use vse\abbc3\core\bbcodes_display;
use vse\abbc3\core\bbcodes_help;
use vse\abbc3\core\bbcodes_config;
use vse\abbc3\ext;
use vse\abbc3\core\toolbar_registry;

/**
 * Event listener
 */
class listener implements EventSubscriberInterface
{
	/** @var bbcodes_config */
	protected $bbcodes_config;

	/** @var bbcodes_display */
	protected $bbcodes_display;

	/** @var bbcodes_help */
	protected $bbcodes_help;

	/** @var config */
	protected $config;

	/** @var db_text */
	protected $config_text;

	/** @var helper */
	protected $helper;

	/** @var language */
	protected $language;

	/** @var template */
	protected $template;

	/** @var user */
	protected $user;

	/** @var string */
	protected $phpbb_root_path;

	/** @var string */
	protected $php_ext;

	/** @var bool */
	protected $quick_reply = false;

	/** @var bool[] */
	protected $storage_reparsing = [];

	/** @var array|null Prepared source of the post quoted in the reply editor */
	private $prepared_post_quote;

	/** @var toolbar_registry */
	protected $toolbar_registry;

	/**
	 * Constructor
	 *
	 * @param bbcodes_config $bbcodes_config
	 * @param bbcodes_display $bbcodes_display
	 * @param bbcodes_help $bbcodes_help
	 * @param config $config
	 * @param db_text $db_text
	 * @param helper $helper
	 * @param language $language
	 * @param template $template
	 * @param user $user
	 * @param string $phpbb_root_path
	 * @param string $phpEx
	 * @param toolbar_registry $toolbar_registry Toolbar button registry
	 * @access public
	 */
	public function __construct(bbcodes_config $bbcodes_config, bbcodes_display $bbcodes_display, bbcodes_help $bbcodes_help, config $config, db_text $db_text, helper $helper, language $language, template $template, user $user, $phpbb_root_path, $phpEx, toolbar_registry $toolbar_registry)
	{
		$this->bbcodes_config = $bbcodes_config;
		$this->bbcodes_display = $bbcodes_display;
		$this->bbcodes_help = $bbcodes_help;
		$this->config = $config;
		$this->config_text = $db_text;
		$this->helper = $helper;
		$this->template = $template;
		$this->language = $language;
		$this->user = $user;
		$this->phpbb_root_path = $phpbb_root_path;
		$this->php_ext = $phpEx;
		$this->toolbar_registry = $toolbar_registry;
	}

	/**
	 * Assign functions defined in this class to event listeners in the core
	 *
	 * @return array
	 * @static
	 * @access public
	 */
	public static function getSubscribedEvents()
	{
		return [
			'core.user_setup'							=> 'load_language_on_setup',
			'core.page_header' 							=> 'load_google_fonts',
			'core.adm_page_header' 						=> 'load_google_fonts',

			'core.display_custom_bbcodes'				=> 'setup_custom_bbcodes',
			'core.display_custom_bbcodes_modify_sql'	=> 'custom_bbcode_modify_sql',
			'core.display_custom_bbcodes_modify_row'	=> 'display_custom_bbcodes',

			'core.text_formatter_s9e_parse_before'		=> 'allow_custom_bbcodes',
			'core.modify_text_for_storage_before'		=> 'begin_text_storage',
			'core.modify_text_for_storage_after'		=> 'end_text_storage',
			'core.text_formatter_s9e_configure_after'	=> ['configure_bbcodes', -1], // force the lowest priority
			'core.text_formatter_s9e_renderer_setup'	=> 'set_hidden_bbcode_params',

			'core.help_manager_add_block_after'			=> 'add_bbcode_faq',

			'core.viewtopic_modify_quick_reply_template_vars' 	=> 'set_quick_reply',
			'core.viewtopic_modify_page_title'			=> 'add_to_quickreply',
			'core.viewtopic_modify_post_row'			=> 'remove_hidden_attachments',
			'core.download_file_send_to_browser_before'	=> 'deny_hidden_attachment_download',
			'core.search_modify_post_row'				=> 'redact_hidden_search_text',
			'core.feed_modify_feed_row'					=> 'filter_feed_attachments',

			'core.posting_modify_post_data'				=> 'prepare_post_quote',
			'core.topic_review_modify_post_list'		=> 'prepare_topic_review_attachments',
			'core.topic_review_modify_row'				=> [['remove_hidden_review_attachments'], ['prepare_topic_review_quote']],
		] + (self::needs_attachment_sorting(PHPBB_VERSION) ? [
			'core.search_modify_rowset'					=> 'sort_attachments',
			'core.mcp_topic_modify_post_data'			=> 'sort_attachments',
		] : []);
	}

	/**
	 * Check whether core needs the attachment ordering workaround (PHPBB-17662).
	 *
	 * @param string $version phpBB version
	 * @return bool Whether to apply the attachment ordering workaround
	 */
	protected static function needs_attachment_sorting(string $version): bool
	{
		$fixed_version = phpbb_version_compare($version, '4.0.0-dev', '>=') ? '4.0.0-a3' : '3.3.18';
		return phpbb_version_compare($version, $fixed_version, '<');
	}

	/**
	 * Load common files during user setup
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @access public
	 */
	public function load_language_on_setup($event)
	{
		$lang_set_ext = $event['lang_set_ext'];
		$lang_set_ext[] = [
			'ext_name' => 'vse/abbc3',
			'lang_set' => 'abbc3',
		];
		$event['lang_set_ext'] = $lang_set_ext;
	}

	/**
	 * Load Google fonts data
	 * For injecting Google Font names into the template
	 *
	 * @return void
	 * @access public
	 */
	public function load_google_fonts()
	{
		if (!$this->config['allow_cdn'])
		{
			return;
		}

		/* @noinspection PhpParamsInspection assign_var accepts arrays, contrary to what it says */
		$this->template->assign_var('abbc3_google_fonts', $this->get_google_fonts());
	}

	/**
	 * Order phpBB’s custom BBCode query by BBCode ID.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @access public
	 */
	public function custom_bbcode_modify_sql($event)
	{
		$event->update_subarray('sql_ary', 'ORDER_BY', 'b.bbcode_id');
	}

	/**
	 * Assign the posting toolbar, font choices, and wizard URLs to the template.
	 *
	 * @return void
	 * @access public
	 */
	public function setup_custom_bbcodes()
	{
		$toolbar = $this->toolbar_registry->get_editor_buttons();
		$fonts = ext::ABBC3_BBCODE_FONTS;
		$google_fonts = $this->config['allow_cdn'] ? $this->get_google_fonts() : [];
		if ($google_fonts)
		{
			$fonts['ABBC3_GOOGLE_FONTS'] = $google_fonts;
		}
		$this->template->assign_vars([
			'ABBC3_BBCODE_ICONS'		=> $this->bbcodes_display->get_icons(),
			'ABBC3_BBCODE_FONTS'		=> $fonts,

			'S_ABBC3_BBCODES_BAR'		=> $this->config['abbc3_bbcode_bar'],
			'S_ABBC3_PIPES'				=> !empty($this->config['abbc3_pipes']),

			'UA_ABBC3_BBVIDEO_WIZARD'	=> $this->helper->route('vse_abbc3_bbcode_wizard', ['mode' => 'bbvideo']),
			'UA_ABBC3_PIPES_WIZARD'		=> $this->helper->route('vse_abbc3_bbcode_wizard', ['mode' => 'pipes']),
			'UA_ABBC3_URL_WIZARD'		=> $this->helper->route('vse_abbc3_bbcode_wizard', ['mode' => 'url']),
		]);
		foreach ($toolbar['primary'] as $button)
		{
			$this->template->assign_block_vars('abbc3_primary', $this->template_button($button));
		}
		foreach ($toolbar['more'] as $button)
		{
			$this->template->assign_block_vars('abbc3_more', $this->template_button($button));
		}
	}

	/**
	 * Return normalized, sorted Google Font names shared by CSS and editor menus.
	 *
	 * @return string[] Configured Google Font family names
	 */
	protected function get_google_fonts()
	{
		$fonts = json_decode($this->config_text->get('abbc3_google_fonts') ?? '', true);
		if (!is_array($fonts))
		{
			return [];
		}

		$fonts = array_values(array_unique(array_filter(array_map('trim', $fonts), 'strlen')));
		natcasesort($fonts);
		return array_values($fonts);
	}

	/**
	 * Update phpBB’s button data and register available custom buttons in the editor.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @access public
	 */
	public function display_custom_bbcodes($event)
	{
		if (!$this->config['abbc3_bbcode_bar'])
		{
			return;
		}

		$custom = $this->bbcodes_display->display_custom_bbcodes($event['custom_tags'], $event['row']);
		$event['custom_tags'] = $custom;
		if (!empty($custom['S_CUSTOM_BBCODE_ALLOWED']))
		{
			$name = strtolower(rtrim($event['row']['bbcode_tag'], '='));
			$type = $name === 'font' ? 'font' : 'button';
			$action = $name === 'bbvideo' ? 'wizard' : '';
			$this->toolbar_registry->add_custom([
				'type' => $type,
				'name' => $name,
				'label' => html_entity_decode($custom['BBCODE_HELPLINE'], ENT_QUOTES, 'UTF-8'),
				'open' => $this->custom_open($name, $custom['ABBC3_OPEN']),
				'close' => $custom['ABBC3_CLOSE'],
				'accesskey' => '',
				'condition' => '',
				'action' => $action,
				'tag' => $event['row']['bbcode_tag'],
				'bbcode_id' => (int) $event['row']['bbcode_id'],
				'native_font_icon' => $custom['BBCODE_FONT_ICON'] ?? '',
			]);
		}
	}

	/**
	 * Get the opening markup used when the editor inserts a custom BBCode.
	 *
	 * @param string $name Normalized BBCode name
	 * @param string $fallback Opening markup from the saved definition
	 * @return string Opening markup to insert
	 */
	protected function custom_open($name, $fallback)
	{
		$defaults = [
			'align' => '[align=center]',
			'float' => '[float=left]',
			'dir' => '[dir=' . strrev($this->user->lang['DIRECTION'] ?? 'ltr') . ']',
			'marq' => '[marq=left]',
			'highlight' => '[highlight=yellow]',
			'glow' => '[glow=red]',
			'shadow' => '[shadow=blue]',
			'dropshadow' => '[dropshadow=blue]',
			'blur' => '[blur=blue]',
			'mod' => '[mod=' . ($this->user->data['username'] ?? '') . ']',
		];
		return $defaults[$name] ?? $fallback;
	}

	/**
	 * Map a toolbar button definition to the posting template variables.
	 *
	 * @param array $button Toolbar button definition
	 * @return array Template variables for the button
	 */
	protected function template_button(array $button)
	{
		$core_aliases = [
			'core:bold' => 'b',
			'core:italic' => 'i',
			'core:underline' => 'u',
			'core:list' => 'list',
			'core:list_ordered' => 'list=',
			'core:list_item' => '*',
			'core:color' => 'color',
		];

		return [
			'KEY' => $button['key'],
			'TYPE' => $button['type'],
			'NAME' => $button['name'],
			'BBCODE_TAG' => $button['tag'] ?? ($core_aliases[$button['key']] ?? (strpos($button['key'], 'core:') === 0 ? $button['name'] : '')),
			'LABEL' => $button['label'],
			'OPEN' => $button['open'] ?? '',
			'CLOSE' => $button['close'] ?? '',
			'ACCESSKEY' => $button['accesskey'] ?? '',
			'CONDITION' => $button['condition'] ?? '',
			'ICON' => $button['icon'] ?? $button['name'],
			'FONT_ICON' => $button['font_icon'] ?? '',
			'NATIVE_FONT_ICON' => $button['native_font_icon'] ?? '',
			'ACTION' => $button['action'] ?? '',
		];
	}

	/**
	 * Allow custom BBCodes based on user's group memberships
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @access public
	 */
	public function allow_custom_bbcodes($event)
	{
		if (!end($this->storage_reparsing))
		{
			$this->bbcodes_display->allow_custom_bbcodes($event['parser']);
		}
	}

	/**
	 * Suspend group restrictions while phpBB reparses stored text.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 */
	public function begin_text_storage($event): void
	{
		$this->storage_reparsing[] = strpos($event['mode'], 'text_reparser.') === 0;
	}

	/**
	 * Clear the reparse context when phpBB finishes storing the text.
	 *
	 * @return void
	 */
	public function end_text_storage(): void
	{
		array_pop($this->storage_reparsing);
	}

	/**
	 * Configure TextFormatter powered PlugIns and BBCodes
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @access public
	 */
	public function configure_bbcodes($event)
	{
		$configurator = $event['configurator'];
		$configurator->registeredVars['abbc3.pipes_enabled'] = $this->config['abbc3_pipes'];
		$configurator->registeredVars['abbc3.auto_video_enabled'] = $this->config['abbc3_auto_video'];

		$this->bbcodes_config->pipes($configurator);
		$this->bbcodes_config->bbvideo($configurator);
		$this->bbcodes_config->auto_video($configurator);
	}

	/**
	 * Set [hidden] BBCode parameters for anonymous users,
	 * sets the register and login with redirect URLs.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @access public
	 */
	public function set_hidden_bbcode_params($event)
	{
		if (ANONYMOUS !== (int) $this->user->data['user_id'])
		{
			return;
		}

		$urls = [
			'U_LOGIN' => append_sid("{$this->phpbb_root_path}ucp.$this->php_ext", 'mode=login&redirect=' . rawurlencode($this->user->page['page'])),
			'U_REGISTER' => append_sid("{$this->phpbb_root_path}ucp.$this->php_ext", 'mode=register'),
		];

		$this->bbcodes_display->set_renderer_params($event['renderer'], $urls);
	}

	/**
	 * Remove private content from a search result before phpBB generates plain text.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 */
	public function redact_hidden_search_text($event)
	{
		$row = $event['row'];
		$text = $this->bbcodes_display->redact_hidden_search_text($row['post_text'], $row['bbcode_uid']);
		$event->update_subarray('row', 'post_text', $text);
	}

	/**
	 * Filter attachments before phpBB renders the feed item.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 */
	public function filter_feed_attachments($event): void
	{
		$event['row'] = $this->bbcodes_display->filter_feed_attachments($event['row'], $event['feed']->get('text'));
	}

	/** Return phpBB's missing-attachment response for files hidden from this viewer. */
	public function deny_hidden_attachment_download($event): void
	{
		if ($this->bbcodes_display->is_hidden_attachment($event['attachment']))
		{
			trigger_error('ERROR_NO_ATTACHMENT');
		}
	}

	/**
	 * Apply quote permissions to the source post before phpBB decodes it.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 */
	public function prepare_post_quote($event)
	{
		$post_data = $event['post_data'];
		if ($event['mode'] !== 'quote' || !isset($post_data['post_text'], $post_data['bbcode_uid']))
		{
			return;
		}

		$text = $this->bbcodes_display->prepare_quote_text($post_data['post_text'], $post_data['bbcode_uid'], $this->language->lang('ABBC3_HIDDEN_ON'));
		$this->prepared_post_quote = [
			'source' => [(int) $event['post_id'], $post_data['post_text'], $post_data['bbcode_uid']],
			'text' => $text,
		];
		$event->update_subarray('post_data', 'post_text', $text);
	}

	/**
	 * Apply permissions to Insert quote text while preserving the rendered message.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 */
	public function prepare_topic_review_quote($event)
	{
		if (empty($event['post_row']['DECODED_MESSAGE']))
		{
			return;
		}

		$row = $event['row'];
		$source = [(int) $row['post_id'], $row['post_text'], $row['bbcode_uid']];
		$text = ($this->prepared_post_quote['source'] ?? null) === $source
			? $this->prepared_post_quote['text']
			: $this->bbcodes_display->prepare_quote_text($row['post_text'], $row['bbcode_uid'], $this->language->lang('ABBC3_HIDDEN_ON'));
		if ($text === $row['post_text'])
		{
			return;
		}

		$text = censor_text($text);
		decode_message($text, $row['bbcode_uid']);
		$event->update_subarray('post_row', 'DECODED_MESSAGE', bbcode_nl2br($text));
	}

	/**
	 * Keep inline attachment indexes aligned with viewtopic.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @access public
	 */
	public function sort_attachments($event)
	{
		$attachments = $event['attachments'];

		foreach ($attachments as &$post_attachments)
		{
			if (count($post_attachments) < 2)
			{
				continue;
			}

			usort($post_attachments, static function ($a, $b) {
				return (int) $b['attach_id'] <=> (int) $a['attach_id'];
			});
		}
		unset($post_attachments);

		$event['attachments'] = $attachments;
	}

	/**
	 * Give the review row access to its remaining attachments after phpBB resolves inline indexes.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 */
	public function prepare_topic_review_attachments($event)
	{
		if (empty($event['attachments']))
		{
			return;
		}
		if (self::needs_attachment_sorting(PHPBB_VERSION))
		{
			$this->sort_attachments($event);
		}

		$attachments = $event['attachments'];
		$rowset = $event['rowset'];
		foreach ($attachments as $post_id => &$post_attachments)
		{
			if (isset($rowset[$post_id]))
			{
				$rowset[$post_id]['abbc3_review_attachments'] =& $post_attachments;
			}
		}
		unset($post_attachments);
		$event['attachments'] = $attachments;
		$event['rowset'] = $rowset;
	}

	/**
	 * Filter the detached list before phpBB appends it to the review row.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 */
	public function remove_hidden_review_attachments($event)
	{
		$row = $event['row'];
		if (empty($row['abbc3_review_attachments']))
		{
			return;
		}

		$post_id = $row['post_id'];
		$attachments = $this->bbcodes_display->remove_hidden_attachments([$post_id => $row['abbc3_review_attachments']], $row);
		// The event row holds a reference to the list phpBB will render.
		$row['abbc3_review_attachments'] = $attachments[$post_id];
		$event->update_subarray('post_row', 'S_HAS_ATTACHMENTS', !empty($attachments[$post_id]));
	}

	/**
	 * Remove hidden inline attachments left behind as detached attachments.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @access public
	 */
	public function remove_hidden_attachments($event)
	{
		$post_id = $event['row']['post_id'];
		$attachments = $this->bbcodes_display->remove_hidden_attachments($event['attachments'], $event['row']);

		$has_attachments = !empty($attachments[$post_id]);

		$event['attachments'] = $attachments;
		$event->update_subarray('post_row', 'S_HAS_ATTACHMENTS', $has_attachments);
		$event->update_subarray('post_row', 'S_MULTIPLE_ATTACHMENTS', $has_attachments && count($attachments[$post_id]) > 1);
	}

	/**
	 * Add ABBC3 BBCodes to the BBCode FAQ after the HELP_BBCODE_BLOCK_OTHERS block
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @access public
	 */
	public function add_bbcode_faq($event)
	{
		if ($event['block_name'] === 'HELP_BBCODE_BLOCK_OTHERS')
		{
			$this->bbcodes_help->faq();
		}
	}

	/**
	 * If Quick Reply allowed, set our quick_reply property.
	 * Added a compatibility check for Quick Reply Reloaded (qr_bbcode).
	 *
	 * @return void
	 * @access public
	 */
	public function set_quick_reply()
	{
		$this->quick_reply = $this->config['abbc3_qr_bbcodes'] && !$this->config['qr_bbcode'];
	}

	/**
	 * Add BBCodes to Quick Reply.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @access public
	 */
	public function add_to_quickreply($event)
	{
		if ($this->quick_reply)
		{
			$this->language->add_lang('posting');
			$this->template->assign_var('S_ABBC3_QUICKREPLY', true);
			$this->template->assign_vars($this->bbcodes_display->bbcode_statuses($event['forum_id']));
		}
	}
}
