<?php
/**
 * Marketplace v1.4.39 - pay an accepted offer through the direct purchase.
 */
namespace mundophpbb\marketplace\migrations;

class v_1_4_39 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_38'];
	}

	public function effectively_installed()
	{
		return isset($this->config['marketplace_version']) && version_compare($this->config['marketplace_version'], '1.4.39', '>=');
	}

	/**
	 * Fixed list (phpBB re-reads it between steps); phpBB's db tools skip existing columns.
	 */
	public function update_schema()
	{
		return [
			'add_columns' => [
				$this->table_prefix . 'marketplace_offers' => [
					'offer_purchase_id' => ['UINT', 0],
				],
			],
		];
	}

	public function revert_schema()
	{
		return [
			'drop_columns' => [
				$this->table_prefix . 'marketplace_offers' => [
					'offer_purchase_id',
				],
			],
		];
	}

	public function update_data()
	{
		return [
			['custom', [[$this, 'open_payment_window']]],
			['config.update', ['marketplace_version', '1.4.39']],
		];
	}

	/**
	 * Offers accepted under 1.11.0 kept the deadline of the original proposal; give them a
	 * full payment window starting now, so the update does not lapse deals that were just made.
	 */
	public function open_payment_window()
	{
		$days = isset($this->config['marketplace_offer_expire_days']) ? max(1, min(30, (int) $this->config['marketplace_offer_expire_days'])) : 3;
		$this->db->sql_query('UPDATE ' . $this->table_prefix . 'marketplace_offers
			SET offer_expires = ' . (time() + $days * 86400) . '
			WHERE offer_status = 1 AND offer_purchase_id = 0');
	}
}
