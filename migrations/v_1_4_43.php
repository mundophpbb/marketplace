<?php
/**
 * Marketplace 2.1.0 - automatic closing of stale open purchases.
 *
 * @copyright (c) 2026, Mundo phpBB
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace mundophpbb\marketplace\migrations;

class v_1_4_43 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_42'];
	}

	public function effectively_installed()
	{
		return isset($this->config['marketplace_purchase_stale_days']);
	}

	public function update_data()
	{
		return [
			// Days a purchase may stay pending or awaiting payment before the cron closes it (0 = never).
			['config.add', ['marketplace_purchase_stale_days', 14]],
			['config.update', ['marketplace_version', '1.4.43']],
		];
	}

	public function revert_data()
	{
		return [
			['config.remove', ['marketplace_purchase_stale_days']],
		];
	}
}
