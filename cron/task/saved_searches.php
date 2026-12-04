<?php
/**
 *
 * Marketplace / Classificados Extension for phpBB.
 *
 * @copyright (c) 2026, Mundo phpBB
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace mundophpbb\marketplace\cron\task;

/**
 * Saved-search alerts.
 *
 * Every 15 minutes: for each active saved search that is due ("instant" ones on
 * every run, "daily" ones once per 24 hours) find active ads published or
 * approved since the previous run that match the saved filters, record them in
 * the hits table (so an ad is never announced twice for the same search), add
 * a marketplace notification and, when enabled, send one e-mail.
 */
class saved_searches extends \phpbb\cron\task\base
{
	/** Searches handled per run; the rest wait for the next run (oldest first). */
	const BATCH = 100;

	/** Matches reported per search and run. */
	const MAX_MATCHES = 20;

	/** Ads listed in the notification text / e-mail. */
	const LIST_IN_MESSAGE = 3;
	const LIST_IN_EMAIL = 10;

	/** Hits older than this are pruned. */
	const HIT_RETENTION = 7776000; // 90 days

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \mundophpbb\marketplace\service\search_filter */
	protected $search_filter;

	/** @var \mundophpbb\marketplace\service\schema */
	protected $schema;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var string */
	protected $table_ads;

	/** @var string */
	protected $table_notifications;

	/** @var string */
	protected $table_searches;

	/** @var string */
	protected $table_hits;

	/** @var int */
	protected $interval = 900;

	/** @var \mundophpbb\marketplace\service\notifier|null */
	protected $notifier;

	public function __construct(\phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\language\language $language, \phpbb\auth\auth $auth, \mundophpbb\marketplace\service\search_filter $search_filter, \mundophpbb\marketplace\service\schema $schema, $root_path, $php_ext, $table_ads, $table_notifications, \mundophpbb\marketplace\service\notifier $notifier = null)
	{
		$this->notifier = $notifier;
		$this->config = $config;
		$this->db = $db;
		$this->language = $language;
		$this->auth = $auth;
		$this->search_filter = $search_filter;
		$this->schema = $schema;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
		$this->table_ads = $table_ads;
		$this->table_notifications = $table_notifications;
		$this->table_searches = preg_replace('/marketplace_ads$/', 'marketplace_saved_searches', $table_ads);
		$this->table_hits = preg_replace('/marketplace_ads$/', 'marketplace_saved_search_hits', $table_ads);
	}

	public function is_runnable()
	{
		return !empty($this->config['marketplace_enabled'])
			&& !empty($this->config['marketplace_saved_search_enabled'])
			&& $this->schema->table_exists($this->table_searches)
			&& $this->schema->table_exists($this->table_hits);
	}

	public function should_run()
	{
		$last_run = isset($this->config['marketplace_cron_last_saved_search']) ? (int) $this->config['marketplace_cron_last_saved_search'] : 0;

		return $last_run < time() - $this->interval;
	}

	public function run()
	{
		$now = time();
		// Mark the run first so two simultaneous page loads do not both process the batch.
		$this->config->set('marketplace_cron_last_saved_search', $now, false);
		$this->language->add_lang('common', 'mundophpbb/marketplace');

		$searches = $this->get_due_searches($now);
		if ($searches)
		{
			$allowed = $this->get_users_allowed_to_view(array_unique(array_column($searches, 'user_id')));
			foreach ($searches as $search)
			{
				if (!isset($allowed[(int) $search['user_id']]))
				{
					// No access any more: just move the watermark so nothing piles up.
					$this->mark_run((int) $search['search_id'], $now, 0);
					continue;
				}

				$this->process_search($search, $now);
			}
		}

		$this->db->sql_query('DELETE FROM ' . $this->table_hits . ' WHERE hit_time < ' . ($now - self::HIT_RETENTION));
	}

	/**
	 * @return array Due searches joined with their owner (oldest run first)
	 */
	protected function get_due_searches($now)
	{
		$sql = 'SELECT s.*, u.username, u.user_email, u.user_lang, u.user_type
			FROM ' . $this->table_searches . ' s
			INNER JOIN ' . USERS_TABLE . ' u ON u.user_id = s.user_id
			WHERE s.search_active = 1
				AND (s.search_frequency = 1 OR s.search_last_run <= ' . ((int) $now - 86400) . ')
				AND ' . $this->db->sql_in_set('u.user_type', [USER_INACTIVE, USER_IGNORE], true) . '
			ORDER BY s.search_last_run ASC';
		$result = $this->db->sql_query_limit($sql, self::BATCH);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return $rows ?: [];
	}

	/**
	 * @param int[] $user_ids
	 * @return array user_id => true for members that still have u_marketplace_view
	 */
	protected function get_users_allowed_to_view(array $user_ids)
	{
		$allowed = [];
		$list = $this->auth->acl_get_list(array_map('intval', $user_ids), 'u_marketplace_view');
		if (!empty($list[0]['u_marketplace_view']))
		{
			foreach ($list[0]['u_marketplace_view'] as $user_id)
			{
				$allowed[(int) $user_id] = true;
			}
		}

		return $allowed;
	}

	/**
	 * Find, record and announce new matches for one saved search.
	 */
	protected function process_search(array $search, $now)
	{
		$search_id = (int) $search['search_id'];
		$user_id = (int) $search['user_id'];
		$since = (int) $search['search_last_run'];

		$params = json_decode((string) $search['search_params'], true);
		$filters = $this->search_filter->from_params(is_array($params) ? $params : []);
		if (!$this->search_filter->has_criteria($filters))
		{
			$this->mark_run($search_id, $now, 0);
			return;
		}

		// "New" means published after the last run, or approved after it (moderated boards).
		$fresh = 'a.ad_created > ' . $since;
		if ($this->schema->column_exists($this->table_ads, 'ad_approved_at'))
		{
			$fresh = '(' . $fresh . ' OR a.ad_approved_at > ' . $since . ')';
		}

		$where = array_merge([
			'a.ad_status = 1',
			'(a.ad_expires = 0 OR a.ad_expires >= ' . (int) $now . ')',
			'a.user_id <> ' . $user_id,
			$fresh,
			'NOT EXISTS (SELECT 1 FROM ' . $this->table_hits . ' h WHERE h.search_id = ' . $search_id . ' AND h.ad_id = a.ad_id)',
		], $this->search_filter->build_conditions($filters, 'a'));

		$sql = 'SELECT a.*
			FROM ' . $this->table_ads . ' a
			WHERE ' . implode(' AND ', $where) . '
			ORDER BY a.ad_created DESC';
		$result = $this->db->sql_query_limit($sql, self::MAX_MATCHES);
		$ads = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		if (!$ads)
		{
			$this->mark_run($search_id, $now, 0);
			return;
		}

		// Record hits first: a duplicate key means another run already announced that ad.
		$new_ads = [];
		foreach ($ads as $ad)
		{
			$this->db->sql_return_on_error(true);
			$inserted = $this->db->sql_query('INSERT INTO ' . $this->table_hits . ' ' . $this->db->sql_build_array('INSERT', [
				'search_id' => $search_id,
				'ad_id'     => (int) $ad['ad_id'],
				'hit_time'  => $now,
			]));
			$this->db->sql_return_on_error(false);
			if ($inserted)
			{
				$new_ads[] = $ad;
			}
		}

		if (!$new_ads)
		{
			$this->mark_run($search_id, $now, 0);
			return;
		}

		$this->notify($search, $new_ads);
		if ($this->should_email($search))
		{
			$this->send_email($search, $new_ads, $params);
		}

		$this->mark_run($search_id, $now, count($new_ads));
	}

	protected function mark_run($search_id, $now, $sent)
	{
		$sql = 'UPDATE ' . $this->table_searches . '
			SET search_last_run = ' . (int) $now . ($sent > 0 ? ', search_last_sent = ' . (int) $now . ', search_total_sent = search_total_sent + ' . (int) $sent : '') . '
			WHERE search_id = ' . (int) $search_id;
		$this->db->sql_query($sql);
	}

	/**
	 * One marketplace notification per search and run, linked to the newest match.
	 */
	protected function notify(array $search, array $ads)
	{
		$titles = [];
		foreach (array_slice($ads, 0, self::LIST_IN_MESSAGE) as $ad)
		{
			$titles[] = $ad['ad_title'];
		}
		$more = count($ads) - count($titles);
		$message = $this->language->lang('MARKETPLACE_SAVED_SEARCH_NOTIFY_MESSAGE', count($ads), $search['search_name'], implode(', ', $titles));
		if ($more > 0)
		{
			$message .= ' ' . $this->language->lang('MARKETPLACE_SAVED_SEARCH_AND_MORE', $more);
		}

		$title = substr($this->language->lang('MARKETPLACE_SAVED_SEARCH_NOTIFY_TITLE', $search['search_name']), 0, 255);
		$this->db->sql_query('INSERT INTO ' . $this->table_notifications . ' ' . $this->db->sql_build_array('INSERT', [
			'user_id'              => (int) $search['user_id'],
			'ad_id'                => (int) $ads[0]['ad_id'],
			'notification_type'    => 'saved_search',
			'notification_title'   => $title,
			'notification_message' => $message,
			'notification_read'    => 0,
			'notification_time'    => time(),
		]));
		if ($this->notifier)
		{
			$this->notifier->send((int) $search['user_id'], (int) $ads[0]['ad_id'], 'saved_search', $title, $message, (int) $this->db->sql_nextid());
		}
	}

	protected function should_email(array $search)
	{
		return !empty($search['search_email'])
			&& !empty($this->config['marketplace_saved_search_email'])
			&& !empty($this->config['email_enable'])
			&& filter_var(trim((string) $search['user_email']), FILTER_VALIDATE_EMAIL);
	}

	protected function send_email(array $search, array $ads, $params)
	{
		if (!class_exists('messenger'))
		{
			include_once($this->root_path . 'includes/functions_messenger.' . $this->php_ext);
		}

		$board_url = \generate_board_url();
		$plain = function ($text) {
			return html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8');
		};

		$lines = [];
		foreach (array_slice($ads, 0, self::LIST_IN_EMAIL) as $ad)
		{
			$price = $this->format_price($ad);
			$lines[] = '- ' . $plain($ad['ad_title']) . ($price !== '' ? ' — ' . $price : '') . "\n  " . $board_url . '/app.php/marketplace/ad/' . (int) $ad['ad_id'];
		}
		if (count($ads) > self::LIST_IN_EMAIL)
		{
			$lines[] = $plain($this->language->lang('MARKETPLACE_SAVED_SEARCH_AND_MORE', count($ads) - self::LIST_IN_EMAIL));
		}

		$results_url = $board_url . '/app.php/marketplace';
		if (is_array($params) && $params)
		{
			$results_url .= '?' . http_build_query(array_map($plain, $params), '', '&');
		}

		$messenger = new \messenger(false);
		$messenger->template('@mundophpbb_marketplace/marketplace_saved_search', (string) $search['user_lang']);
		$messenger->to(trim((string) $search['user_email']), $plain($search['username']));
		$messenger->from(isset($this->config['board_email']) ? (string) $this->config['board_email'] : '');
		$messenger->assign_vars([
			'USERNAME'     => $plain($search['username']),
			'SITENAME'     => $plain(isset($this->config['sitename']) ? $this->config['sitename'] : ''),
			'SEARCH_NAME'  => $plain($search['search_name']),
			'MATCH_COUNT'  => count($ads),
			'AD_LIST'      => implode("\n", $lines),
			'U_RESULTS'    => $results_url,
			'U_MANAGE'     => $board_url . '/ucp.' . $this->php_ext . '?i=-mundophpbb-marketplace-ucp-main_module&mode=searches',
		]);
		$messenger->send(NOTIFY_EMAIL);
	}

	protected function format_price(array $ad)
	{
		if (empty($this->config['marketplace_enable_price']))
		{
			return '';
		}

		$type = isset($ad['ad_price_type']) ? (int) $ad['ad_price_type'] : 2;
		if ($type === 3)
		{
			return html_entity_decode($this->language->lang('MARKETPLACE_PRICE_TYPE_FREE'), ENT_QUOTES, 'UTF-8');
		}

		$cents = isset($ad['ad_price_cents']) ? (int) $ad['ad_price_cents'] : 0;
		if ($cents <= 0 || !in_array($type, [1, 2], true))
		{
			return '';
		}

		$currency = !empty($ad['ad_currency']) ? $ad['ad_currency'] : (isset($this->config['marketplace_currency_default']) ? $this->config['marketplace_currency_default'] : '');

		return trim(html_entity_decode((string) $currency, ENT_QUOTES, 'UTF-8') . ' ' . number_format($cents / 100, 2, ',', '.'));
	}
}
