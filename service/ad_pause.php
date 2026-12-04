<?php
/**
 * Marketplace — pausing and resuming ads (single ad or "vacation mode").
 *
 * A paused ad has status 6. It is hidden from every public list (they only show status 1),
 * does not expire while paused and keeps the validity it had left: resuming gives it back
 * (at least one day), so pausing never costs the seller time and never grants extra time.
 * Status 4 ("hidden") stays reserved for moderators.
 */

namespace mundophpbb\marketplace\service;

class ad_pause
{
	const STATUS_PAUSED = 6;
	const MIN_REMAINING = 86400;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var string */
	protected $table_ads;

	/** @var \mundophpbb\marketplace\service\schema|null */
	protected $schema;

	public function __construct($db, $table_ads, $schema = null)
	{
		$this->db = $db;
		$this->table_ads = $table_ads;
		$this->schema = $schema;
	}

	/**
	 * Pause active ads matching a WHERE fragment (already escaped / cast by the caller).
	 *
	 * @return int Number of ads paused
	 */
	public function pause($where, $now = null)
	{
		$now = $now === null ? time() : (int) $now;
		$set = 'ad_status = ' . self::STATUS_PAUSED . ', ad_updated = ' . $now;
		if ($this->has_columns())
		{
			$set .= ', ad_paused_at = ' . $now
				. ', ad_paused_remaining = CASE WHEN ad_expires > ' . $now . ' THEN ad_expires - ' . $now . ' ELSE 0 END';
		}

		$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $set . ' WHERE ad_status = 1 AND (' . $where . ')');
		return (int) $this->db->sql_affectedrows();
	}

	/**
	 * Resume paused ads matching a WHERE fragment.
	 * Ads without an expiry date (ad_expires = 0) stay without one.
	 *
	 * @return int Number of ads resumed
	 */
	public function resume($where, $now = null)
	{
		$now = $now === null ? time() : (int) $now;
		$set = 'ad_status = 1, ad_updated = ' . $now;
		if ($this->has_columns())
		{
			$set .= ', ad_expires = CASE WHEN ad_expires = 0 THEN 0'
				. ' WHEN ad_paused_remaining > ' . self::MIN_REMAINING . ' THEN ' . $now . ' + ad_paused_remaining'
				. ' ELSE ' . ($now + self::MIN_REMAINING) . ' END'
				. ', ad_paused_at = 0, ad_paused_remaining = 0';
		}
		else
		{
			$set .= ', ad_expires = CASE WHEN ad_expires = 0 THEN 0 WHEN ad_expires < ' . ($now + self::MIN_REMAINING) . ' THEN ' . ($now + self::MIN_REMAINING) . ' ELSE ad_expires END';
		}

		$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $set . ' WHERE ad_status = ' . self::STATUS_PAUSED . ' AND (' . $where . ')');
		return (int) $this->db->sql_affectedrows();
	}

	/**
	 * Count a member's active and paused ads.
	 *
	 * @return array{active: int, paused: int}
	 */
	public function count_for_user($user_id)
	{
		$counts = ['active' => 0, 'paused' => 0];
		$sql = 'SELECT ad_status, COUNT(ad_id) AS total
			FROM ' . $this->table_ads . '
			WHERE user_id = ' . (int) $user_id . '
				AND ad_status IN (1, ' . self::STATUS_PAUSED . ')
			GROUP BY ad_status';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$counts[(int) $row['ad_status'] === 1 ? 'active' : 'paused'] = (int) $row['total'];
		}
		$this->db->sql_freeresult($result);

		return $counts;
	}

	protected function has_columns()
	{
		if (!$this->schema)
		{
			return true;
		}
		return $this->schema->column_exists($this->table_ads, 'ad_paused_at') && $this->schema->column_exists($this->table_ads, 'ad_paused_remaining');
	}
}
