<?php
/**
 * Marketplace v1.4.33 - saved searches with alerts.
 */
namespace mundophpbb\marketplace\migrations;

class v_1_4_33 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_32'];
	}

	public function effectively_installed()
	{
		return isset($this->config['marketplace_version']) && version_compare($this->config['marketplace_version'], '1.4.33', '>=');
	}

	/**
	 * Must return the same list on every call: phpBB re-reads it after each step and
	 * resumes by index. phpBB's db tools already skip tables/columns that exist.
	 *
	 * The ads columns repeat v_1_4_32 on purpose: in 1.9.3 that migration could finish
	 * without creating ad_reserved, so this run repairs boards that installed it.
	 */
	public function update_schema()
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'marketplace_saved_searches' => [
					'COLUMNS' => [
						'search_id'          => ['UINT', null, 'auto_increment'],
						'user_id'            => ['UINT', 0],
						'search_name'        => ['VCHAR_UNI', ''],
						'search_params'      => ['TEXT_UNI', ''],
						'search_fingerprint' => ['CHAR:32', ''],
						'search_frequency'   => ['TINT:1', 1],
						'search_email'       => ['BOOL', 1],
						'search_active'      => ['BOOL', 1],
						'search_created'     => ['TIMESTAMP', 0],
						'search_last_run'    => ['TIMESTAMP', 0],
						'search_last_sent'   => ['TIMESTAMP', 0],
						'search_total_sent'  => ['UINT', 0],
					],
					'PRIMARY_KEY' => 'search_id',
					'KEYS' => [
						'user_id'     => ['INDEX', 'user_id'],
						'active_run'  => ['INDEX', ['search_active', 'search_last_run']],
						'fingerprint' => ['INDEX', ['user_id', 'search_fingerprint']],
					],
				],
				$this->table_prefix . 'marketplace_saved_search_hits' => [
					'COLUMNS' => [
						'search_id' => ['UINT', 0],
						'ad_id'     => ['UINT', 0],
						'hit_time'  => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => ['search_id', 'ad_id'],
					'KEYS' => [
						'hit_time' => ['INDEX', 'hit_time'],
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
			['config.add', ['marketplace_saved_search_enabled', 1]],
			['config.add', ['marketplace_saved_search_max', 10]],
			['config.add', ['marketplace_saved_search_email', 1]],
			['config.add', ['marketplace_cron_last_saved_search', 0]],
			['custom', [[$this, 'add_ucp_mode']]],
			['config.update', ['marketplace_version', '1.4.33']],
		];
	}

	/**
	 * Add the "Saved searches" UCP page (idempotent, like install_ucp_module).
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
				AND module_mode = 'searches'";
		$result = $this->db->sql_query_limit($sql, 1);
		$exists = (int) $this->db->sql_fetchfield('module_id');
		$this->db->sql_freeresult($result);

		if ($exists)
		{
			return;
		}

		$phpbb_container->get('migrator.tool.module')->add('ucp', 'UCP_MARKETPLACE_TITLE', [
			'module_basename' => $basename,
			'modes' => ['searches'],
		]);
	}

	public function revert_data()
	{
		return [
			['config.remove', ['marketplace_saved_search_enabled']],
			['config.remove', ['marketplace_saved_search_max']],
			['config.remove', ['marketplace_saved_search_email']],
			['config.remove', ['marketplace_cron_last_saved_search']],
			['module.remove', ['ucp', 'UCP_MARKETPLACE_TITLE', 'UCP_MARKETPLACE_SEARCHES']],
		];
	}

	public function revert_schema()
	{
		return [
			'drop_tables' => [
				$this->table_prefix . 'marketplace_saved_searches',
				$this->table_prefix . 'marketplace_saved_search_hits',
			],
		];
	}
}
