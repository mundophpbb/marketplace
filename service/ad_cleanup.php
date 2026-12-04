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
 * Removes the rows that only make sense while an ad exists.
 *
 * Deleted: favorites, comparison list entries, custom field values, edit history,
 * unique-view log, saved-search hits, the ad's notifications and its reports.
 *
 * Kept on purpose: purchases, promotions, payment logs and reviews (financial
 * records and seller reputation), moderation logs (audit trail) and member
 * conversations/messages (private correspondence).
 */
class ad_cleanup
{
	/** Tables (suffix after the prefix) whose rows are removed with the ad. */
	const RELATED = [
		'marketplace_favorites',
		'marketplace_compare',
		'marketplace_ad_field_values',
		'marketplace_ad_edit_history',
		'marketplace_price_history',
		'marketplace_ad_views',
		'marketplace_saved_search_hits',
		'marketplace_offers',
		'marketplace_questions',
		'marketplace_notifications',
		'marketplace_reports',
	];

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var schema|null */
	protected $schema;

	/** @var string */
	protected $table_ads;

	/**
	 * @param \phpbb\db\driver\driver_interface $db
	 * @param schema|null                       $schema
	 * @param string                            $table_ads Full ads table name (prefix + marketplace_ads)
	 */
	public function __construct($db, $schema, $table_ads)
	{
		$this->db = $db;
		$this->schema = $schema;
		$this->table_ads = (string) $table_ads;
	}

	/**
	 * @param int $ad_id
	 * @return string[] Tables that were cleaned
	 */
	public function delete_related($ad_id)
	{
		$ad_id = (int) $ad_id;
		$cleaned = [];
		if ($ad_id <= 0)
		{
			return $cleaned;
		}

		foreach (self::RELATED as $suffix)
		{
			$table = preg_replace('/marketplace_ads$/', $suffix, $this->table_ads);
			if ($this->schema && !$this->schema->table_exists($table))
			{
				continue;
			}

			$this->db->sql_return_on_error(true);
			$ok = $this->db->sql_query('DELETE FROM ' . $table . ' WHERE ad_id = ' . $ad_id);
			$this->db->sql_return_on_error(false);
			if ($ok)
			{
				$cleaned[] = $table;
			}
		}

		return $cleaned;
	}
}
