<?php
/**
 *
 * Marketplace / Classificados Extension for phpBB.
 *
 * @copyright (c) 2026, Mundo phpBB
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace mundophpbb\marketplace\notification\type;

/**
 * Shared logic of the three marketplace notification types.
 *
 * The title and message are rendered by the marketplace when the event happens
 * (same text as the marketplace's own notification list) and stored with the
 * notification. Each notification is unique per marketplace notification row.
 */
abstract class base_marketplace extends \phpbb\notification\type\base
{
	/** Marketplace types that e-mail on their own (see cron saved_searches / price drop). */
	const OWN_EMAIL_TYPES = ['saved_search', 'price_drop'];

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	public function set_config(\phpbb\config\config $config)
	{
		$this->config = $config;
	}

	public function set_controller_helper(\phpbb\controller\helper $helper)
	{
		$this->helper = $helper;
	}

	public function is_available()
	{
		return !empty($this->config['marketplace_enabled'])
			&& (!isset($this->config['marketplace_native_notifications']) || !empty($this->config['marketplace_native_notifications']))
			&& $this->auth->acl_get('u_marketplace_view');
	}

	public static function get_item_id($data)
	{
		return (int) $data['notification_id'];
	}

	public static function get_item_parent_id($data)
	{
		return (int) (isset($data['ad_id']) ? $data['ad_id'] : 0);
	}

	public function find_users_for_notification($data, $options = [])
	{
		$options = array_merge(['ignore_users' => []], $options);
		$users = isset($data['user_ids']) ? array_map('intval', (array) $data['user_ids']) : [];
		$recipients = $users ? $this->check_user_notification_options($users, $options) : [];

		// Saved-search alerts and price drops already send their own e-mail (with their own
		// opt-in), so phpBB only adds the board notification for them: no duplicate e-mails.
		if (isset($data['mp_type']) && in_array($data['mp_type'], self::OWN_EMAIL_TYPES, true))
		{
			foreach ($recipients as $user_id => $methods)
			{
				$recipients[$user_id] = array_values(array_diff($methods, ['notification.method.email']));
				if (empty($recipients[$user_id]))
				{
					unset($recipients[$user_id]);
				}
			}
		}

		return $recipients;
	}

	public function users_to_query()
	{
		return [];
	}

	public function get_title()
	{
		return (string) $this->get_data('mp_title');
	}

	public function get_reference()
	{
		$message = (string) $this->get_data('mp_message');

		return $message !== '' ? $message : '';
	}

	public function get_url()
	{
		$ad_id = (int) $this->get_data('mp_ad_id');
		if ($this->helper && $ad_id > 0)
		{
			return $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => $ad_id]);
		}

		return \append_sid("{$this->phpbb_root_path}ucp.{$this->php_ext}", 'i=-mundophpbb-marketplace-ucp-main_module&amp;mode=notifications');
	}

	public function get_email_template()
	{
		return '@mundophpbb_marketplace/marketplace_notification';
	}

	public function get_email_template_variables()
	{
		$board_url = \generate_board_url();
		$ad_id = (int) $this->get_data('mp_ad_id');
		$plain = function ($text) {
			return trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8'));
		};

		return [
			'MP_TITLE'   => $plain($this->get_data('mp_title')),
			'MP_MESSAGE' => $plain($this->get_data('mp_message')),
			'U_MP_LINK'  => $ad_id > 0
				? $board_url . '/app.php/marketplace/ad/' . $ad_id
				: $board_url . '/ucp.' . $this->php_ext . '?i=-mundophpbb-marketplace-ucp-main_module&mode=notifications',
		];
	}

	public function create_insert_array($data, $pre_create_data = [])
	{
		$this->set_data('mp_title', isset($data['title']) ? (string) $data['title'] : '');
		$this->set_data('mp_message', isset($data['message']) ? (string) $data['message'] : '');
		$this->set_data('mp_ad_id', isset($data['ad_id']) ? (int) $data['ad_id'] : 0);
		$this->set_data('mp_type', isset($data['mp_type']) ? (string) $data['mp_type'] : '');

		parent::create_insert_array($data, $pre_create_data);
	}
}
