<?php
/**
 * Marketplace v1.4.31 - optional stock, location presets and pending ad emails.
 */
namespace mundophpbb\marketplace\migrations;

class v_1_4_31 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_30'];
	}

	public function effectively_installed()
	{
		return isset($this->config['marketplace_version']) && version_compare($this->config['marketplace_version'], '1.4.31', '>=');
	}

	public function update_schema()
	{
		$table = $this->table_prefix . 'marketplace_locations';

		if ($this->db_tools->sql_table_exists($table))
		{
			return [];
		}

		return [
			'add_tables' => [
				$table => [
					'COLUMNS' => [
						'location_id'      => ['UINT', null, 'auto_increment'],
						'location_type'    => ['VCHAR:20', ''],
						'parent_value'     => ['VCHAR:120', ''],
						'location_label'   => ['VCHAR:255', ''],
						'location_value'   => ['VCHAR:255', ''],
						'location_order'   => ['UINT', 0],
						'location_enabled' => ['BOOL', 1],
					],
					'PRIMARY_KEY' => 'location_id',
					'KEYS' => [
						'type_order' => ['INDEX', ['location_type', 'location_order']],
						'type_value' => ['INDEX', ['location_type', 'location_value']],
						'parent'     => ['INDEX', ['location_type', 'parent_value']],
					],
				],
			],
		];
	}

	public function update_data()
	{
		return [
			['config.add', ['marketplace_show_city', 1]],
			['config.add', ['marketplace_location_presets_enabled', 0]],
			['config.add', ['marketplace_location_country_depends_region', 1]],
			['config.add', ['marketplace_notify_admin_pending_email', 1]],
			['config.update', ['marketplace_version', '1.4.31']],
		];
	}

	public function revert_schema()
	{
		return [
			'drop_tables' => [
				$this->table_prefix . 'marketplace_locations',
			],
		];
	}
}
