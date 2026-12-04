<?php
/**
 * Marketplace v1.4.32 - "reserved" flag for ads and unique view tracking.
 */
namespace mundophpbb\marketplace\migrations;

class v_1_4_32 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_31'];
	}

	public function effectively_installed()
	{
		return isset($this->config['marketplace_version']) && version_compare($this->config['marketplace_version'], '1.4.32', '>=');
	}

	/**
	 * Must return the same list on every call: phpBB re-reads it after each step and
	 * resumes by index. phpBB's db tools already skip tables/columns that exist.
	 */
	public function update_schema()
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'marketplace_ad_views' => [
					'COLUMNS' => [
						'ad_id'       => ['UINT', 0],
						'viewer_hash' => ['CHAR:32', ''],
						'view_time'   => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => ['ad_id', 'viewer_hash'],
					'KEYS' => [
						'view_time' => ['INDEX', 'view_time'],
					],
				],
			],
			'add_columns' => [
				$this->table_prefix . 'marketplace_ads' => [
					'ad_reserved'    => ['BOOL', 0],
					'ad_reserved_at' => ['TIMESTAMP', 0],
				],
			],
		];
	}

	public function update_data()
	{
		return [
			['config.update', ['marketplace_version', '1.4.32']],
		];
	}

	public function revert_schema()
	{
		return [
			'drop_columns' => [
				$this->table_prefix . 'marketplace_ads' => [
					'ad_reserved',
					'ad_reserved_at',
				],
			],
			'drop_tables' => [
				$this->table_prefix . 'marketplace_ad_views',
			],
		];
	}
}
