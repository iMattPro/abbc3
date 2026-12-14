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

use phpbb\language\language;
use phpbb\template\template;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use vse\abbc3\core\acp_manager;

/**
 * Event listener
 */
class acp_listener implements EventSubscriberInterface
{
	/** @var acp_manager */
	protected $acp_manager;

	/** @var language */
	protected $language;

	/** @var template */
	protected $template;

	/**
	 * Constructor
	 *
	 * @param acp_manager $acp_manager
	 * @param language $language
	 * @param template $template
	 * @access public
	 */
	public function __construct(acp_manager $acp_manager, language $language, template $template)
	{
		$this->acp_manager = $acp_manager;
		$this->language = $language;
		$this->template = $template;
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
			'core.acp_bbcodes_modify_create'		=> 'acp_bbcodes_modify_create',
			'core.acp_bbcodes_modify_create_after'	=> 'acp_bbcodes_modify_create_after',
			'core.acp_bbcodes_delete_after'			=> 'acp_bbcodes_delete_after',
			'core.acp_bbcodes_edit_add'				=> 'acp_bbcodes_group_select_box',
			'core.acp_extensions_run_action_after'	=> 'warn_before_disable',
		];
	}

	/**
	 * Carry the selected BBCode groups through phpBB’s unsafe-template confirmation.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @access public
	 */
	public function acp_bbcodes_modify_create($event)
	{
		// Get the BBCode groups from the form
		$bbcode_group = $this->acp_manager->get_bbcode_group_form_data();
		// Supply BBCode groups to hidden form fields
		$event->update_subarray('hidden_fields', 'bbcode_group', $bbcode_group);
	}

	/**
	 * Save the group restrictions and toolbar entry after phpBB saves the BBCode.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @throws \Throwable If saving the groups or toolbar entry fails
	 */
	public function acp_bbcodes_modify_create_after($event)
	{
		$this->acp_manager->save_bbcode_groups((int) $event['bbcode_id']);
		$this->acp_manager->register_bbcode((int) $event['bbcode_id'], $event['sql_ary']['bbcode_tag'], !empty($event['sql_ary']['display_on_posting']));
	}

	/**
	 * Remove the deleted BBCode’s toolbar entry and group restrictions.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @throws \Throwable If removing the toolbar entry or group assignments fails
	 */
	public function acp_bbcodes_delete_after($event)
	{
		$this->acp_manager->remove_toolbar_bbcode((int) $event['bbcode_id']);
	}

	/**
	 * Supply the group permissions checklist on the BBCode edit page.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 * @access public
	 */
	public function acp_bbcodes_group_select_box($event)
	{
		$this->language->add_lang('acp_abbc3', 'vse/abbc3');
		$bbcode_group = ($event['action'] === 'edit') ? $this->acp_manager->get_bbcode_group_data($event['bbcode_id']) : [];

		$event->update_subarray('tpl_ary', 'ABBC3_BBCODE_GROUPS', $this->acp_manager->bbcode_group_select_options($bbcode_group));
	}

	/**
	 * Warn about hidden text and attachments on ABBC3's disable confirmation.
	 *
	 * @param \phpbb\event\data $event The event object
	 * @return void
	 */
	public function warn_before_disable($event)
	{
		if ($event['action'] !== 'disable_pre' || $event['ext_name'] !== 'vse/abbc3' || $event['tpl_name'] !== 'acp_ext_disable')
		{
			return;
		}

		$this->language->add_lang('acp_abbc3_disable', 'vse/abbc3');
		$this->template->append_var('CONFIRM_MESSAGE',
			'<br><br><strong>' . $this->language->lang('ABBC3_DISABLE_WARNING') . '</strong><br><br>'
			. $this->language->lang('ABBC3_DISABLE_FOR_UPDATE') . '<br><br>'
			. $this->language->lang('ABBC3_DISABLE_FOR_REMOVAL')
		);
	}
}
