<?php
/**
 * Marketplace — price offers ("Make an offer").
 *
 * A member offers a price below the asking price of an active ad. The seller accepts,
 * declines or answers with a counter-offer; the buyer can accept or decline a counter-offer
 * and withdraw an open offer. Open offers expire after a few days.
 *
 * This class only validates and records state changes; the controllers show messages and
 * send the notifications described by the returned event.
 */

namespace mundophpbb\marketplace\service;

class offers
{
	const PENDING = 0;
	const ACCEPTED = 1;
	const DECLINED = 2;
	const COUNTERED = 3;
	const WITHDRAWN = 4;
	const EXPIRED = 5;

	/** Offers a buyer may send per 24 hours, all ads together. */
	const DAILY_LIMIT = 10;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\config\config|\ArrayAccess */
	protected $config;

	/** @var string */
	protected $table_offers;

	/** @var string */
	protected $table_ads;

	/** @var \mundophpbb\marketplace\service\schema|null */
	protected $schema;

	public function __construct($db, $config, $table_ads, $schema = null)
	{
		$this->db = $db;
		$this->config = $config;
		$this->table_ads = (string) $table_ads;
		$this->table_offers = preg_replace('/marketplace_ads$/', 'marketplace_offers', $this->table_ads);
		$this->schema = $schema;
	}

	public function table()
	{
		return $this->table_offers;
	}

	public function available()
	{
		if (isset($this->config['marketplace_offers_enabled']) && empty($this->config['marketplace_offers_enabled']))
		{
			return false;
		}
		return !$this->schema || $this->schema->table_exists($this->table_offers);
	}

	public function expire_days()
	{
		$days = isset($this->config['marketplace_offer_expire_days']) ? (int) $this->config['marketplace_offer_expire_days'] : 3;
		return max(1, min(30, $days));
	}

	public function min_percent()
	{
		$percent = isset($this->config['marketplace_offer_min_percent']) ? (int) $this->config['marketplace_offer_min_percent'] : 50;
		return max(0, min(99, $percent));
	}

	/**
	 * Whether an ad accepts offers at all (independent of who is looking).
	 */
	public function ad_accepts_offers(array $ad)
	{
		if (!$this->available() || (int) $ad['ad_status'] !== 1)
		{
			return false;
		}
		if (!empty($ad['ad_expires']) && (int) $ad['ad_expires'] < time())
		{
			return false;
		}
		$price_type = isset($ad['ad_price_type']) ? (int) $ad['ad_price_type'] : 2;
		$price = isset($ad['ad_price_cents']) ? (int) $ad['ad_price_cents'] : 0;

		// Fixed price with a value, or "negotiable" (with or without a reference value).
		return ($price_type === 1 && $price > 0) || $price_type === 2;
	}

	/**
	 * Lowest and highest acceptable offer for an ad, in cents (0 = no bound).
	 *
	 * @return array{min: int, max: int}
	 */
	public function bounds(array $ad)
	{
		$price = isset($ad['ad_price_cents']) ? (int) $ad['ad_price_cents'] : 0;
		if ($price <= 0)
		{
			return ['min' => 1, 'max' => 0];
		}

		return [
			'min' => max(1, (int) ceil($price * $this->min_percent() / 100)),
			'max' => $price - 1,
		];
	}

	/**
	 * Mark open offers whose deadline passed as expired.
	 *
	 * @return int Offers expired
	 */
	public function expire_due($now = null)
	{
		if ($this->schema && !$this->schema->table_exists($this->table_offers))
		{
			return 0;
		}
		$now = $now === null ? time() : (int) $now;
		$this->db->sql_query('UPDATE ' . $this->table_offers . '
			SET offer_status = ' . self::EXPIRED . ', offer_updated = ' . $now . '
			WHERE offer_status IN (' . self::PENDING . ', ' . self::COUNTERED . ')
				AND offer_expires > 0
				AND offer_expires < ' . $now);
		$expired = (int) $this->db->sql_affectedrows();

		return $expired + $this->expire_unpaid($now);
	}

	/**
	 * Accepted deals whose payment window passed without a purchase lapse. The reservation the
	 * acceptance put on the ad is lifted, but only when it is still that one (a reservation made
	 * by the seller by hand, before or after, is left alone).
	 *
	 * @return int Deals lapsed
	 */
	public function expire_unpaid($now = null)
	{
		if (!$this->has_purchase_link())
		{
			return 0;
		}
		$now = $now === null ? time() : (int) $now;
		$due = 'offer_status = ' . self::ACCEPTED . ' AND offer_purchase_id = 0 AND offer_expires > 0 AND offer_expires < ' . $now;

		$sql = 'SELECT offer_id, ad_id, offer_updated FROM ' . $this->table_offers . ' WHERE ' . $due;
		$result = $this->db->sql_query($sql);
		$rows = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[] = $row;
		}
		$this->db->sql_freeresult($result);

		if (empty($rows))
		{
			return 0;
		}

		$lapsed = 0;
		foreach ($rows as $row)
		{
			$this->db->sql_query('UPDATE ' . $this->table_offers . '
				SET offer_status = ' . self::EXPIRED . ', offer_updated = ' . $now . '
				WHERE offer_id = ' . (int) $row['offer_id'] . ' AND ' . $due);
			if (!$this->db->sql_affectedrows())
			{
				continue;
			}
			$lapsed++;

			if (!$this->schema || $this->schema->column_exists($this->table_ads, 'ad_reserved_at'))
			{
				$this->db->sql_query('UPDATE ' . $this->table_ads . '
					SET ad_reserved = 0, ad_reserved_at = 0
					WHERE ad_id = ' . (int) $row['ad_id'] . '
						AND ad_reserved = 1
						AND ad_reserved_at = ' . (int) $row['offer_updated']);
			}
		}

		return $lapsed;
	}

	/**
	 * The buyer's accepted offer on an ad that can still be paid (within the payment window,
	 * not used by a purchase yet).
	 *
	 * @return array|false
	 */
	public function get_payable_offer($ad_id, $buyer_id, $now = null)
	{
		if (!$this->available() || !$this->has_purchase_link())
		{
			return false;
		}
		$now = $now === null ? time() : (int) $now;
		$sql = 'SELECT * FROM ' . $this->table_offers . '
			WHERE ad_id = ' . (int) $ad_id . '
				AND buyer_id = ' . (int) $buyer_id . '
				AND offer_status = ' . self::ACCEPTED . '
				AND offer_purchase_id = 0
				AND final_amount_cents > 0
				AND (offer_expires = 0 OR offer_expires >= ' . $now . ')
			ORDER BY offer_id DESC';
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ?: false;
	}

	/**
	 * Tie an accepted offer to the purchase that pays it. Atomic: an offer pays one purchase only.
	 */
	public function attach_purchase($offer_id, $purchase_id)
	{
		$this->db->sql_query('UPDATE ' . $this->table_offers . '
			SET offer_purchase_id = ' . (int) $purchase_id . '
			WHERE offer_id = ' . (int) $offer_id . '
				AND offer_status = ' . self::ACCEPTED . '
				AND offer_purchase_id = 0
				AND (offer_expires = 0 OR offer_expires >= ' . time() . ')');
		return (int) $this->db->sql_affectedrows() === 1;
	}

	public function has_purchase_link()
	{
		return !$this->schema || $this->schema->column_exists($this->table_offers, 'offer_purchase_id');
	}

	/**
	 * The buyer's open (pending or countered) offer on an ad, if any.
	 *
	 * @return array|false
	 */
	public function get_open_offer($ad_id, $buyer_id)
	{
		$sql = 'SELECT * FROM ' . $this->table_offers . '
			WHERE ad_id = ' . (int) $ad_id . '
				AND buyer_id = ' . (int) $buyer_id . '
				AND offer_status IN (' . self::PENDING . ', ' . self::COUNTERED . ')
				AND (offer_expires = 0 OR offer_expires >= ' . time() . ')
			ORDER BY offer_id DESC';
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ?: false;
	}

	/**
	 * Latest offer of a buyer on an ad, open or not (for showing its outcome on the ad page).
	 *
	 * @return array|false
	 */
	public function get_latest_offer($ad_id, $buyer_id)
	{
		$sql = 'SELECT * FROM ' . $this->table_offers . '
			WHERE ad_id = ' . (int) $ad_id . '
				AND buyer_id = ' . (int) $buyer_id . '
			ORDER BY offer_id DESC';
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ?: false;
	}

	public function count_open_for_seller($seller_id, $ad_id = 0)
	{
		if (!$this->available())
		{
			return 0;
		}
		$sql = 'SELECT COUNT(offer_id) AS total FROM ' . $this->table_offers . '
			WHERE seller_id = ' . (int) $seller_id . '
				AND offer_status = ' . self::PENDING . '
				AND (offer_expires = 0 OR offer_expires >= ' . time() . ')'
				. ($ad_id ? ' AND ad_id = ' . (int) $ad_id : '');
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		return $total;
	}

	/**
	 * Record a new offer.
	 *
	 * @return array ['error' => lang key, 'args' => [...]] or ['offer' => row, 'event' => 'offer_new']
	 */
	public function make(array $ad, $buyer_id, $amount_cents, $message = '', $now = null)
	{
		$now = $now === null ? time() : (int) $now;
		$buyer_id = (int) $buyer_id;
		$amount_cents = (int) $amount_cents;

		if (!$this->ad_accepts_offers($ad) || $buyer_id <= 0 || $buyer_id === (int) $ad['user_id'])
		{
			return ['error' => 'MARKETPLACE_OFFER_NOT_ALLOWED', 'args' => []];
		}

		$this->expire_due($now);
		if ($this->get_open_offer((int) $ad['ad_id'], $buyer_id))
		{
			return ['error' => 'MARKETPLACE_OFFER_ALREADY_OPEN', 'args' => []];
		}

		$bounds = $this->bounds($ad);
		if ($amount_cents < $bounds['min'])
		{
			return ['error' => 'MARKETPLACE_OFFER_TOO_LOW', 'args' => [$bounds['min']]];
		}
		if ($bounds['max'] > 0 && $amount_cents > $bounds['max'])
		{
			return ['error' => 'MARKETPLACE_OFFER_TOO_HIGH', 'args' => []];
		}

		$sql = 'SELECT COUNT(offer_id) AS total FROM ' . $this->table_offers . '
			WHERE buyer_id = ' . $buyer_id . '
				AND offer_created > ' . ($now - 86400);
		$result = $this->db->sql_query($sql);
		$today = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);
		if ($today >= self::DAILY_LIMIT)
		{
			return ['error' => 'MARKETPLACE_OFFER_DAILY_LIMIT', 'args' => [self::DAILY_LIMIT]];
		}

		$row = [
			'ad_id'                => (int) $ad['ad_id'],
			'buyer_id'             => $buyer_id,
			'seller_id'            => (int) $ad['user_id'],
			'offer_amount_cents'   => $amount_cents,
			'counter_amount_cents' => 0,
			'final_amount_cents'   => 0,
			'offer_currency'       => (string) (isset($ad['ad_currency']) ? $ad['ad_currency'] : ''),
			'offer_message'        => self::trim_text($message, 500),
			'offer_status'         => self::PENDING,
			'offer_created'        => $now,
			'offer_updated'        => $now,
			'offer_expires'        => $now + $this->expire_days() * 86400,
		];
		if ($this->has_purchase_link())
		{
			$row['offer_purchase_id'] = 0;
		}
		$this->db->sql_query('INSERT INTO ' . $this->table_offers . ' ' . $this->db->sql_build_array('INSERT', $row));
		$row['offer_id'] = (int) $this->db->sql_nextid();

		return ['offer' => $row, 'event' => 'offer_new'];
	}

	/**
	 * Apply an answer to an offer.
	 *
	 * Seller: accept | decline | counter (with $counter_cents). Buyer: withdraw | accept_counter | decline_counter.
	 *
	 * @param array $ad The ad row (current state)
	 * @return array ['error' => key, 'args' => []] or ['offer' => updated row, 'event' => 'offer_*', 'notify' => user id]
	 */
	public function respond($offer_id, $actor_id, $action, array $ad, $counter_cents = 0, $now = null)
	{
		$now = $now === null ? time() : (int) $now;
		$actor_id = (int) $actor_id;

		$this->expire_due($now);
		$result = $this->db->sql_query_limit('SELECT * FROM ' . $this->table_offers . ' WHERE offer_id = ' . (int) $offer_id, 1);
		$offer = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$offer || (int) $offer['ad_id'] !== (int) $ad['ad_id'])
		{
			return ['error' => 'MARKETPLACE_OFFER_NOT_FOUND', 'args' => []];
		}

		$status = (int) $offer['offer_status'];
		$is_seller = $actor_id === (int) $offer['seller_id'];
		$is_buyer = $actor_id === (int) $offer['buyer_id'];
		if ($status === self::EXPIRED)
		{
			return ['error' => 'MARKETPLACE_OFFER_EXPIRED', 'args' => []];
		}

		$set = ['offer_updated' => $now];
		$notify = 0;
		$event = '';

		switch ($action)
		{
			case 'accept':
			case 'decline':
			case 'counter':
				if (!$is_seller || $status !== self::PENDING)
				{
					return ['error' => 'MARKETPLACE_OFFER_NOT_ALLOWED', 'args' => []];
				}
				$notify = (int) $offer['buyer_id'];
				if ($action === 'accept')
				{
					if ((int) $ad['ad_status'] !== 1)
					{
						return ['error' => 'MARKETPLACE_OFFER_AD_UNAVAILABLE', 'args' => []];
					}
					$set['offer_status'] = self::ACCEPTED;
					$set['final_amount_cents'] = (int) $offer['offer_amount_cents'];
					$set['offer_expires'] = $now + $this->expire_days() * 86400;
					$event = 'offer_accepted';
				}
				else if ($action === 'decline')
				{
					$set['offer_status'] = self::DECLINED;
					$event = 'offer_declined';
				}
				else
				{
					if ((int) $ad['ad_status'] !== 1)
					{
						return ['error' => 'MARKETPLACE_OFFER_AD_UNAVAILABLE', 'args' => []];
					}
					$counter_cents = (int) $counter_cents;
					$price = isset($ad['ad_price_cents']) ? (int) $ad['ad_price_cents'] : 0;
					if ($counter_cents <= (int) $offer['offer_amount_cents'] || ($price > 0 && $counter_cents > $price))
					{
						return ['error' => 'MARKETPLACE_OFFER_COUNTER_INVALID', 'args' => []];
					}
					$set['offer_status'] = self::COUNTERED;
					$set['counter_amount_cents'] = $counter_cents;
					$set['offer_expires'] = $now + $this->expire_days() * 86400;
					$event = 'offer_countered';
				}
			break;

			case 'withdraw':
				if (!$is_buyer || !in_array($status, [self::PENDING, self::COUNTERED], true))
				{
					return ['error' => 'MARKETPLACE_OFFER_NOT_ALLOWED', 'args' => []];
				}
				$set['offer_status'] = self::WITHDRAWN;
				$notify = (int) $offer['seller_id'];
				$event = 'offer_withdrawn';
			break;

			case 'accept_counter':
			case 'decline_counter':
				if (!$is_buyer || $status !== self::COUNTERED)
				{
					return ['error' => 'MARKETPLACE_OFFER_NOT_ALLOWED', 'args' => []];
				}
				$notify = (int) $offer['seller_id'];
				if ($action === 'accept_counter')
				{
					if ((int) $ad['ad_status'] !== 1)
					{
						return ['error' => 'MARKETPLACE_OFFER_AD_UNAVAILABLE', 'args' => []];
					}
					$set['offer_status'] = self::ACCEPTED;
					$set['final_amount_cents'] = (int) $offer['counter_amount_cents'];
					$set['offer_expires'] = $now + $this->expire_days() * 86400;
					$event = 'offer_counter_accepted';
				}
				else
				{
					$set['offer_status'] = self::DECLINED;
					$event = 'offer_counter_declined';
				}
			break;

			default:
				return ['error' => 'MARKETPLACE_OFFER_NOT_ALLOWED', 'args' => []];
		}

		// Only change the row if nobody answered it in the meantime.
		$this->db->sql_query('UPDATE ' . $this->table_offers . ' SET ' . $this->db->sql_build_array('UPDATE', $set) . '
			WHERE offer_id = ' . (int) $offer['offer_id'] . ' AND offer_status = ' . $status);
		if (!$this->db->sql_affectedrows())
		{
			return ['error' => 'MARKETPLACE_OFFER_NOT_ALLOWED', 'args' => []];
		}

		if ((int) $set['offer_status'] === self::ACCEPTED && (!$this->schema || $this->schema->column_exists($this->table_ads, 'ad_reserved')))
		{
			// A deal was agreed: reserve the ad so other members know it is being negotiated.
			$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ad_reserved = 1, ad_reserved_at = ' . $now . '
				WHERE ad_id = ' . (int) $offer['ad_id'] . ' AND ad_status = 1 AND ad_reserved = 0');
		}

		return ['offer' => array_merge($offer, $set), 'event' => $event, 'notify' => $notify];
	}

	/**
	 * Offers received (as seller) or sent (as buyer), newest first, with the ad and the other member.
	 */
	public function list_for_user($user_id, $box = 'received', $limit = 50)
	{
		$own = $box === 'sent' ? 'buyer_id' : 'seller_id';
		$other = $box === 'sent' ? 'seller_id' : 'buyer_id';
		$sql = 'SELECT o.*, a.ad_title, a.ad_status, a.ad_price_cents, a.ad_price_type, a.ad_currency, u.username AS other_username, u.user_colour AS other_colour
			FROM ' . $this->table_offers . ' o
			LEFT JOIN ' . $this->table_ads . ' a ON a.ad_id = o.ad_id
			LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = o.' . $other . '
			WHERE o.' . $own . ' = ' . (int) $user_id . '
			ORDER BY CASE WHEN o.offer_status IN (' . self::PENDING . ', ' . self::COUNTERED . ') THEN 0 ELSE 1 END, o.offer_updated DESC';
		$result = $this->db->sql_query_limit($sql, (int) $limit);
		$rows = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[] = $row;
		}
		$this->db->sql_freeresult($result);

		return $rows;
	}

	public static function status_lang($status)
	{
		$map = [
			self::PENDING   => 'MARKETPLACE_OFFER_STATUS_PENDING',
			self::ACCEPTED  => 'MARKETPLACE_OFFER_STATUS_ACCEPTED',
			self::DECLINED  => 'MARKETPLACE_OFFER_STATUS_DECLINED',
			self::COUNTERED => 'MARKETPLACE_OFFER_STATUS_COUNTERED',
			self::WITHDRAWN => 'MARKETPLACE_OFFER_STATUS_WITHDRAWN',
			self::EXPIRED   => 'MARKETPLACE_OFFER_STATUS_EXPIRED',
		];
		return isset($map[(int) $status]) ? $map[(int) $status] : 'MARKETPLACE_OFFER_STATUS_PENDING';
	}

	/**
	 * Cut request text (stored HTML-escaped, as phpBB delivers it) without breaking an entity.
	 */
	public static function trim_text($text, $max)
	{
		$plain = trim(html_entity_decode((string) $text, ENT_COMPAT, 'UTF-8'));
		$plain = function_exists('mb_substr') ? mb_substr($plain, 0, $max, 'UTF-8') : substr($plain, 0, $max);
		return htmlspecialchars($plain, ENT_COMPAT, 'UTF-8');
	}
}
