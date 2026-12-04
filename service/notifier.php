<?php
/**
 *
 * Marketplace / Classificados Extension for phpBB.
 *
 * @copyright (c) 2026, Mundo phpBB
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace mundophpbb\marketplace\service;

/**
 * Mirrors marketplace notifications into phpBB's native notification system.
 *
 * The marketplace keeps its own notifications table (UCP › Marketplace ›
 * Notifications). When "native notifications" is on, every notification is
 * also sent through phpBB, so it shows in the board's notification bell and,
 * depending on each member's preferences (UCP › Board preferences › Edit
 * notification options), by e-mail. Members choose per category:
 * alerts, trades and their own ads.
 */
class notifier
{
	const TYPE_ALERT = 'mundophpbb.marketplace.notification.type.alert';
	const TYPE_TRADE = 'mundophpbb.marketplace.notification.type.trade';
	const TYPE_AD    = 'mundophpbb.marketplace.notification.type.ad';

	/** @var \phpbb\notification\manager */
	protected $manager;

	/** @var \phpbb\config\config */
	protected $config;

	public function __construct($manager, $config)
	{
		$this->manager = $manager;
		$this->config = $config;
	}

	/**
	 * @return bool Whether native notifications are switched on in the ACP
	 */
	public function is_enabled()
	{
		return !isset($this->config['marketplace_native_notifications']) || !empty($this->config['marketplace_native_notifications']);
	}

	/**
	 * Native notification type for a marketplace notification type.
	 *
	 * @param string $type e.g. "price_drop", "purchase_approved", "ad_expired"
	 * @return string
	 */
	public static function category($type)
	{
		$type = (string) $type;
		if (in_array($type, ['saved_search', 'price_drop', 'seller_new_ad'], true))
		{
			return self::TYPE_ALERT;
		}
		if (preg_match('/^(purchase|message|payment|promotion|review|sale|offer|question)_/', $type))
		{
			return self::TYPE_TRADE;
		}

		return self::TYPE_AD;
	}

	/**
	 * Send one native notification. Never throws: a failure here must not break
	 * the action that produced the notification.
	 *
	 * @param int    $user_id
	 * @param int    $ad_id
	 * @param string $type            Marketplace notification type
	 * @param string $title           Already rendered (HTML-safe) title
	 * @param string $message         Already rendered (HTML-safe) message
	 * @param int    $notification_id Row id in the marketplace notifications table (unique item id)
	 * @return bool
	 */
	public function send($user_id, $ad_id, $type, $title, $message, $notification_id)
	{
		$user_id = (int) $user_id;
		if (!$this->is_enabled() || $user_id <= 0 || $user_id === ANONYMOUS || (int) $notification_id <= 0)
		{
			return false;
		}

		try
		{
			$this->manager->add_notifications(self::category($type), [
				'notification_id' => (int) $notification_id,
				'user_ids'        => [$user_id],
				'ad_id'           => (int) $ad_id,
				'mp_type'         => (string) $type,
				'title'           => (string) $title,
				'message'         => (string) $message,
			]);
		}
		catch (\Exception $e)
		{
			return false;
		}

		return true;
	}

	/**
	 * Register the three types (called when the extension is enabled).
	 */
	public function enable_types()
	{
		foreach ([self::TYPE_ALERT, self::TYPE_TRADE, self::TYPE_AD] as $type)
		{
			$this->manager->enable_notifications($type);
		}
	}

	public function disable_types()
	{
		foreach ([self::TYPE_ALERT, self::TYPE_TRADE, self::TYPE_AD] as $type)
		{
			$this->manager->disable_notifications($type);
		}
	}

	public function purge_types()
	{
		foreach ([self::TYPE_ALERT, self::TYPE_TRADE, self::TYPE_AD] as $type)
		{
			$this->manager->purge_notifications($type);
		}
	}
}
