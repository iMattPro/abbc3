<?php
/**
*
* Advanced BBCode Box
*
* @copyright (c) 2014 Matt Friedman
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vse\abbc3\core;

class bbcodes_test extends \phpbb_database_test_case
{
	protected static function setup_extensions()
	{
		return ['vse/abbc3'];
	}

	/** @var \PHPUnit\Framework\MockObject\MockObject|\phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\user */
	protected $user;

	/** @var \phpbb_mock_extension_manager */
	protected $ext_manager;

	public function getDataSet()
	{
		return $this->createXMLDataSet(__DIR__ . '/fixtures/user_group.xml');
	}

	protected function setUp(): void
	{
		global $phpbb_extension_manager, $phpbb_root_path, $phpEx;

		parent::setUp();

		$this->auth = $this->createMock('\phpbb\auth\auth');
		$this->config = new \phpbb\config\config(['abbc3_icons_type' => 'png']);
		$this->db = $this->new_dbal();
		$lang_loader = new \phpbb\language\language_file_loader($phpbb_root_path, $phpEx);
		$lang = new \phpbb\language\language($lang_loader);
		$this->user = new \phpbb\user($lang, '\phpbb\datetime');
		$phpbb_extension_manager = $this->ext_manager = new \phpbb_mock_extension_manager($phpbb_root_path,
			[
				'vse/abbc3' => [
					'ext_name' => 'vse/abbc3',
					'ext_active' => '1',
					'ext_path' => 'ext/vse/abbc3/',
				],
			]);
	}

	/**
	 * Create a BBCode display service for the test fixture.
	 *
	 * @param \vse\abbc3\core\toolbar_repository|null $repository Optional toolbar repository
	 * @return \vse\abbc3\core\bbcodes_display BBCode display service
	 */
	protected function bbcodes_manager(?toolbar_repository $repository = null)
	{
		$repository = $repository ?? $this->createMock(toolbar_repository::class);
		return new \vse\abbc3\core\bbcodes_display($this->auth, $this->config, $this->db, $this->ext_manager, $this->user, $repository);
	}

	public function bbcode_data()
	{
		return [
			1 => [
				'bbcode_tag'	=> 'sup',
				'bbcode_id'		=> 1,
				'group_ids'		=> [],
			],
			2 => [
				'bbcode_tag'	=> 'sub',
				'bbcode_id'		=> 2,
				'group_ids'		=> [2],
			],
			3 => [
				'bbcode_tag'	=> 'mod',
				'bbcode_id'		=> 3,
				'group_ids'		=> [3, 4, 5],
			],
		];
	}

	public function allowed_bbcodes_data()
	{
		$bbcode_data = $this->bbcode_data();

		return [
			[
				2, // Allowed: user 2 is member of group 2 and 6
				$bbcode_data[1], // All groups allowed
				false,
			],
			[
				2, // Allowed: user 2 is member of group 2 and 6
				$bbcode_data[2], // Group 2 allowed only
				false,
			],
			[
				2, // Disallowd: user 2 is member of group 2 and 6
				$bbcode_data[3], // Groups 3,4,5 allowed only
				true,
			],
		];
	}

	/**
	 * Test the allow_custom_bbcodes method is calling disable_bbcode()
	 * on registered bbcodes for users not in a group allowed to use it.
	 *
	 * @dataProvider allowed_bbcodes_data
	 * @param $user_id
	 * @param $data
	 * @param $disable
	 */
	public function test_allow_custom_bbcodes($user_id, $data, $disable)
	{
		$repository = $this->createMock(\vse\abbc3\core\toolbar_repository::class);
		$repository->method('get_all_group_rules')->willReturn([
			$data['bbcode_tag'] => $data['group_ids'],
		]);

		/** @var \phpbb\textformatter\s9e\parser|\PHPUnit\Framework\MockObject\MockObject $service */
		$service = $this->createMock('\phpbb\textformatter\s9e\parser');
		$service->expects($disable ? self::once() : self::never())
			->method('disable_bbcode')
			->with($data['bbcode_tag']);
		$this->user->data['user_id'] = $user_id;

		$bbcodes_manager = $this->bbcodes_manager($repository);

		$bbcodes_manager->allow_custom_bbcodes($service);
	}

	public function display_bbcodes_data()
	{
		$bbcode_data = $this->bbcode_data();

		return [
			[
				2, // User 2 is member of group 2 and 6
				[
					$bbcode_data[1], // All groups allowed
					$bbcode_data[2], // Group 2 allowed only
					$bbcode_data[3], // Groups 3,4,5 allowed only
				],
				[
					[
						'S_CUSTOM_BBCODE_ALLOWED' => true,
					],
					[
						'S_CUSTOM_BBCODE_ALLOWED' => true,
					],
					[
						'S_CUSTOM_BBCODE_ALLOWED' => false,
					],
				],
			],
		];
	}

	public function button_markup_cases()
	{
		return [
			'bare tag with required parameter' => ['badge', '[badge={TEXT1}]{TEXT2}[/badge]', '[badge=]', '[/badge]'],
			'legacy parameterized tag' => ['badge=', '[badge={TEXT1}]{TEXT2}[/badge]', '[badge=]', '[/badge]'],
			'standalone required parameter' => ['badge', ' [BADGE={URL}]', '[badge=]', ''],
			'paired tag with nested parameterized markup' => ['badge', '[badge][other={TEXT}][/badge]', '[badge]', '[/badge]'],
			'standalone plain tag' => ['badge', '[badge]', '[badge]', ''],
			'legacy tag without match data' => ['badge=', null, '[badge=]', '[/badge]'],
			'bare tag without match data' => ['badge', null, '[badge]', '[/badge]'],
		];
	}

	/** @dataProvider button_markup_cases */
	public function test_custom_button_insertion_markup($tag, $match, $open, $close)
	{
		$row = ['bbcode_id' => 13, 'bbcode_tag' => $tag];
		if ($match !== null)
		{
			$row['bbcode_match'] = $match;
		}

		$button = $this->bbcodes_manager()->display_custom_bbcodes([], $row);
		self::assertSame($open, $button['ABBC3_OPEN']);
		self::assertSame($close, $button['ABBC3_CLOSE']);
	}

	/**
	 * @dataProvider display_bbcodes_data
	 * @param $user_id
	 * @param $data
	 * @param $expected
	 */
	public function test_display_custom_bbcodes($user_id, $data, $expected)
	{
		$this->user->data['user_id'] = $user_id;

		$repository = $this->createMock(toolbar_repository::class);
		$repository->method('get_group_ids')->willReturnMap(array_map(static function ($row) {
			return [$row['bbcode_id'], $row['group_ids']];
		}, $data));
		$bbcodes_manager = $this->bbcodes_manager($repository);

		$custom_tags = [];

		// Test all bbcodes at once instead of one at a time
		// for full coverage of load_memberships()
		foreach ($data as $key => $bbcode_data)
		{
			$tag = rtrim($bbcode_data['bbcode_tag'], '=');
			$expected[$key]['ABBC3_OPEN'] = '[' . $bbcode_data['bbcode_tag'] . ']';
			$expected[$key]['ABBC3_CLOSE'] = '[/' . $tag . ']';
			self::assertEquals($expected[$key], $bbcodes_manager->display_custom_bbcodes($custom_tags, $bbcode_data));
		}
	}

	public function bbcode_group_data()
	{
		return [
			[2, '1,2,3', true],
			[2, '1', false],
			[2, '', true],
			[2, ['1', '2', '3'], true],
			[2, ['1'], false],
			[2, [], true],
			[null, null, true],
		];
	}

	/**
	 * @dataProvider bbcode_group_data
	 * @param $user_id
	 * @param $group_ids
	 * @param $expected
	 */
	public function test_user_in_bbcode_group($user_id, $group_ids, $expected)
	{
		$this->user->data['user_id'] = $user_id;

		$bbcodes_manager = $this->bbcodes_manager();

		self::assertEquals($expected, $bbcodes_manager->user_in_bbcode_group($group_ids));
	}

	public function bbcode_statuses_test_data()
	{
		return [
			[
				[2 => ['f_bbcode' => true, 'f_img' => true, 'f_flash' => true]],
				true,
				true,
				true,
				[
					'S_BBCODE_ALLOWED' => true,
					'S_BBCODE_IMG'     => true,
					'S_BBCODE_FLASH'   => true,
					'S_BBCODE_QUOTE'   => true,
					'S_LINKS_ALLOWED'  => true,
				]
			],
			[
				[3 => ['f_bbcode' => true, 'f_img' => true, 'f_flash' => true]],
				false,
				false,
				false,
				[
					'S_BBCODE_ALLOWED' => false,
					'S_BBCODE_IMG'     => false,
					'S_BBCODE_FLASH'   => false,
					'S_BBCODE_QUOTE'   => true,
					'S_LINKS_ALLOWED'  => false,
				]
			],
			[
				[4 => ['f_bbcode' => false, 'f_img' => false, 'f_flash' => false]],
				true,
				true,
				true,
				[
					'S_BBCODE_ALLOWED' => false,
					'S_BBCODE_IMG'     => false,
					'S_BBCODE_FLASH'   => false,
					'S_BBCODE_QUOTE'   => true,
					'S_LINKS_ALLOWED'  => true,
				]
			],
		];
	}

	/**
	 * @dataProvider bbcode_statuses_test_data
	 * @param $forum
	 * @param $allow_bbcode
	 * @param $allow_links
	 * @param $allow_flash
	 * @param $expected
	 */
	public function test_bbcode_statuses($forum, $allow_bbcode, $allow_links, $allow_flash, $expected)
	{
		$forum_id = key($forum);
		$forum_acl = $forum[$forum_id];

		$this->config['allow_bbcode'] = $allow_bbcode;
		$this->config['allow_post_links'] = $allow_links;
		$this->config['allow_post_flash'] = $allow_flash;

		$this->auth->method('acl_get')
			->with(self::stringContains('f_'), self::anything())
			->willReturnMap([
				['f_bbcode', $forum_id, $forum_acl['f_bbcode']],
				['f_img', $forum_id, $forum_acl['f_img']],
				['f_flash', $forum_id, $forum_acl['f_flash']],
			]);

		$bbcodes_manager = $this->bbcodes_manager();

		self::assertEquals($expected, $bbcodes_manager->bbcode_statuses($forum_id));
	}

	/**
	 * Test set_renderer_params method
	 */
	public function test_set_renderer_params()
	{
		$renderer_mock = $this->createMock('\\phpbb\\textformatter\\s9e\\renderer');
		$s9e_renderer_mock = $this->createMock('\\s9e\\TextFormatter\\Renderer');

		$renderer_mock->expects(self::once())
			->method('get_renderer')
			->willReturn($s9e_renderer_mock);

		$s9e_renderer_mock->expects(self::once())
			->method('setParameters')
			->with([
				'param1' => 'value1',
				'param2' => 'value2'
			]);

		$bbcodes_manager = $this->bbcodes_manager();
		$bbcodes_manager->set_renderer_params($renderer_mock, [
			'param1' => 'value1',
			'param2' => 'value2'
		]);
	}

	/**
	 * Test attachments inside [hidden] are removed from detached attachments.
	 */
	public function test_hidden_attachments()
	{
		$this->user->data['user_id'] = ANONYMOUS;
		$bbcodes_manager = $this->bbcodes_manager();
		$row = [
			'post_id' => 3,
			'post_text' => '<r><ATTACHMENT filename="visible.jpg" index="1">visible.jpg</ATTACHMENT><HIDDEN><ATTACHMENT filename="hidden.jpg" index="0">hidden.jpg</ATTACHMENT></HIDDEN></r>',
		];
		$parsed_attachments = [3 => [0 => 'hidden', 2 => 'detached']];

		self::assertSame([3 => [2 => 'detached']], $bbcodes_manager->remove_hidden_attachments($parsed_attachments, $row));
	}

	public function test_quote_keeps_allowed_markup_and_removes_restricted_bbcode_markers(): void
	{
		$repository = $this->createMock(toolbar_repository::class);
		$repository->method('get_all_group_rules')->willReturn(['mod=' => [6], 'BBvideo' => [6], 'hidden' => [6]]);
		$xml = '<r><MOD><s>[mod=Staff]</s><B><s>[b]</s>Notice<e>[/b]</e></B><e>[/mod]</e></MOD> '
			. '<YOUTUBE><s>[bbvideo]</s>https://example.com/video<e>[/bbvideo]</e></YOUTUBE> '
			. '<YOUTUBE>[bbvideo url="https://example.com/video"]</YOUTUBE> '
			. '<CODE><s>[code]</s>[mod=Example]literal[/mod]<e>[/code]</e></CODE> '
			. '<HIDDEN><s>[hidden]</s>private<e>[/hidden]</e></HIDDEN></r>';
		$this->user->data['user_id'] = ANONYMOUS;
		$display = $this->bbcodes_manager($repository);
		self::assertSame('[b]Notice[/b] https://example.com/video  [code][mod=Example]literal[/mod][/code]  (Hidden content) ',
			\s9e\TextFormatter\Unparser::unparse($display->prepare_quote_text($xml, '', 'Hidden content')));
		$legacy = '[mod=Staff:abc][b:abc]Notice[/b:abc][/mod:abc] [hidden:abc]private[/hidden:abc]';
		self::assertSame('[b:abc]Notice[/b:abc]  (Hidden content) ', $display->prepare_quote_text($legacy, 'abc', 'Hidden content'));
		$this->user->data['user_id'] = 3;
		self::assertSame('[b:abc]Notice[/b:abc]  (Hidden content) ', $this->bbcodes_manager($repository)->prepare_quote_text($legacy, 'abc', 'Hidden content'));

		$this->user->data['user_id'] = 2;
		self::assertSame($xml, $this->bbcodes_manager($repository)->prepare_quote_text($xml, '', 'Hidden content'));
	}

	public function test_quote_removes_standalone_bbcode_with_brackets_in_its_attribute(): void
	{
		$repository = $this->createMock(toolbar_repository::class);
		$repository->method('get_all_group_rules')->willReturn(['notice' => [6]]);
		$configurator = new \s9e\TextFormatter\Configurator();
		$configurator->BBCodes->addFromRepository('CODE');
		$configurator->BBCodes->addFromRepository('QUOTE');
		$configurator->BBCodes->addCustom('[notice={TEXT}]', '<strong>{TEXT}</strong>');
		$parser = $configurator->finalize(['returnRenderer' => false])['parser'];
		$notice = '[notice="a [b] c"]';
		$xml = $parser->parse('Read this: ' . $notice . 'Next line.');
		self::assertStringContainsString('<NOTICE ', $xml);

		$this->user->data['user_id'] = 2;
		self::assertSame($xml, $this->bbcodes_manager($repository)->prepare_quote_text($xml, '', 'Hidden content'));

		$this->user->data['user_id'] = 3;
		$display = $this->bbcodes_manager($repository);
		$quote = \s9e\TextFormatter\Unparser::unparse($display->prepare_quote_text($xml, '', 'Hidden content'));
		self::assertSame('Read this: Next line.', $quote);
		$code = $parser->parse('[code]' . $notice . '[/code]');
		self::assertSame($code, $display->prepare_quote_text($code, '', 'Hidden content'));
		$parser->disableTag('NOTICE');
		$parser->parse('[quote]' . $quote . '[/quote]');
		self::assertSame([], $parser->getLogger()->getLogs());
	}

	public function test_direct_download_checks_legacy_attachment_indexes(): void
	{
		$this->user->data = ['user_id' => 2, 'is_bot' => true];
		$display = $this->bbcodes_manager();
		$text = '[hidden:abc][attachment=1:abc]private.jpg[/attachment:abc][/hidden:abc] '
			. '[attachment=0:abc]public.jpg[/attachment:abc]';
		$this->db->sql_query('INSERT INTO ' . POSTS_TABLE . ' ' . $this->db->sql_build_array('INSERT', [
			'post_text' => $text,
			'bbcode_uid' => 'abc',
		]));
		$post_id = (int) $this->db->sql_last_inserted_id();
		$attachment = ['post_msg_id' => $post_id, 'in_message' => 0, 'is_orphan' => 0, 'attach_comment' => ''];
		$attachments = [];
		foreach ([0, 0, 1] as $in_message)
		{
			$attachment['in_message'] = $in_message;
			$this->db->sql_query('INSERT INTO ' . ATTACHMENTS_TABLE . ' ' . $this->db->sql_build_array('INSERT', $attachment));
			$attachments[] = $attachment + ['attach_id' => (int) $this->db->sql_last_inserted_id()];
		}
		[$hidden, $public, $private_message] = $attachments;

		self::assertTrue($display->is_hidden_attachment($hidden));
		self::assertFalse($display->is_hidden_attachment($public));
		self::assertFalse($display->is_hidden_attachment($private_message));

		// An attachment referenced outside [hidden] is public even if it is also used inside it.
		$text .= ' [attachment=1:abc]private.jpg[/attachment:abc]';
		$this->db->sql_query('UPDATE ' . POSTS_TABLE . ' SET ' . $this->db->sql_build_array('UPDATE', ['post_text' => $text]) . ' WHERE post_id = ' . $post_id);
		self::assertFalse($display->is_hidden_attachment($hidden));
	}

	public function test_feed_attachments_are_suppressed_only_for_hidden_only_references(): void
	{
		$display = $this->bbcodes_manager();
		$inline = '<ATTACHMENT index="0">file.jpg</ATTACHMENT>';
		$public = '<ATTACHMENT index="1">visible.jpg</ATTACHMENT>';
		$mixed = ['post_attachment' => 1, 'post_text' => "<r>Visible<HIDDEN>$inline</HIDDEN>$public</r>"];
		$text_only = ['post_attachment' => 1, 'post_text' => "<r><HIDDEN>private</HIDDEN>$public</r>"];
		$shared = ['post_attachment' => 1, 'post_text' => "<r><HIDDEN>$inline</HIDDEN>$inline</r>"];

		foreach ([[ANONYMOUS, false], [2, true]] as [$user_id, $bot])
		{
			$this->user->data = ['user_id' => $user_id, 'is_bot' => $bot];
			$filtered = $display->filter_feed_attachments($mixed, 'post_text');
			self::assertSame(0, $filtered['post_attachment']);
			self::assertStringContainsString('Visible<HIDDEN', $filtered['post_text']);
			self::assertStringNotContainsString('ATTACHMENT', $filtered['post_text']);
			self::assertSame($text_only, $display->filter_feed_attachments($text_only, 'post_text'));
			self::assertSame($shared, $display->filter_feed_attachments($shared, 'post_text'));
		}

		$this->user->data = ['user_id' => 2, 'is_bot' => false];
		self::assertSame($mixed, $display->filter_feed_attachments($mixed, 'post_text'));
	}

	public function search_redaction_inputs()
	{
		$xml = '<r>before<HIDDEN><s>[hidden]</s>private<HIDDEN>nested</HIDDEN><ATTACHMENT index="0">secret.jpg</ATTACHMENT><e>[/hidden]</e></HIDDEN>after<ATTACHMENT index="1">public.jpg</ATTACHMENT></r>';
		$redacted_xml = '<r>before<HIDDEN> </HIDDEN>after<ATTACHMENT index="1">public.jpg</ATTACHMENT></r>';
		$legacy = 'before[hidden:abc123]private[hidden:abc123]nested[/hidden:abc123][/hidden:abc123]after [hidden]example[/hidden]';
		return [
			'guest sees only public formatter content' => [ANONYMOUS, false, $xml, 'abc123', $redacted_xml],
			'bot sees only public formatter content' => [2, true, $xml, 'abc123', $redacted_xml],
			'member sees full formatter content' => [2, false, $xml, 'abc123', $xml],
			'guest sees only public legacy content' => [ANONYMOUS, false, $legacy, 'abc123', 'before after [hidden]example[/hidden]'],
			'bot sees only public legacy content' => [2, true, $legacy, 'abc123', 'before after [hidden]example[/hidden]'],
			'member sees full legacy content' => [2, false, $legacy, 'abc123', $legacy],
			'ordinary formatter XML' => [ANONYMOUS, false, '<r>Visible &amp; unchanged</r>', 'abc', '<r>Visible &amp; unchanged</r>'],
			'plain text without UID' => [ANONYMOUS, false, 'Write [hidden] as markup', '', 'Write [hidden] as markup'],
			'different legacy UID' => [ANONYMOUS, false, 'write [hidden:example] as markup', 'abc', 'write [hidden:example] as markup'],
			'mixed-case legacy markup' => [ANONYMOUS, false, 'A[HiDdEn:abc]B[/HIDDEN:abc]C', 'abc', 'A C'],
			'unclosed legacy block' => [ANONYMOUS, false, 'public[hidden:abc]private', 'abc', 'public '],
			'malformed formatter XML' => [ANONYMOUS, false, '<r>public<HIDDEN>private</r>', 'abc', ''],
		];
	}

	/** @dataProvider search_redaction_inputs */
	public function test_search_redaction_results($user_id, $bot, $text, $uid, $expected)
	{
		$this->user->data = ['user_id' => $user_id, 'is_bot' => $bot];
		self::assertSame($expected, $this->bbcodes_manager()->redact_hidden_search_text($text, $uid));
	}

	public function quote_redaction_inputs(): array
	{
		return [
			'nested formatter blocks and attachments' => [
				'<r>before<HIDDEN>private<HIDDEN>nested</HIDDEN><ATTACHMENT index="0">secret.jpg</ATTACHMENT></HIDDEN>after<HIDDEN>more</HIDDEN><ATTACHMENT index="1">public.jpg</ATTACHMENT></r>',
				'<r>before (Hidden content) after (Hidden content) <ATTACHMENT index="1">public.jpg</ATTACHMENT></r>',
			],
			'hidden-only formatter post' => [
				'<r><HIDDEN>private</HIDDEN></r>',
				'<r> (Hidden content) </r>',
			],
			'nested legacy blocks' => [
				'before[hidden:abc]private[hidden:abc]nested[/hidden:abc][/hidden:abc]after',
				'before (Hidden content) after',
			],
			'localized formatter label with special characters' => [
				'<r><HIDDEN>private</HIDDEN></r>',
				'<r> (Privé &amp; masqué) </r>',
				'Privé & masqué',
			],
			'localized legacy label with special characters' => [
				'[hidden:abc]private[/hidden:abc]',
				' (Privé &amp; masqué) ',
				'Privé & masqué',
			],
		];
	}

	/** @dataProvider quote_redaction_inputs */
	public function test_quote_redaction_applies_to_guests_and_bots(string $text, string $expected, string $label = 'Hidden content'): void
	{
		$repository = $this->createMock(toolbar_repository::class);
		$repository->method('get_all_group_rules')->willReturn([]);
		$display = $this->bbcodes_manager($repository);
		$this->user->data = ['user_id' => ANONYMOUS, 'is_bot' => false];
		self::assertSame($expected, $display->prepare_quote_text($text, 'abc', $label));
		$this->user->data = ['user_id' => 2, 'is_bot' => true];
		self::assertSame($expected, $display->prepare_quote_text($text, 'abc', $label));
		$this->user->data = ['user_id' => 2, 'is_bot' => false];
		self::assertSame($text, $display->prepare_quote_text($text, 'abc', $label));
	}

	public function test_attachment_redaction_preserves_empty_posts_and_registered_viewers()
	{
		$attachments = [3 => [0 => 'private', 2 => 'detached']];
		$row = ['post_id' => 3, 'post_text' => '<r><HIDDEN><ATTACHMENT index="0">hidden.jpg</ATTACHMENT></HIDDEN></r>'];
		$this->user->data['user_id'] = 2;
		self::assertSame($attachments, $this->bbcodes_manager()->remove_hidden_attachments($attachments, $row));

		$this->user->data['user_id'] = ANONYMOUS;
		$row['post_text'] = '';
		self::assertSame($attachments, $this->bbcodes_manager()->remove_hidden_attachments($attachments, $row));
		self::assertTrue($this->bbcodes_manager()->user_can_use_bbcode(13));
	}

	public function test_bbvideo_keeps_configured_definition_without_media_tag()
	{
		$configurator = new \s9e\TextFormatter\Configurator();
		$configurator->MediaEmbed->add('youtube');
		unset($configurator->tags['MEDIA']);
		$configurator->BBCodes->addCustom('[BBVIDEO]{TEXT}[/BBVIDEO]', '<b>{TEXT}</b>');
		$formatter = new bbcodes_config();
		$formatter->bbvideo($configurator);

		$parser = $configurator->finalize(['returnRenderer' => false])['parser'];
		self::assertStringContainsString('<BBVIDEO>', $parser->parse('[bbvideo]text[/bbvideo]'));
	}

	/**
	 * Verify that current group rules apply to BBVideo syntax without affecting independent media embeds.
	 */
	public function test_bbvideo_permissions_leave_other_media_paths_available()
	{
		$configurator = new \s9e\TextFormatter\Configurator();
		$configurator->MediaEmbed->add('youtube');
		$configurator->BBCodes->add('bbvideo', []);
		(new bbcodes_config())->bbvideo($configurator);
		// Simulate a previously cached parser generated before groups were assigned.
		$configurator->registeredVars['abbc3.bbcode_groups'] = [];
		$parser = $configurator->finalize(['returnRenderer' => false])['parser'];
		$this->db->sql_query("UPDATE " . BBCODES_TABLE . " SET bbcode_tag = 'bbvideo=' WHERE bbcode_id = 13");
		$repository = new \vse\abbc3\core\toolbar_repository($this->db, 'phpbb_');
		$repository->set_group_ids(13, [2]);
		$cache = new \phpbb_mock_cache();
		$cache->put('_test_bbvideo_parser', $parser);
		$service = new \phpbb\textformatter\s9e\parser(
			$cache,
			'_test_bbvideo_parser',
			$this->createMock(\phpbb\textformatter\s9e\factory::class),
			new \phpbb\event\dispatcher()
		);
		$url = 'https://www.youtube.com/watch?v=sP4NMoJcFd4';
		$bbvideo = '[bbvideo]' . $url . '[/bbvideo]';
		$legacy = '[BBVIDEO=640,360]' . $url . '[/BBVIDEO]';
		$standalone = '[bbvideo url="' . $url . '"]';
		$media = '[media]' . $url . '[/media]';

		$this->user->data['user_id'] = ANONYMOUS;
		$this->bbcodes_manager($repository)->allow_custom_bbcodes($service);
		foreach ([$bbvideo, $legacy, $standalone] as $message)
		{
			$service->parse($message);
			self::assertSame([['UNAUTHORISED_BBCODE', '[bbvideo]']], $service->get_errors());
		}
		foreach ([$media, $url] as $message)
		{
			self::assertStringContainsString('<YOUTUBE ', $service->parse($message));
			self::assertSame([], $service->get_errors());
		}

		// Reset the parser before simulating a separate request by an allowed user.
		$service->enable_bbcode('bbvideo');
		$parser->disablePlugin('MediaEmbed');
		$this->user->data['user_id'] = 2;
		$this->bbcodes_manager($repository)->allow_custom_bbcodes($service);
		foreach ([$bbvideo, $legacy, $standalone, $media] as $message)
		{
			self::assertStringContainsString('<YOUTUBE ', $service->parse($message));
			self::assertSame([], $service->get_errors());
		}
		self::assertStringNotContainsString('<YOUTUBE ', $service->parse($url));
		$parser->disableTag('MEDIA');
		self::assertStringNotContainsString('<YOUTUBE ', $service->parse($bbvideo));
		self::assertStringNotContainsString('<YOUTUBE ', $service->parse($standalone));
	}

	/**
	 * Test set_renderer_params caching behavior
	 */
	public function test_set_renderer_params_caching()
	{
		$renderer_mock = $this->createMock('\\phpbb\\textformatter\\s9e\\renderer');
		$s9e_renderer_mock = $this->createMock('\\s9e\\TextFormatter\\Renderer');

		$renderer_mock->expects(self::exactly(2))
			->method('get_renderer')
			->willReturn($s9e_renderer_mock);

		$s9e_renderer_mock->expects(self::exactly(2))
			->method('setParameters')
			->withConsecutive(
				[['param1' => 'value1', 'param2' => 'value2']],
				[['param3' => 'value3']]
			);

		$bbcodes_manager = $this->bbcodes_manager();

		// First call
		$bbcodes_manager->set_renderer_params($renderer_mock, [
			'param1' => 'value1',
			'param2' => 'value2'
		]);

		// Second call - should only set param3 (param1 and param2 are cached)
		$bbcodes_manager->set_renderer_params($renderer_mock, [
			'param1' => 'value1', // cached won't be set again
			'param3' => 'value3'  // new will be set
		]);
	}

	/**
	 * Test set_renderer_params with no new parameters
	 */
	public function test_set_renderer_params_no_new_params()
	{
		$renderer_mock = $this->createMock('\\phpbb\\textformatter\\s9e\\renderer');

		// get_renderer should not be called when no new parameters
		$renderer_mock->expects(self::never())
			->method('get_renderer');

		$bbcodes_manager = $this->bbcodes_manager();

		// First call to set parameters
		$renderer_mock2 = $this->createMock('\\phpbb\\textformatter\\s9e\\renderer');
		$s9e_renderer_mock = $this->createMock('\\s9e\\TextFormatter\\Renderer');
		$renderer_mock2->method('get_renderer')->willReturn($s9e_renderer_mock);

		$bbcodes_manager->set_renderer_params($renderer_mock2, ['param1' => 'value1']);

		// Second call with same parameters - should not call get_renderer
		$bbcodes_manager->set_renderer_params($renderer_mock, ['param1' => 'value1']);
	}
}

function display_custom_bbcodes()
{
}
