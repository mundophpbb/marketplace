<?php
/**
 * Marketplace 2.1.3 - switch for the "Latest ads" block on the board index.
 *
 * @copyright (c) 2026, Mundo phpBB
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace mundophpbb\marketplace\migrations;

class v_1_4_44 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_43'];
	}

	public function effectively_installed()
	{
		return isset($this->config['marketplace_index_latest_ads']);
	}

	public function update_data()
	{
		return [
			// Number of latest ads shown on the board index (0 = block hidden). 5 keeps the current behaviour.
			['config.add', ['marketplace_index_latest_ads', 5]],
			['config.update', ['marketplace_version', '1.4.44']],
		];
	}

	public function revert_data()
	{
		return [
			['config.remove', ['marketplace_index_latest_ads']],
		];
	}
}
