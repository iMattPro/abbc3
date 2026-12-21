<?php
/**
*
* Advanced BBCode Box
*
* @copyright (c) 2015 Matt Friedman
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vse\abbc3\tests\event;

class custom_bbcodes_test extends listener_base
{
	/**
	 * Data set for test_display_custom_bbcodes
	 *
	 * @return array Test data
	 */
	public static function custom_bbcodes_data()
	{
		return [
			['', '', true],
			['FOO', 'BAR', true],
			[[], [], true],
			[['FOO1', 'FOO2'], ['BAR1', 'BAR2'], true],
			['', '', false],
		];
	}

	/**
	 * Test the display_custom_bbcodes event is calling display_custom_bbcodes()
	 * once and sending and returning event data to it as expected.
	 *
	 * @dataProvider custom_bbcodes_data
	 */
	public function test_display_custom_bbcodes($custom_tags, $row, $enabled)
	{
		$this->config['abbc3_bbcode_bar'] = $enabled;

		$this->set_listener();

		$this->bbcodes_display->expects($enabled ? self::once() : self::never())
			->method('display_custom_bbcodes')
			->with(self::equalTo($custom_tags), self::equalTo($row))
			->willReturn($custom_tags);

		$dispatcher = new \phpbb\event\dispatcher();
		$dispatcher->addListener('core.display_custom_bbcodes_modify_row', [$this->listener, 'display_custom_bbcodes']);

		$event_data = ['custom_tags', 'row'];
		$event_filtered_data = $dispatcher->trigger_event('core.display_custom_bbcodes_modify_row', compact($event_data));
		extract($event_filtered_data, EXTR_OVERWRITE);

		self::assertEquals($custom_tags, $custom_tags);
	}

	/** Group rules are skipped only while reparsing stored text. */
	public function test_s9e_allow_custom_bbcodes()
	{
		$repository = $this->createMock(\vse\abbc3\core\toolbar_repository::class);
		$repository->method('get_all_group_rules')->willReturn(['hidden' => [5], 'mod' => [5]]);
		$this->bbcodes_display = $this->getMockBuilder(\vse\abbc3\core\bbcodes_display::class)
			->setConstructorArgs([
				$this->createMock(\phpbb\auth\auth::class),
				$this->config,
				$this->createMock(\phpbb\db\driver\driver_interface::class),
				$this->createMock(\phpbb\extension\manager::class),
				$this->user,
				$repository,
			])
			->onlyMethods(['user_in_bbcode_group'])
			->getMock();
		$this->bbcodes_display->method('user_in_bbcode_group')->with([5])->willReturn(false);
		$this->set_listener();

		$configurator = new \s9e\TextFormatter\Configurator();
		$configurator->BBCodes->addCustom('[HIDDEN]{TEXT}[/HIDDEN]', '<div>{TEXT}</div>');
		$configurator->BBCodes->addCustom('[MOD]{TEXT}[/MOD]', '<strong>{TEXT}</strong>');
		$cache = new \phpbb_mock_cache();
		$cache->put('_parser', $configurator->finalize(['returnRenderer' => false])['parser']);
		$dispatcher = new \phpbb\event\dispatcher();
		$dispatcher->addSubscriber($this->listener);
		$parser = new \phpbb\textformatter\s9e\parser($cache, '_parser', $this->createMock(\phpbb\textformatter\s9e\factory::class), $dispatcher);
		$text = '[hidden]private[/hidden] [mod]moderator note[/mod]';
		$parser->disable_bbcode('hidden');

		$dispatcher->trigger_event('core.modify_text_for_storage_before', ['mode' => 'text_reparser.post_text']);
		$xml = $parser->parse($text);
		self::assertStringNotContainsString('<HIDDEN>', $xml);
		self::assertStringContainsString('<MOD>', $xml);

		$dispatcher->trigger_event('core.modify_text_for_storage_after');
		$dispatcher->trigger_event('core.modify_text_for_storage_before', ['mode' => 'post']);
		$parser->parse($text);
		self::assertSame([['UNAUTHORISED_BBCODE', '[hidden]'], ['UNAUTHORISED_BBCODE', '[mod]']], $parser->get_errors());
		$dispatcher->trigger_event('core.modify_text_for_storage_after');
	}
}
