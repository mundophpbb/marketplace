<?php
/**
 * Marketplace v1.4.37 - paused ads (status 6, vacation mode) and RSS feeds.
 */
namespace mundophpbb\marketplace\migrations;

class v_1_4_37 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_36'];
	}

	public function effectively_installed()
	{
		return isset($this->config['marketplace_version']) && version_compare($this->config['marketplace_version'], '1.4.37', '>=');
	}

	/**
	 * Fixed list (phpBB re-reads it between steps); phpBB's db tools skip existing columns.
	 */
	public function update_schema()
	{
		return [
			'add_columns' => [
				$this->table_prefix . 'marketplace_ads' => [
					'ad_paused_at'        => ['TIMESTAMP', 0],
					'ad_paused_remaining' => ['UINT', 0],
				],
			],
		];
	}

	public function revert_schema()
	{
		return [
			'drop_columns' => [
				$this->table_prefix . 'marketplace_ads' => [
					'ad_paused_at',
					'ad_paused_remaining',
				],
			],
		];
	}

	public function update_data()
	{
		return [
			['config.add', ['marketplace_rss_enabled', 1]],
			['custom', [[$this, 'convert_owner_paused_ads']]],
			['config.update', ['marketplace_version', '1.4.37']],
		];
	}

	public function revert_data()
	{
		return [
			['config.remove', ['marketplace_rss_enabled']],
			['custom', [[$this, 'revert_paused_ads']]],
		];
	}

	/**
	 * Until 1.9.9 the seller's "Pause" button used status 4 (hidden) with the seller as
	 * ad_hidden_by. Those ads become status 6, keeping the validity they had left;
	 * ads hidden by a moderator stay hidden.
	 */
	public function convert_owner_paused_ads()
	{
		$table = $this->table_prefix . 'marketplace_ads';
		$sql = 'UPDATE ' . $table . '
			SET ad_status = 6,
				ad_paused_at = ad_hidden_at,
				ad_paused_remaining = CASE WHEN ad_expires > ad_hidden_at AND ad_hidden_at > 0 THEN ad_expires - ad_hidden_at ELSE 0 END,
				ad_hidden_at = 0,
				ad_hidden_by = 0,
				ad_hidden_reason = \'\'
			WHERE ad_status = 4
				AND ad_hidden_by > 0
				AND ad_hidden_by = user_id';
		$this->db->sql_query($sql);
	}

	/**
	 * Older versions do not know status 6: give paused ads back as hidden by their owner.
	 */
	public function revert_paused_ads()
	{
		$table = $this->table_prefix . 'marketplace_ads';
		$this->db->sql_query('UPDATE ' . $table . '
			SET ad_status = 4, ad_hidden_at = ' . time() . ', ad_hidden_by = user_id
			WHERE ad_status = 6');
	}
}
