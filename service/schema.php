<?php
/**
 *
 * Marketplace / Classificados Extension for phpBB.
 *
 * @copyright (c) 2026, Mundo phpBB
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace mundophpbb\marketplace\service;

/**
 * Portable, cached schema inspection.
 *
 * Replaces the MySQL-only "SHOW TABLES" / "SHOW COLUMNS" queries that used to run
 * on every request. Results go through phpBB's db tools (works on MySQL, MariaDB,
 * PostgreSQL, SQLite and MSSQL) and are cached per extension version, so they are
 * refreshed automatically whenever a new migration changes marketplace_version.
 */
class schema
{
	/** @var \phpbb\db\tools\tools_interface */
	protected $db_tools;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var array|null */
	protected $data = null;

	/** @var bool */
	protected $dirty = false;

	public function __construct(\phpbb\db\tools\tools_interface $db_tools, \phpbb\cache\driver\driver_interface $cache, \phpbb\config\config $config)
	{
		$this->db_tools = $db_tools;
		$this->cache = $cache;
		$this->config = $config;
	}

	/**
	 * @param string $table Full table name (with prefix)
	 * @return bool
	 */
	public function table_exists($table)
	{
		$table = (string) $table;
		if ($table === '')
		{
			return false;
		}

		$this->load();
		$key = 't:' . $table;
		if (!isset($this->data[$key]))
		{
			$this->data[$key] = (bool) $this->db_tools->sql_table_exists($table);
			$this->dirty = true;
			$this->save();
		}

		return $this->data[$key];
	}

	/**
	 * @param string $table  Full table name (with prefix)
	 * @param string $column Column name
	 * @return bool
	 */
	public function column_exists($table, $column)
	{
		$table = (string) $table;
		$column = (string) $column;
		if ($table === '' || $column === '' || !$this->table_exists($table))
		{
			return false;
		}

		$key = 'c:' . $table . '.' . $column;
		if (!isset($this->data[$key]))
		{
			$this->data[$key] = (bool) $this->db_tools->sql_column_exists($table, $column);
			$this->dirty = true;
			$this->save();
		}

		return $this->data[$key];
	}

	/**
	 * Forget cached results (call after changing the schema).
	 */
	public function reset()
	{
		$this->data = [];
		$this->dirty = false;
		$this->cache->destroy($this->cache_key());
	}

	protected function load()
	{
		if ($this->data !== null)
		{
			return;
		}

		$cached = $this->cache->get($this->cache_key());
		$this->data = is_array($cached) ? $cached : [];
	}

	protected function save()
	{
		if ($this->dirty && is_array($this->data))
		{
			$this->cache->put($this->cache_key(), $this->data, 86400);
			$this->dirty = false;
		}
	}

	protected function cache_key()
	{
		$version = isset($this->config['marketplace_version']) ? (string) $this->config['marketplace_version'] : '0';

		return '_marketplace_schema_' . preg_replace('/[^0-9a-z]/i', '_', $version);
	}
}
