<?php
/**
*
* Advanced BBCode Box
*
* @copyright (c) 2022 Matt Friedman
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vse\abbc3\tests\event;

class load_google_fonts_test extends listener_base
{
	/**
	 * @return array Test data
	 */
	public static function load_google_fonts_data()
	{
		return [
			['', []],
			[null, []],
			[false, []],
			['foo', []],
			['[]', []],
			['[""]', []],
			['["Droid Sans","Roboto","Shizuru"]', ["Droid Sans","Roboto","Shizuru"]],
			['["Roboto"," Droid Sans ","Roboto",""]', ["Droid Sans","Roboto"]],
		];
	}

	/**
	 * @dataProvider load_google_fonts_data
	 */
	public function test_load_google_fonts_common($data, $expected)
	{
		$this->set_listener();

		$this->config_text->expects(self::once())
			->method('get')
			->willReturn($data);

		$this->template->expects(self::once())
			->method('assign_var')
			->with('abbc3_google_fonts', $expected);

		$this->listener->load_google_fonts();
	}

	public function test_load_google_fonts_disabled()
	{
		$this->config['allow_cdn'] = '0'; // disabled CDN content
		$this->set_listener();

		$this->config_text->expects(self::never())
			->method('get');

		$this->template->expects(self::never())
			->method('assign_var');

		$this->listener->load_google_fonts();
	}
}
