<?php
/**
 * Marketplace v1.4.40 - help center with articles managed in the ACP.
 *
 * The default articles are written on first use (service\help::ensure_seeded),
 * in the board's language, so the BBCode parser runs in a normal request.
 */
namespace mundophpbb\marketplace\migrations;

class v_1_4_40 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\\mundophpbb\\marketplace\\migrations\\v_1_4_39'];
	}

	public function effectively_installed()
	{
		return isset($this->config['marketplace_version']) && version_compare($this->config['marketplace_version'], '1.4.40', '>=');
	}

	/**
	 * Fixed list (phpBB re-reads it between steps); phpBB's db tools skip existing tables.
	 */
	public function update_schema()
	{
		return [
			'add_tables' => [
				$this->table_prefix . 'marketplace_help' => [
					'COLUMNS' => [
						'help_id'              => ['UINT', null, 'auto_increment'],
						'help_section'         => ['VCHAR:30', ''],
						'help_slug'            => ['VCHAR:80', ''],
						'help_title'           => ['VCHAR_UNI:255', ''],
						'help_body'            => ['MTEXT_UNI', ''],
						'help_bbcode_uid'      => ['VCHAR:8', ''],
						'help_bbcode_bitfield' => ['VCHAR:255', ''],
						'help_bbcode_options'  => ['UINT:11', 7],
						'help_order'           => ['UINT', 0],
						'help_enabled'         => ['BOOL', 1],
						'help_updated'         => ['TIMESTAMP', 0],
					],
					'PRIMARY_KEY' => 'help_id',
					'KEYS' => [
						'help_slug'    => ['UNIQUE', ['help_slug']],
						'section_order' => ['INDEX', ['help_section', 'help_order']],
					],
				],
			],
		];
	}

	public function revert_schema()
	{
		return [
			'drop_tables' => [
				$this->table_prefix . 'marketplace_help',
			],
		];
	}

	public function update_data()
	{
		return [
			['config.add', ['marketplace_help_enabled', 1]],
			['config.add', ['marketplace_help_safety_tips', 1]],
			['config.add', ['marketplace_help_seeded', 0]],
			['custom', [[$this, 'add_acp_mode']]],
			['config.update', ['marketplace_version', '1.4.40']],
		];
	}

	public function revert_data()
	{
		return [
			['config.remove', ['marketplace_help_enabled']],
			['config.remove', ['marketplace_help_safety_tips']],
			['config.remove', ['marketplace_help_seeded']],
			['module.remove', ['acp', 'MARKETPLACE_TITLE', 'MARKETPLACE_ACP_HELP']],
		];
	}

	/**
	 * Add ACP › Marketplace › Help center (skipped when it already exists).
	 */
	public function add_acp_mode()
	{
		global $phpbb_container;

		if (!isset($phpbb_container))
		{
			return;
		}

		$basename = '\\mundophpbb\\marketplace\\acp\\main_module';
		$sql = 'SELECT module_id
			FROM ' . MODULES_TABLE . "
			WHERE module_class = 'acp'
				AND module_basename = '" . $this->db->sql_escape($basename) . "'
				AND module_mode = 'help'";
		$result = $this->db->sql_query_limit($sql, 1);
		$exists = (int) $this->db->sql_fetchfield('module_id');
		$this->db->sql_freeresult($result);

		if ($exists)
		{
			return;
		}

		$phpbb_container->get('migrator.tool.module')->add('acp', 'MARKETPLACE_TITLE', [
			'module_basename' => $basename,
			'modes' => ['help'],
		]);
	}
}
