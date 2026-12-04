<?php
/**
 * Marketplace v1.4.34 - price-drop alerts, similar ads, safety tips (settings only).
 */
namespace mundophpbb\marketplace\migrations;

class v_1_4_34 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_33'];
	}

	public function effectively_installed()
	{
		return isset($this->config['marketplace_version']) && version_compare($this->config['marketplace_version'], '1.4.34', '>=');
	}

	/**
	 * Fixed list (phpBB re-reads it between steps); config.add skips existing keys.
	 */
	public function update_data()
	{
		return [
			['config.add', ['marketplace_price_drop_alerts', 1]],
			['config.add', ['marketplace_price_drop_email', 1]],
			['config.add', ['marketplace_similar_ads', 1]],
			['config.add', ['marketplace_safety_tips', 1]],
			['config.add', ['marketplace_share_buttons', 1]],
			['config.update', ['marketplace_version', '1.4.34']],
		];
	}

	public function revert_data()
	{
		return [
			['config.remove', ['marketplace_price_drop_alerts']],
			['config.remove', ['marketplace_price_drop_email']],
			['config.remove', ['marketplace_similar_ads']],
			['config.remove', ['marketplace_safety_tips']],
			['config.remove', ['marketplace_share_buttons']],
		];
	}
}
