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
 * Marketplace notifications: trade (see service/notifier.php for the mapping).
 */
class trade extends base_marketplace
{
	public static $notification_option = [
		'lang'  => 'MARKETPLACE_NOTIFICATION_OPTION_TRADE',
		'group' => 'MARKETPLACE_NOTIFICATION_GROUP',
	];

	public function get_type()
	{
		return 'mundophpbb.marketplace.notification.type.trade';
	}
}
