<?php
namespace mundophpbb\marketplace\migrations;

class v_1_4_42 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_41'];
	}

	public function update_schema()
	{
		return ['add_columns' => [$this->table_prefix . 'marketplace_purchases' => [
			'shipment_carrier' => ['VCHAR_UNI:100', ''],
			'shipment_tracking' => ['VCHAR_UNI:100', ''],
			'shipment_time' => ['TIMESTAMP', 0],
			'receipt_time' => ['TIMESTAMP', 0],
		]]];
	}

	public function revert_schema()
	{
		return ['drop_columns' => [$this->table_prefix . 'marketplace_purchases' => ['shipment_carrier', 'shipment_tracking', 'shipment_time', 'receipt_time']]];
	}

	public function update_data()
	{
		return [['config.update', ['marketplace_version', '1.4.42']]];
	}
}
