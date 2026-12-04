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
 * Help center articles: storage (BBCode), defaults, ordering and display.
 */
class help
{
	/** Sections in display order: key => [language key, icon]. */
	const SECTIONS = [
		'start'    => ['MARKETPLACE_HELP_SECTION_START', 'fa-flag'],
		'buying'   => ['MARKETPLACE_HELP_SECTION_BUYING', 'fa-shopping-cart'],
		'selling'  => ['MARKETPLACE_HELP_SECTION_SELLING', 'fa-bullhorn'],
		'offers'   => ['MARKETPLACE_HELP_SECTION_OFFERS', 'fa-tag'],
		'payments' => ['MARKETPLACE_HELP_SECTION_PAYMENTS', 'fa-credit-card'],
		'ratings'  => ['MARKETPLACE_HELP_SECTION_RATINGS', 'fa-star'],
		'safety'   => ['MARKETPLACE_HELP_SECTION_SAFETY', 'fa-shield'],
		'rules'    => ['MARKETPLACE_HELP_SECTION_RULES', 'fa-gavel'],
		'other'    => ['MARKETPLACE_HELP_SECTION_OTHER', 'fa-info-circle'],
	];

	const TITLE_MAX = 255;
	const SLUG_MAX = 80;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\config\config|\ArrayAccess */
	protected $config;

	/** @var string */
	protected $table_help;

	/** @var \mundophpbb\marketplace\service\schema|null */
	protected $schema;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	public function __construct($db, $config, $table_ads, $schema = null, $root_path = './', $php_ext = 'php')
	{
		$this->db = $db;
		$this->config = $config;
		$this->table_help = preg_replace('/marketplace_ads$/', 'marketplace_help', (string) $table_ads);
		$this->schema = $schema;
		$this->root_path = (string) $root_path;
		$this->php_ext = (string) $php_ext;
	}

	public function table()
	{
		return $this->table_help;
	}

	/** Table present (the ACP works even while the public page is switched off). */
	public function installed()
	{
		return !$this->schema || $this->schema->table_exists($this->table_help);
	}

	/** Public help center switched on and installed. */
	public function available()
	{
		if (isset($this->config['marketplace_help_enabled']) && empty($this->config['marketplace_help_enabled']))
		{
			return false;
		}
		return $this->installed();
	}

	public static function valid_section($section)
	{
		return isset(self::SECTIONS[(string) $section]) ? (string) $section : 'other';
	}

	/**
	 * Writes the default articles once, in the board's language.
	 */
	public function ensure_seeded($lang = '')
	{
		if (!$this->installed() || !empty($this->config['marketplace_help_seeded']))
		{
			return;
		}

		$result = $this->db->sql_query('SELECT COUNT(help_id) AS total FROM ' . $this->table_help);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		if ($total === 0)
		{
			$this->insert_defaults($lang);
		}
		$this->set_config('marketplace_help_seeded', 1);
	}

	/**
	 * Deletes every article and writes the defaults again.
	 *
	 * @return int Articles written
	 */
	public function restore_defaults($lang = '')
	{
		$this->db->sql_query('DELETE FROM ' . $this->table_help);
		$count = $this->insert_defaults($lang);
		$this->set_config('marketplace_help_seeded', 1);
		return $count;
	}

	/** Append new bundled articles without touching existing records. */
	public function import_additions($lang = '')
	{
		$lang = $lang !== '' ? (string) $lang : (isset($this->config['default_lang']) ? (string) $this->config['default_lang'] : 'en');
		$existing = array_column($this->get_articles(false), 'help_slug');
		$count = 0;
		foreach (help_defaults::additions($lang) as $article)
		{
			list($section, $slug, $title, $body) = $article;
			if (in_array($slug, $existing, true))
			{
				continue;
			}
			$id = $this->save(0, [
				'section' => $section,
				'slug' => $slug,
				'title' => htmlspecialchars($title, ENT_COMPAT, 'UTF-8'),
				'body' => htmlspecialchars($body, ENT_COMPAT, 'UTF-8'),
				'enabled' => 1,
			]);
			if (is_int($id) && $id > 0)
			{
				$count++;
			}
		}
		return $count;
	}

	/**
	 * Switch the bundled articles to another language.
	 *
	 * An article is converted only when it is still exactly a bundled article of another
	 * language (same link, title and text). Articles written or edited in the ACP are
	 * kept as they are. Section, order and visibility are preserved.
	 *
	 * @param string $target phpBB language name
	 * @return array{converted: int, kept: int}
	 */
	public function translate_defaults($target)
	{
		$this->load_content_functions();
		$target = help_defaults::locale_for($target);
		$target_articles = help_defaults::get($target);

		// Every bundled article of the other languages, by link.
		$sources = [];
		foreach (help_defaults::locales() as $locale)
		{
			if ($locale === $target)
			{
				continue;
			}
			foreach (help_defaults::get($locale) as $index => $article)
			{
				if (isset($target_articles[$index]) && $target_articles[$index][0] === $article[0])
				{
					$sources[$article[1]][] = [$index, $article];
				}
			}
		}

		$converted = $kept = 0;
		foreach ($this->get_articles(false) as $row)
		{
			$slug = (string) $row['help_slug'];
			if (!isset($sources[$slug]))
			{
				continue;
			}

			$match = null;
			foreach ($sources[$slug] as $candidate)
			{
				list($index, $article) = $candidate;
				if ($this->is_unchanged_default($row, $article))
				{
					$match = $index;
					break;
				}
			}

			if ($match === null)
			{
				// Same link as a bundled article: either already in the target language or edited.
				if (!$this->is_unchanged_default($row, $target_articles[$sources[$slug][0][0]]))
				{
					$kept++;
				}
				continue;
			}

			list($section, $new_slug, $title, $body) = $target_articles[$match];
			$this->save((int) $row['help_id'], [
				'section' => $section,
				'slug'    => $new_slug,
				'title'   => htmlspecialchars($title, ENT_COMPAT, 'UTF-8'),
				'body'    => htmlspecialchars($body, ENT_COMPAT, 'UTF-8'),
				'enabled' => (int) $row['help_enabled'],
				'order'   => (int) $row['help_order'],
			]);
			$converted++;
		}

		return ['converted' => $converted, 'kept' => $kept];
	}

	/**
	 * Whether a stored article still holds exactly the given bundled article.
	 *
	 * @param array $row     Stored row
	 * @param array $article [section, slug, title, body]
	 * @return bool
	 */
	protected function is_unchanged_default(array $row, array $article)
	{
		// Same normalisation as save(): escaped like request->variable(), trimmed, title cut.
		if ((string) $row['help_title'] !== self::cut(trim(htmlspecialchars($article[2], ENT_COMPAT, 'UTF-8')), self::TITLE_MAX))
		{
			return false;
		}
		$body = trim(htmlspecialchars($article[3], ENT_COMPAT, 'UTF-8'));
		$uid = $bitfield = '';
		$flags = 0;
		\generate_text_for_storage($body, $uid, $bitfield, $flags, true, true, false);
		return (string) $row['help_body'] === $body;
	}

	protected function insert_defaults($lang)
	{
		$lang = $lang !== '' ? $lang : (isset($this->config['default_lang']) ? (string) $this->config['default_lang'] : 'en');
		$order = [];
		$count = 0;
		foreach (help_defaults::get($lang) as $article)
		{
			list($section, $slug, $title, $body) = $article;
			$order[$section] = isset($order[$section]) ? $order[$section] + 10 : 10;
			$this->save(0, [
				'section' => $section,
				'slug'    => $slug,
				// Same shape as request->variable(…, true) gives the ACP form.
				'title'   => htmlspecialchars($title, ENT_COMPAT, 'UTF-8'),
				'body'    => htmlspecialchars($body, ENT_COMPAT, 'UTF-8'),
				'enabled' => 1,
				'order'   => $order[$section],
			]);
			$count++;
		}
		return $count;
	}

	/**
	 * Lists articles sorted by section order, then article order.
	 *
	 * @return array[] Raw rows
	 */
	public function get_articles($only_enabled = true)
	{
		$sql = 'SELECT * FROM ' . $this->table_help . ($only_enabled ? ' WHERE help_enabled = 1' : '') . ' ORDER BY help_order ASC, help_id ASC';
		$result = $this->db->sql_query($sql);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		$rank = array_flip(array_keys(self::SECTIONS));
		usort($rows, function ($a, $b) use ($rank) {
			$sa = isset($rank[$a['help_section']]) ? $rank[$a['help_section']] : 99;
			$sb = isset($rank[$b['help_section']]) ? $rank[$b['help_section']] : 99;
			if ($sa !== $sb)
			{
				return $sa - $sb;
			}
			if ((int) $a['help_order'] !== (int) $b['help_order'])
			{
				return (int) $a['help_order'] - (int) $b['help_order'];
			}
			return (int) $a['help_id'] - (int) $b['help_id'];
		});

		return $rows;
	}

	public function get_article($help_id)
	{
		$result = $this->db->sql_query_limit('SELECT * FROM ' . $this->table_help . ' WHERE help_id = ' . (int) $help_id, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return $row ?: null;
	}

	/**
	 * Creates or updates an article. Title and body arrive HTML-escaped,
	 * as request->variable(…, true) returns them; the body is BBCode source.
	 *
	 * @return int|string Article id, or an error language key
	 */
	public function save($help_id, array $data)
	{
		$this->load_content_functions();

		$title = trim((string) $data['title']);
		if ($title === '')
		{
			return 'MARKETPLACE_HELP_ERROR_TITLE';
		}
		$title = self::cut($title, self::TITLE_MAX);

		$body = trim((string) $data['body']);
		if ($body === '')
		{
			return 'MARKETPLACE_HELP_ERROR_BODY';
		}

		$slug = self::slugify(isset($data['slug']) && trim((string) $data['slug']) !== '' ? $data['slug'] : $title);
		if ($slug === '')
		{
			$slug = 'article';
		}
		$slug = $this->unique_slug($slug, (int) $help_id);

		$uid = $bitfield = '';
		$flags = 0;
		\generate_text_for_storage($body, $uid, $bitfield, $flags, true, true, false);

		$sql_ary = [
			'help_section'         => self::valid_section(isset($data['section']) ? $data['section'] : 'other'),
			'help_slug'            => $slug,
			'help_title'           => $title,
			'help_body'            => $body,
			'help_bbcode_uid'      => (string) $uid,
			'help_bbcode_bitfield' => (string) $bitfield,
			'help_bbcode_options'  => (int) $flags,
			'help_enabled'         => !empty($data['enabled']) ? 1 : 0,
			'help_updated'         => time(),
		];

		if ($help_id > 0)
		{
			if (isset($data['order']))
			{
				$sql_ary['help_order'] = max(0, (int) $data['order']);
			}
			$this->db->sql_query('UPDATE ' . $this->table_help . ' SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . ' WHERE help_id = ' . (int) $help_id);
			return (int) $help_id;
		}

		$sql_ary['help_order'] = isset($data['order']) ? max(0, (int) $data['order']) : $this->next_order($sql_ary['help_section']);
		$this->db->sql_query('INSERT INTO ' . $this->table_help . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
		return (int) $this->db->sql_nextid();
	}

	public function delete($help_id)
	{
		$this->db->sql_query('DELETE FROM ' . $this->table_help . ' WHERE help_id = ' . (int) $help_id);
		return (bool) $this->db->sql_affectedrows();
	}

	public function toggle($help_id)
	{
		$row = $this->get_article($help_id);
		if (!$row)
		{
			return false;
		}
		$this->db->sql_query('UPDATE ' . $this->table_help . ' SET help_enabled = ' . ((int) $row['help_enabled'] ? 0 : 1) . ' WHERE help_id = ' . (int) $help_id);
		return true;
	}

	/**
	 * Swaps an article with its neighbour in the same section.
	 */
	public function move($help_id, $direction)
	{
		$row = $this->get_article($help_id);
		if (!$row)
		{
			return false;
		}

		$siblings = array_values(array_filter($this->get_articles(false), function ($r) use ($row) {
			return $r['help_section'] === $row['help_section'];
		}));

		$ids = array_map(function ($r) { return (int) $r['help_id']; }, $siblings);
		$pos = array_search((int) $help_id, $ids, true);
		$target = $direction === 'up' ? $pos - 1 : $pos + 1;
		if ($pos === false || $target < 0 || $target >= count($ids))
		{
			return false;
		}

		$tmp = $ids[$pos];
		$ids[$pos] = $ids[$target];
		$ids[$target] = $tmp;

		// Renumber the whole section so equal orders never block a move.
		foreach ($ids as $i => $id)
		{
			$this->db->sql_query('UPDATE ' . $this->table_help . ' SET help_order = ' . (($i + 1) * 10) . ' WHERE help_id = ' . (int) $id);
		}
		return true;
	}

	/**
	 * Text for the ACP edit form.
	 */
	public function get_edit_text(array $row)
	{
		$this->load_content_functions();
		$text = $row['help_body'];
		$data = \generate_text_for_edit($text, $row['help_bbcode_uid'], (int) $row['help_bbcode_options']);
		return $data['text'];
	}

	/**
	 * HTML for display, with the setting values filled in.
	 */
	public function render_body(array $row)
	{
		$this->load_content_functions();
		$html = \generate_text_for_display($row['help_body'], $row['help_bbcode_uid'], $row['help_bbcode_bitfield'], (int) $row['help_bbcode_options']);
		return strtr($html, $this->placeholders());
	}

	/**
	 * Plain text for the client-side search.
	 */
	public function search_text(array $row)
	{
		$text = strip_tags(str_replace(['<br>', '<br />', '</li>', '</p>'], ' ', $row['help_title'] . ' ' . $this->render_body($row)));
		$text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
		$text = trim(preg_replace('/\s+/u', ' ', $text));
		return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
	}

	/**
	 * Values available to articles as {NAME}.
	 */
	public function placeholders()
	{
		$int = function ($key, $default) {
			return isset($this->config[$key]) ? (string) (int) $this->config[$key] : (string) $default;
		};

		$offer_days = isset($this->config['marketplace_offer_expire_days']) ? max(1, min(30, (int) $this->config['marketplace_offer_expire_days'])) : 3;
		$offer_min = isset($this->config['marketplace_offer_min_percent']) ? max(0, min(99, (int) $this->config['marketplace_offer_min_percent'])) : 50;

		return [
			'{SITENAME}'          => isset($this->config['sitename']) ? (string) $this->config['sitename'] : '', // stored escaped by phpBB
			'{AD_DAYS}'           => $int('marketplace_ad_expiration_days', 30),
			'{SOLD_VISIBLE_DAYS}' => $int('marketplace_sold_visible_days', 15),
			'{BUMP_DAYS}'         => $int('marketplace_bump_interval_days', 7),
			'{OFFER_DAYS}'        => (string) $offer_days,
			'{OFFER_MIN_PERCENT}' => (string) $offer_min,
			'{PIX_MINUTES}'       => $int('marketplace_gateway_pix_deadline_minutes', 1440),
			'{NEW_ACCOUNT_DAYS}'  => $int('marketplace_newuser_days', 0),
		];
	}

	public static function slugify($text)
	{
		$text = (string) $text;
		if (function_exists('iconv'))
		{
			$converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
			if ($converted !== false)
			{
				$text = $converted;
			}
		}
		$text = strtolower($text);
		$text = preg_replace('/[^a-z0-9]+/', '-', $text);
		$text = trim($text, '-');
		return substr($text, 0, self::SLUG_MAX - 4);
	}

	protected function unique_slug($slug, $help_id)
	{
		$base = $slug;
		for ($i = 2; $i < 100; $i++)
		{
			$sql = 'SELECT help_id FROM ' . $this->table_help . "
				WHERE help_slug = '" . $this->db->sql_escape($slug) . "'
					AND help_id <> " . (int) $help_id;
			$result = $this->db->sql_query_limit($sql, 1);
			$taken = (int) $this->db->sql_fetchfield('help_id');
			$this->db->sql_freeresult($result);
			if (!$taken)
			{
				return $slug;
			}
			$slug = $base . '-' . $i;
		}
		return $base . '-' . substr(md5(uniqid('', true)), 0, 3);
	}

	protected function next_order($section)
	{
		$sql = 'SELECT MAX(help_order) AS top FROM ' . $this->table_help . "
			WHERE help_section = '" . $this->db->sql_escape($section) . "'";
		$result = $this->db->sql_query($sql);
		$top = (int) $this->db->sql_fetchfield('top');
		$this->db->sql_freeresult($result);
		return $top + 10;
	}

	protected function set_config($key, $value)
	{
		if ($this->config instanceof \phpbb\config\config)
		{
			$this->config->set($key, $value);
		}
		else
		{
			$this->config[$key] = $value;
		}
	}

	protected static function cut($text, $length)
	{
		if (function_exists('utf8_substr'))
		{
			return \utf8_substr($text, 0, $length);
		}
		return function_exists('mb_substr') ? mb_substr($text, 0, $length, 'UTF-8') : substr($text, 0, $length);
	}

	protected function load_content_functions()
	{
		if (!function_exists('generate_text_for_storage'))
		{
			include_once $this->root_path . 'includes/functions_content.' . $this->php_ext;
		}
	}
}

