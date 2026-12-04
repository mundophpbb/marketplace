<?php
/**
 * Marketplace v1.4.38 - price offers and public questions on ads.
 */
namespace mundophpbb\marketplace\migrations;

class v_1_4_38 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_37'];
	}

	public function effectively_installed()
	{
		return isset($this->config['marketplace_version']) && version_compare($this->config['marketplace_version'], '1.4.38', '>=');
	}

	/**
	 * Fixed list (phpBB re-reads it between steps); phpBB's db tools skip existing tables.
	 */
	public function update_schema()
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'marketplace_offers' => [
					'COLUMNS' => [
						'offer_id'             => ['UINT', null, 'auto_increment'],
						'ad_id'                => ['UINT', 0],
						'buyer_id'             => ['UINT', 0],
						'seller_id'            => ['UINT', 0],
						'offer_amount_cents'   => ['UINT:11', 0],
						'counter_amount_cents' => ['UINT:11', 0],
						'final_amount_cents'   => ['UINT:11', 0],
						'offer_currency'       => ['VCHAR:20', ''],
						'offer_message'        => ['TEXT_UNI', ''],
						'offer_status'         => ['TINT:1', 0],
						'offer_created'        => ['TIMESTAMP', 0],
						'offer_updated'        => ['TIMESTAMP', 0],
						'offer_expires'        => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'offer_id',
					'KEYS' => [
						'ad_buyer'      => ['INDEX', ['ad_id', 'buyer_id']],
						'seller_status' => ['INDEX', ['seller_id', 'offer_status']],
						'buyer_created' => ['INDEX', ['buyer_id', 'offer_created']],
						'status_exp'    => ['INDEX', ['offer_status', 'offer_expires']],
					],
				],
				$this->table_prefix . 'marketplace_questions' => [
					'COLUMNS' => [
						'question_id'   => ['UINT', null, 'auto_increment'],
						'ad_id'         => ['UINT', 0],
						'asker_id'      => ['UINT', 0],
						'seller_id'     => ['UINT', 0],
						'question_text' => ['TEXT_UNI', ''],
						'question_time' => ['TIMESTAMP', 0],
						'answer_text'   => ['TEXT_UNI', ''],
						'answer_time'   => ['TIMESTAMP', 0],
						'answer_by'     => ['UINT', 0],
					],
					'PRIMARY_KEY' => 'question_id',
					'KEYS' => [
						'ad_time'       => ['INDEX', ['ad_id', 'question_time']],
						'asker_time'    => ['INDEX', ['asker_id', 'question_time']],
						'seller_answer' => ['INDEX', ['seller_id', 'answer_time']],
					],
				],
			],
		];
	}

	public function revert_schema()
	{
		return [
			'drop_tables' => [
				$this->table_prefix . 'marketplace_offers',
				$this->table_prefix . 'marketplace_questions',
			],
		];
	}

	public function update_data()
	{
		return [
			['config.add', ['marketplace_offers_enabled', 1]],
			['config.add', ['marketplace_offer_min_percent', 50]],
			['config.add', ['marketplace_offer_expire_days', 3]],
			['config.add', ['marketplace_questions_enabled', 1]],
			['config.add', ['marketplace_questions_per_hour', 5]],
			['custom', [[$this, 'add_ucp_mode']]],
			['config.update', ['marketplace_version', '1.4.38']],
		];
	}

	public function revert_data()
	{
		return [
			['config.remove', ['marketplace_offers_enabled']],
			['config.remove', ['marketplace_offer_min_percent']],
			['config.remove', ['marketplace_offer_expire_days']],
			['config.remove', ['marketplace_questions_enabled']],
			['config.remove', ['marketplace_questions_per_hour']],
			['module.remove', ['ucp', 'UCP_MARKETPLACE_TITLE', 'UCP_MARKETPLACE_OFFERS']],
		];
	}

	/**
	 * Add UCP › Marketplace › Offers (skipped when it already exists).
	 */
	public function add_ucp_mode()
	{
		global $phpbb_container;

		if (!isset($phpbb_container))
		{
			return;
		}

		$basename = '\\mundophpbb\\marketplace\\ucp\\main_module';
		$sql = 'SELECT module_id
			FROM ' . MODULES_TABLE . "
			WHERE module_class = 'ucp'
				AND module_basename = '" . $this->db->sql_escape($basename) . "'
				AND module_mode = 'offers'";
		$result = $this->db->sql_query_limit($sql, 1);
		$exists = (int) $this->db->sql_fetchfield('module_id');
		$this->db->sql_freeresult($result);

		if ($exists)
		{
			return;
		}

		$phpbb_container->get('migrator.tool.module')->add('ucp', 'UCP_MARKETPLACE_TITLE', [
			'module_basename' => $basename,
			'modes' => ['offers'],
		]);
	}
}
