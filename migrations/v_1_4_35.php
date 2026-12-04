<?php
/**
 * Marketplace v1.4.35 - native phpBB notifications and ad drafts (settings only).
 */
namespace mundophpbb\marketplace\migrations;

class v_1_4_35 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_34'];
	}

	public function effectively_installed()
	{
		return isset($this->config['marketplace_version']) && version_compare($this->config['marketplace_version'], '1.4.35', '>=');
	}

	/**
	 * Fixed list (phpBB re-reads it between steps); config.add skips existing keys.
	 */
	public function update_data()
	{
		return [
			['config.add', ['marketplace_native_notifications', 1]],
			['config.add', ['marketplace_drafts_enabled', 1]],
			['config.add', ['marketplace_drafts_max', 5]],
			['config.update', ['marketplace_version', '1.4.35']],
		];
	}

	public function revert_data()
	{
		return [
			['config.remove', ['marketplace_native_notifications']],
			['config.remove', ['marketplace_drafts_enabled']],
			['config.remove', ['marketplace_drafts_max']],
		];
	}
}
