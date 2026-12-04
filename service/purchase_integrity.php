<?php
/**
 * Atomic purchase transitions for the Marketplace extension.
 * @license GPL-2.0-only
 */
namespace mundophpbb\marketplace\service;

class purchase_integrity
{
	/** Serialize stock operations on the existing advertisement row. */
	public static function lock_ad($db, $table, $ad_id)
	{
		$db->sql_query('UPDATE ' . $table . ' SET ad_updated = ad_updated WHERE ad_id = ' . (int) $ad_id);
		$result = $db->sql_query('SELECT * FROM ' . $table . ' WHERE ad_id = ' . (int) $ad_id);
		$row = $db->sql_fetchrow($result);
		$db->sql_freeresult($result);
		return $row;
	}

	/** Compare and swap the purchase state; only the winning request may notify. */
	public static function transition($db, $table, $purchase_id, $status, $actor, array $expected)
	{
		$data = ['purchase_status' => (int) $status, 'purchase_decided' => time(), 'purchase_decided_by' => (int) $actor];
		$db->sql_query('UPDATE ' . $table . ' SET ' . $db->sql_build_array('UPDATE', $data) . '
			WHERE purchase_id = ' . (int) $purchase_id . ' AND ' . $db->sql_in_set('purchase_status', $expected));
		return (int) $db->sql_affectedrows() === 1;
	}

	/** Purchase states that still wait for a seller decision. */
	const OPEN_STATES = [0, 3];

	/** Status given to open purchases closed because the item is no longer available. */
	const STATUS_CLOSED = 2;

	/**
	 * Close every open purchase of an ad (pending or awaiting payment).
	 *
	 * Each row goes through the same compare-and-swap as a manual rejection, so a purchase
	 * approved, cancelled or rejected concurrently is left alone. Call inside the caller's
	 * transaction when one is open.
	 *
	 * @param \phpbb\db\driver\driver_interface $db
	 * @param string $purchases Purchases table
	 * @param int    $ad_id
	 * @param int    $actor     User closing the purchases (0 = system)
	 * @param int    $exclude   Purchase id to keep (the one just approved)
	 * @return array[] Closed purchase rows (purchase_id, buyer_user_id, seller_user_id, purchase_status)
	 */
	public static function close_open_for_ad($db, $purchases, $ad_id, $actor = 0, $exclude = 0)
	{
		$sql = 'SELECT purchase_id, buyer_user_id, seller_user_id, purchase_status
			FROM ' . $purchases . '
			WHERE ad_id = ' . (int) $ad_id . '
				AND ' . $db->sql_in_set('purchase_status', self::OPEN_STATES) . '
				AND purchase_id <> ' . (int) $exclude;
		$result = $db->sql_query($sql);
		$rows = $db->sql_fetchrowset($result);
		$db->sql_freeresult($result);

		$closed = [];
		foreach ($rows as $row)
		{
			if (self::transition($db, $purchases, (int) $row['purchase_id'], self::STATUS_CLOSED, (int) $actor, self::OPEN_STATES))
			{
				$closed[] = $row;
			}
		}
		return $closed;
	}

	/**
	 * Count purchases of an ad in the given states.
	 *
	 * @return int
	 */
	public static function count_for_ad($db, $purchases, $ad_id, array $states)
	{
		$sql = 'SELECT COUNT(purchase_id) AS total
			FROM ' . $purchases . '
			WHERE ad_id = ' . (int) $ad_id . '
				AND ' . $db->sql_in_set('purchase_status', $states);
		$result = $db->sql_query($sql);
		$total = (int) $db->sql_fetchfield('total');
		$db->sql_freeresult($result);
		return $total;
	}

	/**
	 * Approve and consume one unit in a single database transaction.
	 *
	 * When the last unit is sold, the other open purchases of the ad are closed in the same
	 * transaction and returned through $closed, so the caller can notify those buyers.
	 */
	public static function approve($db, $ads, $purchases, array $purchase, $actor, &$closed = null)
	{
		$closed = [];
		$db->sql_transaction('begin');
		try
		{
			$ad = self::lock_ad($db, $ads, $purchase['ad_id']);
			if (!$ad || (int) $ad['ad_status'] !== 1 || (int) $ad['ad_quantity'] <= 0 || (int) $ad['user_id'] !== (int) $purchase['seller_user_id'])
			{
				$db->sql_transaction('rollback');
				return false;
			}
			if (!self::transition($db, $purchases, $purchase['purchase_id'], 1, $actor, [0, 3]))
			{
				$db->sql_transaction('rollback');
				return false;
			}
			$now = time();
			$data = ['ad_quantity' => (int) $ad['ad_quantity'] - 1, 'ad_updated' => $now];
			if (!$data['ad_quantity'])
			{
				$data['ad_status'] = 2;
				$data['ad_sold_at'] = $now;
				if (isset($ad['ad_reserved']))
				{
					$data['ad_reserved'] = 0;
				}
				if (isset($ad['ad_reserved_at']))
				{
					$data['ad_reserved_at'] = 0;
				}
			}
			$db->sql_query('UPDATE ' . $ads . ' SET ' . $db->sql_build_array('UPDATE', $data) . ' WHERE ad_id = ' . (int) $ad['ad_id'] . ' AND ad_quantity > 0 AND ad_status = 1');
			if ((int) $db->sql_affectedrows() !== 1)
			{
				$db->sql_transaction('rollback');
				return false;
			}
			if (!$data['ad_quantity'])
			{
				$closed = self::close_open_for_ad($db, $purchases, (int) $ad['ad_id'], $actor, (int) $purchase['purchase_id']);
			}
			$db->sql_transaction('commit');
			return true;
		}
		catch (\Throwable $e)
		{
			$closed = [];
			$db->sql_transaction('rollback');
			throw $e;
		}
	}
}
