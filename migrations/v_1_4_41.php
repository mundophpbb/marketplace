<?php
namespace mundophpbb\marketplace\migrations;

class v_1_4_41 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_40'];
	}

	public function update_schema()
	{
		return ['add_tables' => [$this->table_prefix . 'marketplace_price_history' => [
			'COLUMNS' => [
				'history_id' => ['UINT', null, 'auto_increment'],
				'ad_id' => ['UINT', 0],
				'old_cents' => ['BINT', 0],
				'new_cents' => ['BINT', 0],
				'currency' => ['VCHAR_UNI:30', ''],
				'change_time' => ['TIMESTAMP', 0],
			],
			'PRIMARY_KEY' => 'history_id',
			'KEYS' => ['ad_history' => ['INDEX', ['ad_id', 'history_id']]],
		]]];
	}

	public function revert_schema()
	{
		return ['drop_tables' => [$this->table_prefix . 'marketplace_price_history']];
	}

	public function update_data()
	{
		return [['config.update', ['marketplace_version', '1.4.41']]];
	}
}
