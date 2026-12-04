<?php
/**
 * Marketplace v1.4.36 - posting limits for new accounts and duplicate ad detection (settings only).
 */
namespace mundophpbb\marketplace\migrations;

class v_1_4_36 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_35'];
	}

	public function effectively_installed()
	{
		return isset($this->config['marketplace_version']) && version_compare($this->config['marketplace_version'], '1.4.36', '>=');
	}

	/**
	 * Fixed list (phpBB re-reads it between steps); config.add skips existing keys.
	 */
	public function update_data()
	{
		return [
			['config.add', ['marketplace_newuser_days', 7]],
			['config.add', ['marketplace_newuser_ads_per_hour', 2]],
			['config.add', ['marketplace_duplicate_action', 1]],
			['config.update', ['marketplace_version', '1.4.36']],
		];
	}

	public function revert_data()
	{
		return [
			['config.remove', ['marketplace_newuser_days']],
			['config.remove', ['marketplace_newuser_ads_per_hour']],
			['config.remove', ['marketplace_duplicate_action']],
		];
	}
}
