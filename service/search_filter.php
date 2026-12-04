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
 * Listing filters: one place that turns search parameters into SQL.
 *
 * Used by the public listing (main_controller::build_listing_where) and by the
 * saved-search alerts (cron), so an alert always matches exactly what the
 * member saw when they saved the search.
 *
 * "Params" are the URL parameters of the listing (q, cat_id, location, city,
 * region, country, lat, lng, distance, price_min, price_max, ad_type,
 * ad_condition, with_image). Saved searches store them as JSON.
 */
class search_filter
{
	/** Parameters that can be saved (status and sort are view options, not criteria). */
	const SAVED_KEYS = ['q', 'cat_id', 'location', 'city', 'region', 'country', 'lat', 'lng', 'distance', 'price_min', 'price_max', 'ad_type', 'ad_condition', 'with_image'];

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var schema|null */
	protected $schema;

	/** @var \phpbb\language\language|null */
	protected $language;

	/** @var \phpbb\config\config|null */
	protected $config;

	/** @var string */
	protected $table_ads;

	/** @var string */
	protected $table_images;

	/** @var string */
	protected $table_cats;

	public function __construct(\phpbb\db\driver\driver_interface $db, $schema, $language, $config, $table_ads, $table_images, $table_cats)
	{
		$this->db = $db;
		$this->schema = $schema;
		$this->language = $language;
		$this->config = $config;
		$this->table_ads = (string) $table_ads;
		$this->table_images = (string) $table_images;
		$this->table_cats = (string) $table_cats;
	}

	/**
	 * Build the normalised filter array from listing/saved parameters.
	 *
	 * @param array $params
	 * @return array Same shape as main_controller::get_listing_filters()
	 */
	public function from_params(array $params)
	{
		$text = function ($key) use ($params) {
			return isset($params[$key]) && is_scalar($params[$key]) ? trim((string) $params[$key]) : '';
		};

		$lat_raw = $text('lat');
		$lng_raw = $text('lng');
		$price_min_raw = $text('price_min');
		$price_max_raw = $text('price_max');
		$price_min = $this->parse_price_amount($price_min_raw);
		$price_max = $this->parse_price_amount($price_max_raw);
		if ($price_min > 0 && $price_max > 0 && $price_min > $price_max)
		{
			list($price_min, $price_max) = [$price_max, $price_min];
			list($price_min_raw, $price_max_raw) = [$price_max_raw, $price_min_raw];
		}

		$ad_type = isset($params['ad_type']) ? (int) $params['ad_type'] : 0;
		$ad_condition = isset($params['ad_condition']) ? (int) $params['ad_condition'] : -1;

		return [
			'q'             => $text('q'),
			'cat_id'        => max(0, isset($params['cat_id']) ? (int) $params['cat_id'] : 0),
			'location'      => $text('location'),
			'city'          => $text('city'),
			'region'        => $text('region'),
			'country'       => $text('country'),
			'distance'      => max(0, min(1000, isset($params['distance']) ? (int) $params['distance'] : 0)),
			'lat_raw'       => $lat_raw,
			'lng_raw'       => $lng_raw,
			'lat'           => is_numeric($lat_raw) ? (float) $lat_raw : 0.0,
			'lng'           => is_numeric($lng_raw) ? (float) $lng_raw : 0.0,
			'price_min_raw' => $price_min_raw,
			'price_max_raw' => $price_max_raw,
			'price_min'     => $price_min,
			'price_max'     => $price_max,
			'ad_type'       => in_array($ad_type, [0, 1, 2, 3, 4, 5, 6], true) ? $ad_type : 0,
			'ad_condition'  => in_array($ad_condition, [-1, 0, 1, 2, 3], true) ? $ad_condition : -1,
			'with_image'    => !empty($params['with_image']) ? 1 : 0,
			'status'        => 'active',
			'sort'          => 'recent',
		];
	}

	/**
	 * Compact parameter array for storage / URLs (only criteria that are set).
	 *
	 * @param array $filters Normalised filters
	 * @return array
	 */
	public function to_params(array $filters)
	{
		$params = [];
		foreach (['q', 'location', 'city', 'region', 'country', 'lat_raw', 'lng_raw', 'price_min_raw', 'price_max_raw'] as $key)
		{
			if (isset($filters[$key]) && $filters[$key] !== '')
			{
				$params[str_replace('_raw', '', $key)] = (string) $filters[$key];
			}
		}
		if (!empty($filters['cat_id']))
		{
			$params['cat_id'] = (int) $filters['cat_id'];
		}
		if (!empty($filters['ad_type']))
		{
			$params['ad_type'] = (int) $filters['ad_type'];
		}
		if (isset($filters['ad_condition']) && (int) $filters['ad_condition'] >= 0)
		{
			$params['ad_condition'] = (int) $filters['ad_condition'];
		}
		if (!empty($filters['distance']) && isset($params['lat'], $params['lng']))
		{
			$params['distance'] = (int) $filters['distance'];
		}
		if (!empty($filters['with_image']))
		{
			$params['with_image'] = 1;
		}

		ksort($params);

		return $params;
	}

	/**
	 * Whether the filters narrow the results at all (an alert on "everything" is spam).
	 */
	public function has_criteria(array $filters)
	{
		$params = $this->to_params($filters);
		unset($params['with_image']);

		return !empty($params);
	}

	/**
	 * Stable fingerprint of a parameter set (to detect duplicate saved searches).
	 */
	public function fingerprint(array $params)
	{
		ksort($params);

		return md5((string) json_encode($params));
	}

	/**
	 * SQL conditions for the criteria (status is handled by the caller).
	 *
	 * @param array  $filters Normalised filters
	 * @param string $alias   Ads table alias
	 * @return string[]
	 */
	public function build_conditions(array $filters, $alias = 'a')
	{
		$p = $alias !== '' ? $alias . '.' : '';
		$where = [];

		if (!empty($filters['cat_id']))
		{
			$where[] = $p . 'cat_id = ' . (int) $filters['cat_id'];
		}
		if (isset($filters['q']) && $filters['q'] !== '')
		{
			$terms = $this->parse_query($filters['q']);
			foreach ($terms['include'] as $term)
			{
				$where[] = '(' . $this->like($p . 'ad_title', $term) . ' OR ' . $this->like($p . 'ad_desc', $term) . ')';
			}
			foreach ($terms['exclude'] as $term)
			{
				$where[] = 'NOT (' . $this->like($p . 'ad_title', $term) . ' OR ' . $this->like($p . 'ad_desc', $term) . ')';
			}
		}
		if (isset($filters['location']) && $filters['location'] !== '')
		{
			$where[] = $this->like($p . 'ad_location', $filters['location']);
		}
		foreach (['city' => 'ad_city', 'region' => 'ad_region', 'country' => 'ad_country'] as $key => $column)
		{
			if (!empty($filters[$key]) && $this->column_exists($column))
			{
				$where[] = $this->like($p . $column, $filters[$key]);
			}
		}
		if (!empty($filters['distance']) && !empty($filters['lat']) && !empty($filters['lng']) && $this->column_exists('ad_latitude') && $this->column_exists('ad_longitude'))
		{
			$delta = max(0.01, ((float) $filters['distance']) / 111);
			$where[] = 'CAST(' . $p . 'ad_latitude AS DECIMAL(10,6)) BETWEEN ' . ((float) $filters['lat'] - $delta) . ' AND ' . ((float) $filters['lat'] + $delta);
			$where[] = 'CAST(' . $p . 'ad_longitude AS DECIMAL(10,6)) BETWEEN ' . ((float) $filters['lng'] - $delta) . ' AND ' . ((float) $filters['lng'] + $delta);
		}
		if (!empty($filters['ad_type']) && $this->column_exists('ad_type'))
		{
			$where[] = $p . 'ad_type = ' . (int) $filters['ad_type'];
		}
		if (isset($filters['ad_condition']) && (int) $filters['ad_condition'] >= 0 && $this->column_exists('ad_condition'))
		{
			$where[] = $p . 'ad_condition = ' . (int) $filters['ad_condition'];
		}
		if (!empty($filters['price_min']) && $this->column_exists('ad_price_cents'))
		{
			$where[] = $p . 'ad_price_cents >= ' . (int) $filters['price_min'];
		}
		if (!empty($filters['price_max']) && $this->column_exists('ad_price_cents'))
		{
			$where[] = $p . 'ad_price_cents <= ' . (int) $filters['price_max'];
		}
		if (!empty($filters['with_image']))
		{
			$where[] = 'EXISTS (SELECT 1 FROM ' . $this->table_images . ' mi WHERE mi.ad_id = ' . $p . 'ad_id)';
		}

		return $where;
	}

	/**
	 * Human-readable description, e.g. “bicicleta” · Esportes · Curitiba · até R$ 1.500,00
	 * Returned text is HTML-safe.
	 *
	 * @param array $filters Normalised filters
	 * @return string
	 */
	public function describe(array $filters)
	{
		$parts = [];
		$lang = function ($key, $fallback = '') {
			if ($this->language && $this->language->is_set($key))
			{
				return $this->language->lang($key);
			}

			return $fallback !== '' ? $fallback : $key;
		};
		$safe = function ($text) {
			// Request values are stored HTML-escaped already; normalise to a single escape.
			return htmlspecialchars(html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');
		};

		if (!empty($filters['q']))
		{
			$parts[] = '“' . $safe($filters['q']) . '”';
		}
		if (!empty($filters['cat_id']))
		{
			$name = $this->get_category_name((int) $filters['cat_id']);
			if ($name !== '')
			{
				$parts[] = $safe($name);
			}
		}
		foreach (['location', 'city', 'region', 'country'] as $key)
		{
			if (!empty($filters[$key]))
			{
				$parts[] = $safe($filters[$key]);
			}
		}
		if (!empty($filters['distance']) && !empty($filters['lat']))
		{
			$parts[] = (int) $filters['distance'] . ' km';
		}

		$currency = $this->config && isset($this->config['marketplace_currency_default']) ? $safe($this->config['marketplace_currency_default']) : '';
		$money = function ($cents) use ($currency) {
			return trim($currency . ' ' . number_format(((int) $cents) / 100, 2, ',', '.'));
		};
		if (!empty($filters['price_min']) && !empty($filters['price_max']))
		{
			$parts[] = $money($filters['price_min']) . ' – ' . $money($filters['price_max']);
		}
		else if (!empty($filters['price_min']))
		{
			$parts[] = $lang('MARKETPLACE_SAVED_SEARCH_FROM', 'from') . ' ' . $money($filters['price_min']);
		}
		else if (!empty($filters['price_max']))
		{
			$parts[] = $lang('MARKETPLACE_SAVED_SEARCH_UP_TO', 'up to') . ' ' . $money($filters['price_max']);
		}

		$types = [1 => 'MARKETPLACE_TYPE_SELL', 2 => 'MARKETPLACE_TYPE_BUY', 3 => 'MARKETPLACE_TYPE_TRADE', 4 => 'MARKETPLACE_TYPE_SERVICE', 5 => 'MARKETPLACE_TYPE_RENT', 6 => 'MARKETPLACE_TYPE_WANTED'];
		if (!empty($filters['ad_type']) && isset($types[(int) $filters['ad_type']]) && $this->language && $this->language->is_set($types[(int) $filters['ad_type']]))
		{
			$parts[] = $this->language->lang($types[(int) $filters['ad_type']]);
		}
		$conditions = [0 => 'MARKETPLACE_CONDITION_NA', 1 => 'MARKETPLACE_CONDITION_NEW', 2 => 'MARKETPLACE_CONDITION_USED', 3 => 'MARKETPLACE_CONDITION_REFURBISHED'];
		if (isset($filters['ad_condition']) && (int) $filters['ad_condition'] > 0 && isset($conditions[(int) $filters['ad_condition']]))
		{
			$parts[] = $lang($conditions[(int) $filters['ad_condition']]);
		}
		if (!empty($filters['with_image']))
		{
			$parts[] = $lang('MARKETPLACE_WITH_IMAGES', 'with photos');
		}

		return $parts ? implode(' · ', $parts) : $lang('MARKETPLACE_SAVED_SEARCH_ALL', 'All ads');
	}

	/**
	 * Same parser as the listing: accepts "1.500", "1500,50", "1,500.50"...
	 *
	 * @return int Amount in cents
	 */
	public function parse_price_amount($price)
	{
		return self::parse_amount($price);
	}

	public static function parse_amount($price)
	{
		$price = trim((string) $price);
		if ($price === '' || $price === '0')
		{
			return 0;
		}

		$price = preg_replace('/[^0-9,.]/', '', $price);
		if ($price === '' || $price === ',' || $price === '.')
		{
			return 0;
		}

		$last_comma = strrpos($price, ',');
		$last_dot = strrpos($price, '.');
		if ($last_comma !== false && $last_dot !== false)
		{
			$decimal = ($last_comma > $last_dot) ? ',' : '.';
			$thousand = ($decimal === ',') ? '.' : ',';
			$price = str_replace($thousand, '', $price);
			$price = str_replace($decimal, '.', $price);
		}
		else if ($last_comma !== false)
		{
			$price = preg_match('/,\d{1,2}$/', $price) ? str_replace(',', '.', $price) : str_replace(',', '', $price);
		}
		else if ($last_dot !== false && !preg_match('/\.\d{1,2}$/', $price))
		{
			$price = str_replace('.', '', $price);
		}

		if (!is_numeric($price) || (float) $price < 0)
		{
			return 0;
		}

		return (int) round(((float) $price) * 100);
	}

	/**
	 * Split a search text into terms.
	 *
	 * Every word must appear in the title or the description (in any order);
	 * "quoted text" is matched as one phrase and -word excludes ads containing it.
	 * Words shorter than two characters are ignored unless they are numbers
	 * (so "aro 29" or "iphone 8" still work). At most 8 terms are used.
	 *
	 * @param string $text
	 * @return array{include: string[], exclude: string[]}
	 */
	public function parse_query($text)
	{
		// Request values arrive HTML-escaped (as they are stored): read &quot; as a quote for parsing.
		$text = trim(str_replace('&quot;', '"', (string) $text));
		$include = [];
		$exclude = [];

		if ($text === '')
		{
			return ['include' => [], 'exclude' => []];
		}

		preg_match_all('/(-?)"([^"]+)"|(-?)(\S+)/u', $text, $matches, PREG_SET_ORDER);
		foreach ($matches as $m)
		{
			if (isset($m[2]) && $m[2] !== '')
			{
				$negative = $m[1] === '-';
				$term = trim(preg_replace('/\s+/u', ' ', $m[2]));
			}
			else
			{
				$negative = $m[3] === '-';
				$term = trim($m[4], " \t\n\r\0\x0B\"'.,:!?()[]{}");
			}

			$length = function_exists('mb_strlen') ? mb_strlen($term, 'UTF-8') : strlen($term);
			if ($term === '' || ($length < 2 && !ctype_digit($term)))
			{
				continue;
			}
			if (function_exists('mb_substr'))
			{
				$term = mb_substr($term, 0, 60, 'UTF-8');
			}

			// Back to the stored (escaped) form before it is compared with titles.
			$term = str_replace('"', '&quot;', $term);
			$key = function_exists('mb_strtolower') ? mb_strtolower($term, 'UTF-8') : strtolower($term);
			if ($negative)
			{
				$exclude += [$key => $term];
			}
			else
			{
				$include += [$key => $term];
			}

			if (count($include) + count($exclude) >= 8)
			{
				break;
			}
		}

		// "-" alone or only exclusions: fall back to the raw text so the search is never empty.
		if (empty($include) && empty($exclude))
		{
			$raw = str_replace('"', '&quot;', $text);
			$include[] = function_exists('mb_substr') ? mb_substr($raw, 0, 60, 'UTF-8') : substr($raw, 0, 60);
		}

		return ['include' => array_values($include), 'exclude' => array_values($exclude)];
	}

	/**
	 * SQL expression scoring how well an ad matches the search text (higher is better).
	 * Whole text in the title: 8, each word in the title: 3, whole text in the description: 1.
	 *
	 * @param string $text
	 * @param string $alias
	 * @return string Empty string when there is nothing to score.
	 */
	public function relevance_expression($text, $alias = 'a')
	{
		$p = $alias !== '' ? $alias . '.' : '';
		$terms = $this->parse_query($text);
		if (empty($terms['include']))
		{
			return '';
		}

		$phrase = trim(preg_replace('/\s+/u', ' ', str_replace(['&quot;', '"'], '', (string) $text)));
		$parts = [];
		if (count($terms['include']) > 1 && empty($terms['exclude']) && $phrase !== '')
		{
			$parts[] = 'CASE WHEN ' . $this->like($p . 'ad_title', $phrase) . ' THEN 8 ELSE 0 END';
		}
		foreach ($terms['include'] as $term)
		{
			$parts[] = 'CASE WHEN ' . $this->like($p . 'ad_title', $term) . ' THEN 3 ELSE 0 END';
		}
		if ($phrase !== '' && empty($terms['exclude']))
		{
			$parts[] = 'CASE WHEN ' . $this->like($p . 'ad_desc', $phrase) . ' THEN 1 ELSE 0 END';
		}

		return '(' . implode(' + ', $parts) . ')';
	}

	protected function like($column, $text)
	{
		return $column . ' ' . $this->db->sql_like_expression($this->db->get_any_char() . $this->db->sql_escape($text) . $this->db->get_any_char());
	}

	protected function column_exists($column)
	{
		return $this->schema ? $this->schema->column_exists($this->table_ads, $column) : true;
	}

	protected function get_category_name($cat_id)
	{
		static $cache = [];
		if (!isset($cache[$cat_id]))
		{
			$result = $this->db->sql_query_limit('SELECT cat_name FROM ' . $this->table_cats . ' WHERE cat_id = ' . (int) $cat_id, 1);
			$name = (string) $this->db->sql_fetchfield('cat_name');
			$this->db->sql_freeresult($result);
			if (strpos($name, 'MARKETPLACE_CAT_') === 0 && $this->language)
			{
				$name = $this->language->lang($name);
			}
			$cache[$cat_id] = $name;
		}

		return $cache[$cat_id];
	}
}
