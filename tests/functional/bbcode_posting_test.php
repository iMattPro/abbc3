<?php
/**
*
* Advanced BBCode Box
*
* @copyright (c) 2014 Matt Friedman
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vse\abbc3\tests\functional;

/**
* @group functional
*/
class bbcode_posting_test extends \phpbb_functional_test_case
{
	protected static function setup_extensions()
	{
		return ['vse/abbc3'];
	}

	/**
	* Test creating a post with one of our BBCodes
	*/
	public function test_posting_custom_bbcode()
	{
		$this->login();

		// Test creating a post with our Highlight BBCode
		$post = $this->create_topic(2, 'Test Topic 1', '[highlight=yellow]This is a test topic posted by the testing framework.[/highlight]');

		$crawler = self::request('GET', "viewtopic.php?t={$post['topic_id']}&sid=$this->sid");
		self::assertStringContainsString('background-color:yellow', $crawler->filter('div.content > span')->attr('style'));
		self::assertStringContainsString('This is a test topic posted by the testing framework.', $crawler->filter('html')->text());
	}

	/**
	 * Test hidden bbcode
	 */
	public function test_hidden_bbcode()
	{
		$this->login();

		$post = $this->create_topic(2, 'Test Topic Hidden', '[hidden]This is hidden text posted by the testing framework.[/hidden]');

		$crawler = self::request('GET', "viewtopic.php?t={$post['topic_id']}&sid=$this->sid");
		self::assertStringContainsString('Hidden content (visible to members)', $crawler->filter('.content > .hc-box')->text());
		self::assertStringContainsString('This is hidden text posted by the testing framework.', $crawler->filter('.content > .hc-box')->text());

		$this->logout();

		$crawler = self::request('GET', "viewtopic.php?t={$post['topic_id']}");
		self::assertStringContainsString('Log in or register to view this post.', $crawler->filter('.content > .hc-box')->text());
		self::assertStringNotContainsString('This is hidden text posted by the testing framework.', $crawler->filter('.content > .hc-box')->text());
	}

	/**
	 * Verify that guest search results conceal hidden text in short and full results.
	 */
	public function test_hidden_text_is_redacted_from_guest_search_results()
	{
		$this->login();
		$public = 'orchardneedle';
		$private = 'quartzshade';
		$message = $public . ' public text [hidden]' . $private . ' private marker[/hidden] ' . str_repeat('Visible filler text. ', 12);
		$this->create_topic(2, 'Hidden search result', $message);

		foreach ([80, 0] as $length)
		{
			$crawler = self::request('GET', "search.php?keywords=$private&sr=posts&ch=$length&sid=$this->sid");
			$result = $crawler->filter('.search.post .content');
			self::assertStringContainsString($private, $result->text());
			self::assertStringContainsString('private marker', $result->text());
		}
		$this->logout();

		foreach ([$public, $private] as $keyword)
		{
			foreach ([80, 0] as $length)
			{
				$crawler = self::request('GET', "search.php?keywords=$keyword&sr=posts&ch=$length");
				$result = $crawler->filter('.search.post .content');
				self::assertStringContainsString($public, $result->text());
				self::assertStringNotContainsString($private, $result->text());
				self::assertStringNotContainsString('private marker', $result->text());
				self::assertCount($length === 0 ? 1 : 0, $result->filter('.hc-box'));
				if ($length === 0)
				{
					self::assertStringContainsString('Log in or register to view this post.', $result->text());
				}
			}
		}
	}

	public function test_hidden_content_is_filtered_in_quotes_topic_review_and_feeds()
	{
		$this->login();
		$public = 'visible quote marker';
		$private = 'private quote marker';
		$message = "$public [hidden]{$private} [attachment=0]Hidden image[/attachment][/hidden] "
			. '[attachment=1]Public image[/attachment]';
		$post = $this->create_topic(2, 'Hidden quote test', $message, ['upload_files' => 3]);
		$public_post = $this->create_topic(2, 'Visible attachment test', '[hidden]Hidden text only[/hidden] [attachment=0]Visible file[/attachment]', ['upload_files' => 1]);
		$quote_url = "posting.php?mode=quote&p={$post['post_id']}";
		$reply_url = "posting.php?mode=reply&t={$post['topic_id']}";
		$feed_url = "index.php/feed/topic/{$post['topic_id']}";
		$review_quote = '#message_' . $post['post_id'];
		$editor = 'textarea[name="message"]';
		$db = $this->get_db();
		$result = $db->sql_query('SELECT attach_id FROM ' . ATTACHMENTS_TABLE . ' WHERE post_msg_id = ' . (int) $post['post_id'] . ' ORDER BY attach_id DESC');
		$attachment_ids = array_map('intval', array_column($db->sql_fetchrowset($result), 'attach_id'));
		$db->sql_freeresult($result);
		self::assertCount(3, $attachment_ids);
		[$hidden_id, $inline_id, $detached_id] = $attachment_ids;
		$hidden_download = 'index.php/download/attachment/' . $hidden_id;
		self::request('GET', "$hidden_download?sid=$this->sid", [], false);
		self::assert_response_status_code(200);
		self::assertStringStartsWith("\xff\xd8\xff", self::get_content());
		$this->add_lang('viewtopic');
		$attachment_url = static function ($id) {
			return '#/download/attachment/' . $id . '(?=[/?"\x27])#';
		};

		$crawler = self::request('GET', "$quote_url&sid=$this->sid");
		$reply_quote = $crawler->filter($editor)->text();
		foreach ([$editor, $review_quote] as $selector)
		{
			$quote = $crawler->filter($selector)->text();
			self::assertStringContainsString($public, $quote);
			self::assertStringNotContainsString('(Hidden content)', $quote);
			self::assertStringContainsString("[hidden]$private", $quote);
			self::assertStringContainsString('Hidden image', $quote);
			self::assertStringContainsString('[/hidden]', $quote);
		}
		self::assertStringContainsString($private, $crawler->filter('#topicreview .content .hc-content')->text());
		self::assertSame(1, preg_match($attachment_url($hidden_id), $crawler->filter('#topicreview .content')->html()));
		$crawler = self::request('GET', "ucp.php?i=pm&mode=compose&action=quotepost&p={$post['post_id']}&sid=$this->sid");
		$quote = $crawler->filter($editor)->text();
		self::assertStringContainsString($public, $quote);
		self::assertStringNotContainsString('(Hidden content)', $quote);
		self::assertStringContainsString("[hidden]$private", $quote);
		self::assertStringContainsString('Hidden image', $quote);
		self::assertStringContainsString('[/hidden]', $quote);

		self::request('GET', "$feed_url?sid=$this->sid", [], false);
		self::assert_response_status_code(200);
		foreach ($attachment_ids as $attachment_id)
		{
			self::assertSame(1, preg_match($attachment_url($attachment_id), self::get_content()));
		}
		$this->logout();

		$result = $db->sql_query("SELECT auth_option, auth_option_id FROM " . ACL_OPTIONS_TABLE . " WHERE auth_option IN ('f_reply', 'f_download', 'u_download')");
		$permissions = [];
		$conditions = [];
		while ($option = $db->sql_fetchrow($result))
		{
			$permission = [
				'forum_id' => $option['auth_option'] === 'u_download' ? 0 : 2,
				'auth_option_id' => (int) $option['auth_option_id'],
			];
			$conditions[] = '(' . $db->sql_build_array('SELECT', $permission) . ')';
			$permissions[] = $permission + ['user_id' => ANONYMOUS, 'auth_role_id' => 0, 'auth_setting' => ACL_YES];
		}
		$db->sql_freeresult($result);
		self::assertCount(3, $permissions);
		$where = ' WHERE user_id = ' . ANONYMOUS . ' AND auth_role_id = 0 AND (' . implode(' OR ', $conditions) . ')';
		$result = $db->sql_query('SELECT * FROM ' . ACL_USERS_TABLE . $where);
		$previous = $db->sql_fetchrowset($result);
		$db->sql_freeresult($result);

		$clear_guest_permissions = static function () use ($db) {
			$db->sql_query("UPDATE " . USERS_TABLE . " SET user_permissions = '' WHERE user_id = " . ANONYMOUS);
		};

		try
		{
			$db->sql_query('DELETE FROM ' . ACL_USERS_TABLE . $where);
			$db->sql_multi_insert(ACL_USERS_TABLE, $permissions);
			$clear_guest_permissions();
			foreach ([$hidden_download, "$hidden_download?t=1"] as $download)
			{
				self::request('GET', $download, [], false);
				self::assert_response_status_code(404);
				self::assertStringContainsString($this->lang('ERROR_NO_ATTACHMENT'), self::get_content());
			}
			foreach ([$inline_id, $detached_id] as $id)
			{
				self::request('GET', 'index.php/download/attachment/' . $id, [], false);
				self::assert_response_status_code(200);
				self::assertStringStartsWith("\xff\xd8\xff", self::get_content());
			}
			$crawler = self::request('GET', $reply_url);
			self::assertSame(1, preg_match($attachment_url($inline_id), $crawler->filter('#topicreview .content')->html()));
			self::assertSame(1, preg_match($attachment_url($detached_id), $crawler->filter('#topicreview .attachbox')->html()));
			self::assertSame(0, preg_match($attachment_url($hidden_id), self::get_content()));

			$crawler = self::request('GET', $quote_url);
			foreach ([$editor, $review_quote] as $selector)
			{
				$quote = $crawler->filter($selector)->text();
				self::assertStringContainsString($public, $quote);
				self::assertStringContainsString('(Hidden content)', $quote);
				self::assertStringNotContainsString($private, $quote);
				self::assertStringNotContainsString('Hidden image', $quote);
			}
			self::assertStringNotContainsString($private, self::get_content());
			self::assertSame(0, preg_match($attachment_url($hidden_id), self::get_content()));

			$crawler = self::request('GET', "viewtopic.php?t={$post['topic_id']}");
			self::assertSame(1, preg_match($attachment_url($inline_id), $crawler->filter('#p' . $post['post_id'] . ' .content')->html()));
			self::assertSame(1, preg_match($attachment_url($detached_id), $crawler->filter('#p' . $post['post_id'] . ' .attachbox')->html()));
			self::assertSame(0, preg_match($attachment_url($hidden_id), self::get_content()));

			self::request('GET', $feed_url, [], false);
			self::assert_response_status_code(200);
			$feed = self::get_content();
			self::assertStringContainsString($public, $feed);
			self::assertStringContainsString('Log in or register to view this post.', $feed);
			self::assertStringNotContainsString($private, $feed);
			self::assertStringNotContainsString('valid.jpg', $feed);
			self::assertStringNotContainsString('Public image', $feed);
			self::assertStringNotContainsString('/download/attachment/', $feed);

			self::request('GET', "index.php/feed/topic/{$public_post['topic_id']}", [], false);
			self::assert_response_status_code(200);
			self::assertStringContainsString('/download/attachment/', self::get_content());
		}
		finally
		{
			$db->sql_query('DELETE FROM ' . ACL_USERS_TABLE . $where);
			if ($previous)
			{
				$db->sql_multi_insert(ACL_USERS_TABLE, $previous);
			}
			$clear_guest_permissions();
		}

		$this->login();
		$reply = $this->create_post(2, $post['topic_id'], 'Quoted hidden content', $reply_quote);
		$reply_content = '#p' . $reply['post_id'] . ' .content';
		$crawler = self::request('GET', "viewtopic.php?t={$post['topic_id']}&sid=$this->sid");
		$hidden_content = $crawler->filter("#p{$post['post_id']} .content .hc-content");
		self::assertStringContainsString($private, $hidden_content->text());
		self::assertSame(1, preg_match($attachment_url($hidden_id), $hidden_content->html()));
		self::assertStringContainsString("$private Hidden image", $crawler->filter($reply_content . ' .hc-content')->text());

		$this->logout();
		$crawler = self::request('GET', "viewtopic.php?t={$post['topic_id']}");
		$reply_text = $crawler->filter($reply_content)->text();
		self::assertStringContainsString($public, $reply_text);
		self::assertStringContainsString('Log in or register to view this post.', $reply_text);
		self::assertStringNotContainsString($private, $reply_text);
		self::assertStringNotContainsString('Hidden image', $reply_text);
	}

	/**
	 * A regular member can quote a moderator notice and cannot submit their own.
	 */
	public function test_group_restricted_bbcode_in_quotes()
	{
		$moderator = 'quote-moderator';
		$member = 'quote-member';
		$review_member = 'quote-review-member';
		$this->create_user($moderator, 'quote-moderator@example.com');
		$this->create_user($member, 'quote-member@example.com');
		$this->create_user($review_member, 'quote-review-member@example.com');
		$this->add_user_group('GLOBAL_MODERATORS', [$moderator]);
		$db = $this->get_db();
		$result = $db->sql_query("SELECT bbcode_id FROM " . BBCODES_TABLE . " WHERE bbcode_tag = 'mod'");
		$bbcode_id = (int) $db->sql_fetchfield('bbcode_id');
		$db->sql_freeresult($result);
		self::assertGreaterThan(0, $bbcode_id);
		$repository = new \vse\abbc3\core\toolbar_repository($db, 'phpbb_');
		$groups = $repository->get_group_ids($bbcode_id);
		$repository->set_group_ids($bbcode_id, [$this->get_group_id('GLOBAL_MODERATORS')]);

		try
		{
			$notice = 'Please stay on topic.';
			$markup = '[mod=Moderator]' . $notice . '[/mod]';
			$this->login($moderator);
			$post = $this->create_topic(2, 'Moderator notice for quotes', $markup);
			$this->logout();
			$this->login($member);

			$topic_id = $post['topic_id'];
			$post_id = $post['post_id'];
			$quote_url = "posting.php?mode=quote&p=$post_id&sid=$this->sid";
			$crawler = self::request('GET', $quote_url);
			$quote = $crawler->filter('textarea[name="message"]')->text();
			self::assertStringContainsString($notice, $quote);
			self::assertStringNotContainsString('[mod', $quote);
			$quoted = $this->submit_post($quote_url, 'POST_REPLY', [
				'subject' => 'Direct quote', 'message' => $quote . "\nUnderstood.", 'post' => true, 'topic_id' => $topic_id,
			]);
			$this->logout();
			$this->login($review_member);

			$subject = 'Unauthorized moderator notice';
			$this->create_post(2, $topic_id, $subject, $markup, [], $this->lang('UNAUTHORISED_BBCODE', '[mod]'));
			$result = $db->sql_query("SELECT COUNT(*) AS total FROM " . POSTS_TABLE . " WHERE post_subject = '" . $db->sql_escape($subject) . "'");
			self::assertSame(0, (int) $db->sql_fetchfield('total'));
			$db->sql_freeresult($result);

			$crawler = self::request('GET', "posting.php?mode=reply&t=$topic_id&sid=$this->sid");
			$insert_quote = $crawler->filter("#message_$post_id")->text();
			self::assertSame($notice, $insert_quote);
			self::assertCount(1, $crawler->filter("#topicreview a[onclick^=\"addquote($post_id,\"]"));
			$inserted = $this->create_post(2, $topic_id, 'Insert quote', "[quote]{$insert_quote}[/quote]\nUnderstood.");

			$crawler = self::request('GET', "viewtopic.php?t=$topic_id&sid=$this->sid");
			self::assertStringContainsString($notice, $crawler->filter("#p$post_id .content .abbc3-mod-alert")->text());
			foreach ([$quoted, $inserted] as $reply)
			{
				self::assertStringContainsString($notice, $crawler->filter("#p{$reply['post_id']} .content blockquote")->text());
				self::assertCount(0, $crawler->filter("#p{$reply['post_id']} .content .abbc3-mod-alert"));
			}
		}
		finally
		{
			$repository->set_group_ids($bbcode_id, $groups);
		}
	}

	/**
	 * Verify that ACP group edits affect subsequent posts without a cache purge.
	 */
	public function test_bbvideo_group_changes_take_effect_without_purging_cache()
	{
		$this->login();
		$this->admin_login();
		$this->add_lang('posting');
		$this->add_lang('acp/posting');
		$db = $this->get_db();
		$result = $db->sql_query("SELECT bbcode_id FROM " . BBCODES_TABLE . " WHERE bbcode_tag = 'BBvideo'");
		$bbcode_id = (int) $db->sql_fetchfield('bbcode_id', false, $result);
		$db->sql_freeresult($result);
		$result = $db->sql_query("SELECT group_id FROM " . GROUPS_TABLE . " WHERE group_name = 'GUESTS'");
		$guest_group = (int) $db->sql_fetchfield('group_id', false, $result);
		$db->sql_freeresult($result);
		self::assertGreaterThan(0, $bbcode_id);
		self::assertGreaterThan(0, $guest_group);

		$message = '[bbvideo]https://youtu.be/sP4NMoJcFd4[/bbvideo]';
		$this->create_topic(2, 'Unrestricted BBVideo post', $message);
		$this->save_bbvideo_groups($bbcode_id, [(string) $guest_group]);
		$subject = 'Restricted BBVideo post';
		$this->create_topic(2, $subject, $message, [], $this->lang('UNAUTHORISED_BBCODE', '[bbvideo]'));
		$result = $db->sql_query("SELECT COUNT(*) AS total FROM " . POSTS_TABLE . " WHERE post_subject = '" . $db->sql_escape($subject) . "'");
		self::assertSame(0, (int) $db->sql_fetchfield('total', false, $result));
		$db->sql_freeresult($result);

		$this->save_bbvideo_groups($bbcode_id, []);
		$this->create_topic(2, 'BBVideo post after clearing group restriction', $message);
	}

	/**
	 * Save BBVideo group permissions through phpBB’s ACP form.
	 *
	 * @param int $bbcode_id BBVideo’s custom BBCode ID
	 * @param string[] $groups Selected group IDs
	 * @return void
	 */
	protected function save_bbvideo_groups($bbcode_id, array $groups)
	{
		$crawler = self::request('GET', 'adm/index.php?i=acp_bbcodes&mode=bbcodes&action=edit&bbcode=' . $bbcode_id . '&sid=' . $this->sid);
		$checked_count = 0;
		foreach ($crawler->filter('input[type="checkbox"][name="bbcode_group[]"]') as $checkbox)
		{
			$group_id = $checkbox->getAttribute('value');
			if (in_array($group_id, $groups, true))
			{
				$checkbox->setAttribute('checked', 'checked');
				$checked_count++;
			}
			else
			{
				$checkbox->removeAttribute('checked');
			}
		}
		self::assertSame(count($groups), $checked_count, 'Every requested group must have a checkbox.');

		$form = $crawler->selectButton($this->lang('SUBMIT'))->form();
		$crawler = self::submit($form);
		$confirm = $crawler->selectButton($this->lang('YES'));
		if ($confirm->count())
		{
			$crawler = self::submit($confirm->form());
		}
		self::assertStringContainsString($this->lang('BBCODE_EDITED'), $crawler->filter('body')->text());
	}
}
