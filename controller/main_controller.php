<?php
/**
 *
 * Marketplace / Classificados Extension for phpBB.
 *
 * @copyright (c) 2026, Mundo phpBB
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace mundophpbb\marketplace\controller;

/**
 * Main controller for Marketplace front-end.
 */
class main_controller
{
	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\user */
	protected $user;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\request\request */
	protected $request;

	/** @var \phpbb\pagination */
	protected $pagination;

	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\cache\driver\driver_interface */
	protected $cache;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var string */
	protected $table_ads;

	/** @var string */
	protected $table_cats;

	/** @var string */
	protected $table_images;

	/** @var string */
	protected $table_reports;

	/** @var string */
	protected $table_notifications;

	/** @var string */
	protected $table_promotions;

	/** @var string */
	protected $table_promotion_packages;

	/** @var string */
	protected $table_purchases;

	/** @var string */
	protected $table_reviews;

	/** @var string */
	protected $table_follows;

	/** @var string */
	protected $table_payment_logs;

	/** @var string */
	protected $table_coupons;

	/** @var string */
	protected $table_promo_periods;

	/** @var string */
	protected $table_group_freebies;

	/** @var string */
	protected $table_forbidden_terms;

	/** @var string */
	protected $table_user_limits;

	/** @var string */
	protected $table_group_limits;

	/** @var string */
	protected $table_user_security;

	/** @var string */
	protected $table_ad_edit_history;

	/** @var string */
	protected $table_moderation_logs;

	/** @var string */
	protected $table_favorites;

	/** @var string */
	protected $table_compare;

	/** @var string */
	protected $table_category_fields;

	/** @var string */
	protected $table_ad_field_values;
	protected $table_conversations;
	protected $table_messages;
	protected $table_message_blocks;
	protected $table_locations;

	/** @var string */
	protected $upload_path;

	/** @var array */
	protected $column_exists_cache = [];

	/** @var \mundophpbb\marketplace\service\schema|null */
	protected $schema;

	/** @var \mundophpbb\marketplace\service\notifier|null */
	protected $notifier;

	/** @var \mundophpbb\marketplace\service\image_processor */
	protected $image_processor;

	/** @var string */
	protected $table_ad_views;

	/** @var \mundophpbb\marketplace\service\search_filter */
	protected $search_filter;

	/** @var string */
	protected $table_saved_searches;

	/**
	 * Constructor
	 */
	public function __construct(
		\phpbb\config\config $config,
		\phpbb\controller\helper $helper,
		\phpbb\template\template $template,
		\phpbb\language\language $language,
		\phpbb\user $user,
		\phpbb\db\driver\driver_interface $db,
		\phpbb\request\request $request,
		\phpbb\pagination $pagination,
		\phpbb\auth\auth $auth,
		\phpbb\cache\driver\driver_interface $cache,
		$root_path,
		$php_ext,
		$table_ads,
		$table_cats,
		$table_images,
		$table_reports,
		$table_notifications,
		$table_promotions,
		$table_promotion_packages,
		$table_purchases,
		$table_follows,
		$table_payment_logs,
		\mundophpbb\marketplace\service\schema $schema = null,
		\mundophpbb\marketplace\service\image_processor $image_processor = null,
		\mundophpbb\marketplace\service\search_filter $search_filter = null,
		\mundophpbb\marketplace\service\notifier $notifier = null
	)
	{
		$this->notifier = $notifier;
		$this->schema = $schema;
		$this->image_processor = $image_processor ?: new \mundophpbb\marketplace\service\image_processor();
		$this->search_filter = $search_filter ?: new \mundophpbb\marketplace\service\search_filter($db, $schema, $language, $config, $table_ads, $table_images, $table_cats);
		$this->config     = $config;
		$this->helper     = $helper;
		$this->template   = $template;
		$this->language   = $language;
		$this->user       = $user;
		$this->db         = $db;
		$this->request    = $request;
		$this->pagination = $pagination;
		$this->auth       = $auth;
		$this->cache      = $cache;
		$this->root_path  = $root_path;
		$this->php_ext    = $php_ext;
		$this->table_ads  = $table_ads;
		$this->table_cats = $table_cats;
		$this->table_images = $table_images;
		$this->table_reports = $table_reports;
		$this->table_notifications = $table_notifications;
		$this->table_promotions = $table_promotions;
		$this->table_promotion_packages = $table_promotion_packages;
		$this->table_purchases = $table_purchases;
		$this->table_reviews = preg_replace('/marketplace_purchases$/', 'marketplace_reviews', $table_purchases);
		$this->table_follows = $table_follows;
		$this->table_payment_logs = $table_payment_logs;
		$this->table_coupons = preg_replace('/marketplace_ads$/', 'marketplace_coupons', $table_ads);
		$this->table_promo_periods = preg_replace('/marketplace_ads$/', 'marketplace_promo_periods', $table_ads);
		$this->table_group_freebies = preg_replace('/marketplace_ads$/', 'marketplace_group_freebies', $table_ads);
		$this->table_forbidden_terms = preg_replace('/marketplace_ads$/', 'marketplace_forbidden_terms', $table_ads);
		$this->table_user_limits = preg_replace('/marketplace_ads$/', 'marketplace_user_limits', $table_ads);
		$this->table_group_limits = preg_replace('/marketplace_ads$/', 'marketplace_group_limits', $table_ads);
		$this->table_user_security = preg_replace('/marketplace_ads$/', 'marketplace_user_security', $table_ads);
		$this->table_ad_edit_history = preg_replace('/marketplace_ads$/', 'marketplace_ad_edit_history', $table_ads);
		$this->table_moderation_logs = preg_replace('/marketplace_ads$/', 'marketplace_moderation_logs', $table_ads);
		$this->table_favorites = preg_replace('/marketplace_ads$/', 'marketplace_favorites', $table_ads);
		$this->table_compare = preg_replace('/marketplace_ads$/', 'marketplace_compare', $table_ads);
		$this->table_category_fields = preg_replace('/marketplace_ads$/', 'marketplace_category_fields', $table_ads);
		$this->table_ad_field_values = preg_replace('/marketplace_ads$/', 'marketplace_ad_field_values', $table_ads);
		$this->table_conversations = preg_replace('/marketplace_ads$/', 'marketplace_conversations', $table_ads);
		$this->table_messages = preg_replace('/marketplace_ads$/', 'marketplace_messages', $table_ads);
		$this->table_message_blocks = preg_replace('/marketplace_ads$/', 'marketplace_message_blocks', $table_ads);
		$this->table_locations = preg_replace('/marketplace_ads$/', 'marketplace_locations', $table_ads);
		$this->table_ad_views = preg_replace('/marketplace_ads$/', 'marketplace_ad_views', $table_ads);
		$this->table_saved_searches = preg_replace('/marketplace_ads$/', 'marketplace_saved_searches', $table_ads);

		$this->upload_path = $this->root_path . 'files/marketplace/';
	}

	/**
	 * Marketplace index - list ads.
	 */
	public function index()
	{
		return $this->display_listing(0);
	}

	/**
	 * Ads in a specific category.
	 */
	public function category($cat_id)
	{
		return $this->display_listing((int) $cat_id);
	}


	/**
	 * Public seller page.
	 */
	public function seller($user_id)
	{
		$this->base_assigns();
		$this->language->add_lang('common', 'mundophpbb/marketplace');
		$this->ensure_marketplace_available();

		$user_id = (int) $user_id;
		if ($user_id <= 0 || $user_id === ANONYMOUS)
		{
			\trigger_error($this->language->lang('NO_USER'));
		}

		$sql = 'SELECT user_id, username, user_colour, user_regdate, user_type FROM ' . USERS_TABLE . ' WHERE user_id = ' . $user_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$seller = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$seller)
		{
			\trigger_error($this->language->lang('NO_USER'));
		}

		$seller['U_PROFILE'] = \append_sid("{$this->root_path}memberlist.{$this->php_ext}", ['mode' => 'viewprofile', 'u' => $user_id]);
		$seller['MEMBER_SINCE'] = $this->user->format_date((int) $seller['user_regdate']);
		$reputation = $this->get_user_reputation_summary($user_id);

		$category = max(0, $this->request->variable('cat_id', 0));
		$where = 'a.user_id = ' . $user_id . ' AND ' . $this->public_ads_where('a');
		$sql = 'SELECT a.cat_id, c.cat_name, COUNT(*) AS total FROM ' . $this->table_ads . ' a LEFT JOIN ' . $this->table_cats . ' c ON c.cat_id = a.cat_id WHERE ' . $where . ' GROUP BY a.cat_id, c.cat_name ORDER BY c.cat_name';
		$result = $this->db->sql_query($sql);
		$categories = [];
		$total = 0;
		$selected_total = 0;
		$url = $this->helper->route('mundophpbb_marketplace_seller', ['user_id' => $user_id]);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$total += (int) $row['total'];
			$row['U_SELECT'] = $this->append_url_params($url, ['cat_id' => (int) $row['cat_id']]);
			$row['S_ACTIVE'] = $category === (int) $row['cat_id'];
			if ($row['S_ACTIVE'])
			{
				$selected_total = (int) $row['total'];
			}
			$categories[] = $row;
		}
		$this->db->sql_freeresult($result);
		$filtered_total = $category ? $selected_total : $total;
		$start = min(max(0, $this->request->variable('start', 0)), max(0, (int) floor(max(0, $filtered_total - 1) / 24) * 24));
		if ($category)
		{
			$where .= ' AND a.cat_id = ' . $category;
		}
		$this->pagination->generate_template_pagination($category ? $this->append_url_params($url, ['cat_id' => $category]) : $url, 'pagination', 'start', $filtered_total, 24, $start);

		$sql = 'SELECT a.*, u.username, u.user_colour, c.cat_name
			FROM ' . $this->table_ads . ' a
			LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = a.user_id
			LEFT JOIN ' . $this->table_cats . ' c ON c.cat_id = a.cat_id
			WHERE ' . $where . '
			ORDER BY a.ad_last_bumped DESC, a.ad_created DESC, a.ad_id DESC';
		$result = $this->db->sql_query_limit($sql, 24, $start);
		$ads = [];
		foreach ($this->fetch_ad_rows($result) as $row)
		{
			$row['U_VIEW'] = $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => (int) $row['ad_id']]);
			$row['U_POSTER'] = $this->helper->route('mundophpbb_marketplace_seller', ['user_id' => (int) $row['user_id']]);
			$row['AD_PRICE_DISPLAY'] = $this->format_price($row);
			$row['MAIN_IMAGE'] = $this->get_main_image((int) $row['ad_id']);
			$this->prepare_ad_for_display($row);
			$ads[] = $row;
		}
		$this->db->sql_freeresult($result);

		$this->template->assign_vars([
			'SELLER' => $seller,
			'S_SHOW_PRICE' => (bool) $this->config['marketplace_enable_price'],
			'S_OFFERS_ENABLED' => $this->get_offers_service()->available(),
			'S_SELLER_ON_VACATION' => (function () use ($user_id) {
				$counts = $this->get_ad_pause()->count_for_user($user_id);
				return $counts['paused'] > 0 && $counts['active'] === 0;
			})(),
			'SELLER_REPUTATION' => $reputation,
			'ADS' => $ads,
			'TOTAL_ADS' => $total,
			'SELLER_CATEGORIES' => $categories,
			'SELLER_CATEGORY' => $category,
			'U_SELLER_ALL' => $url,
			'S_QUANTITY_ENABLED' => $this->quantity_support_enabled(),
		]);

		return $this->helper->render('@mundophpbb_marketplace/marketplace_seller.html', $seller['username']);
	}

	public function favorite($ad_id)
	{
		return $this->toggle_user_ad_collection((int) $ad_id, 'favorite');
	}

	public function compare_add($ad_id)
	{
		return $this->toggle_user_ad_collection((int) $ad_id, 'compare_add');
	}

	public function compare_remove($ad_id)
	{
		return $this->toggle_user_ad_collection((int) $ad_id, 'compare_remove');
	}

	public function compare_clear()
	{
		$this->language->add_lang('common', 'mundophpbb/marketplace');
		if ((int) $this->user->data['user_id'] === ANONYMOUS)
		{
			\login_box('', $this->language->lang('LOGIN_REQUIRED'));
		}
		if (!\check_link_hash($this->request->variable('hash', ''), 'mp_collection'))
		{
			\trigger_error($this->language->lang('FORM_INVALID'), E_USER_WARNING);
		}
		if ($this->db_tools_table_exists($this->table_compare))
		{
			$this->db->sql_query('DELETE FROM ' . $this->table_compare . ' WHERE user_id = ' . (int) $this->user->data['user_id']);
		}
		$redirect = $this->helper->route('mundophpbb_marketplace_compare');
		\meta_refresh(1, $redirect);
		\trigger_error($this->language->lang('MARKETPLACE_COMPARE_CLEARED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
	}

	public function compare()
	{
		$this->base_assigns();
		$this->language->add_lang('common', 'mundophpbb/marketplace');
		$this->ensure_marketplace_available();
		if ((int) $this->user->data['user_id'] === ANONYMOUS)
		{
			\login_box('', $this->language->lang('LOGIN_REQUIRED'));
		}

		$ads = [];
		if ($this->db_tools_table_exists($this->table_compare))
		{
			$sql = 'SELECT a.*, u.username, u.user_colour, c.cat_name
				FROM ' . $this->table_compare . ' mc
				LEFT JOIN ' . $this->table_ads . ' a ON a.ad_id = mc.ad_id
				LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = a.user_id
				LEFT JOIN ' . $this->table_cats . ' c ON c.cat_id = a.cat_id
				WHERE mc.user_id = ' . (int) $this->user->data['user_id'] . ' AND a.ad_id IS NOT NULL
				ORDER BY mc.compare_time DESC';
			$result = $this->db->sql_query_limit($sql, 4);
			foreach ($this->fetch_ad_rows($result) as $row)
			{
				$row['U_VIEW'] = $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => (int) $row['ad_id']]);
				$row['U_REMOVE_COMPARE'] = $this->helper->route('mundophpbb_marketplace_compare_remove', ['ad_id' => (int) $row['ad_id'], 'hash' => \generate_link_hash('mp_collection')]);
				$row['AD_PRICE_DISPLAY'] = $this->format_price($row);
				$row['MAIN_IMAGE'] = $this->get_main_image((int) $row['ad_id']);
				$this->prepare_ad_for_display($row);
				$ads[] = $row;
			}
			$this->db->sql_freeresult($result);
		}

		$this->template->assign_vars([
			'ADS' => $ads,
			'U_CLEAR_COMPARE' => $this->helper->route('mundophpbb_marketplace_compare_clear', ['hash' => \generate_link_hash('mp_collection')]),
		]);
		return $this->helper->render('@mundophpbb_marketplace/marketplace_compare.html', $this->language->lang('MARKETPLACE_COMPARE'));
	}

	/**
	 * Shared public listing with search, filters and sorting.
	 */
	private function display_listing($forced_cat_id = 0)
	{
		$this->base_assigns();
		$this->language->add_lang('common', 'mundophpbb/marketplace');
		$this->ensure_marketplace_available();

		$forced_cat_id = (int) $forced_cat_id;
		$current_cat = false;
		if ($forced_cat_id > 0)
		{
			$current_cat = $this->get_category($forced_cat_id);
			if (!$current_cat || !$current_cat['cat_enabled'])
			{
				\trigger_error($this->language->lang('MARKETPLACE_CAT_NOT_FOUND'));
			}
		}

		$start = $this->request->variable('start', 0);
		$per_page = max(5, (int) $this->config['marketplace_items_per_page']);
		$categories = $this->get_categories(true);
		$filters = $this->get_listing_filters($forced_cat_id);
		$where = $this->build_listing_where($filters);
		$order_by = $this->get_listing_order_by($filters['sort'], isset($filters['q']) ? (string) $filters['q'] : '');

		$sql = 'SELECT a.*, u.username, u.user_colour, c.cat_name
				FROM ' . $this->table_ads . ' a
				LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = a.user_id
				LEFT JOIN ' . $this->table_cats . ' c ON c.cat_id = a.cat_id
				WHERE ' . $where . '
				ORDER BY ' . $order_by;

		$result = $this->db->sql_query_limit($sql, $per_page, $start);

		$ads = [];
		foreach ($this->fetch_ad_rows($result) as $row)
		{
			$row['U_VIEW'] = $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => $row['ad_id']]);
			$row['U_FAVORITE'] = $this->helper->route('mundophpbb_marketplace_favorite', ['ad_id' => (int) $row['ad_id'], 'hash' => \generate_link_hash('mp_collection')]);
			$row['U_COMPARE'] = $this->helper->route('mundophpbb_marketplace_compare_add', ['ad_id' => (int) $row['ad_id'], 'hash' => \generate_link_hash('mp_collection')]);
			$row['S_IS_FAVORITE'] = $this->is_favorite_ad((int) $row['ad_id']);
			$row['U_POSTER'] = $this->helper->route('mundophpbb_marketplace_seller', ['user_id' => (int) $row['user_id']]);
			$row['AD_PRICE_DISPLAY'] = $this->format_price($row);
			$row['MAIN_IMAGE'] = $this->get_main_image($row['ad_id']);
			$this->prepare_ad_for_display($row);
			$ads[] = $row;
		}
		$this->db->sql_freeresult($result);

		$sql = 'SELECT COUNT(*) as total FROM ' . $this->table_ads . ' a WHERE ' . $where;
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		$base_url = ($forced_cat_id > 0) ? $this->helper->route('mundophpbb_marketplace_category', ['cat_id' => $forced_cat_id]) : $this->helper->route('mundophpbb_marketplace_index');
		$pagination_url = $this->append_url_params($base_url, $this->get_filter_url_params($filters, $forced_cat_id > 0));
		$this->pagination->generate_template_pagination($pagination_url, 'pagination', 'start', $total, $per_page, $start);

		$this->template->assign_vars([
			'MARKETPLACE_TITLE' => $current_cat ? $current_cat['CAT_NAME_DISPLAY'] : $this->language->lang('MARKETPLACE'),
			'CURRENT_CAT'       => $current_cat,
			'ADS'               => $ads,
			'CATEGORIES'        => $categories,
			'TOTAL_ADS'         => $total,
			'S_CAN_POST'        => $this->auth->acl_get('u_marketplace_post'),
			'U_POST_NEW'        => $this->helper->route('mundophpbb_marketplace_post'),
			'U_MARKETPLACE_INDEX' => $this->helper->route('mundophpbb_marketplace_index'),
			'U_FILTER_ACTION'   => $this->helper->route('mundophpbb_marketplace_index'),
			'U_FILTER_RESET'    => $base_url,
			'U_CLEAR_FILTERS'   => $base_url,
			'S_SHOW_PRICE'      => (bool) $this->config['marketplace_enable_price'],
			'S_SHOW_SOLD_ADS'   => (bool) $this->config['marketplace_show_sold_ads'],
			'S_SHOW_SOLD_FILTER'=> (bool) $this->config['marketplace_show_sold_ads'],
			'S_SHOW_CITY'       => $this->show_city_field(),
			'S_QUANTITY_ENABLED'=> $this->quantity_support_enabled(),
			'S_LOCATION_PRESETS_ENABLED' => $this->location_presets_enabled(),
			'S_COUNTRY_DEPENDS_REGION' => $this->country_depends_region(),
			'FILTER_Q'          => $filters['q'],
			'FILTER_CAT_ID'     => $filters['cat_id'],
			'FILTER_LOCATION'   => $filters['location'],
			'FILTER_CITY_REGION'=> $filters['location'],
			'FILTER_CITY'       => isset($filters['city']) ? $filters['city'] : '',
			'FILTER_REGION'     => isset($filters['region']) ? $filters['region'] : '',
			'FILTER_COUNTRY'    => isset($filters['country']) ? $filters['country'] : '',
			'LOCATION_OPTIONS'  => $this->get_marketplace_location_options(isset($filters['location']) ? $filters['location'] : '', false),
			'REGION_OPTIONS'    => $this->get_marketplace_region_options(isset($filters['region']) ? $filters['region'] : '', false),
			'COUNTRY_OPTIONS'   => $this->get_marketplace_country_options(isset($filters['country']) ? $filters['country'] : '', isset($filters['region']) ? $filters['region'] : ''),
			'FILTER_DISTANCE'   => isset($filters['distance']) ? (int) $filters['distance'] : 0,
			'FILTER_LAT'        => isset($filters['lat_raw']) ? $filters['lat_raw'] : '',
			'FILTER_LNG'        => isset($filters['lng_raw']) ? $filters['lng_raw'] : '',
			'FILTER_PRICE_MIN'  => $filters['price_min_raw'],
			'FILTER_PRICE_MAX'  => $filters['price_max_raw'],
			'PRICE_SLIDER'      => $this->get_listing_price_bounds($filters),
			'FILTER_WITH_IMAGE' => $filters['with_image'],
			'FILTER_WITH_IMAGES'=> $filters['with_image'],
			'FILTER_STATUS'     => $filters['status'],
			'FILTER_SORT'       => $filters['sort'],
			'AD_TYPE_OPTIONS'   => $this->get_ad_type_options($filters['ad_type'], true),
			'AD_CONDITION_OPTIONS' => $this->get_ad_condition_options($filters['ad_condition'], true),
			'STATUS_OPTIONS'    => $this->get_public_status_options($filters['status']),
			'SORT_OPTIONS'      => $this->get_sort_options($filters['sort'], $filters['q'] !== ''),
			'U_COMPARE_PAGE'    => $this->helper->route('mundophpbb_marketplace_compare'),
			'MP_FEED_URL'       => $this->feed_enabled() ? $this->get_feed_url($forced_cat_id) : '',
			'MP_FEED_TITLE'     => $this->feed_enabled() ? $this->get_feed_title($forced_cat_id ? $current_cat : null) : '',
		]);

		$this->assign_listing_facets($filters, $categories);
		$this->assign_save_search_form($filters);

		$page_title = $current_cat ? $current_cat['CAT_NAME_DISPLAY'] : $this->language->lang('MARKETPLACE');
		return $this->helper->render('@mundophpbb_marketplace/marketplace_index.html', $page_title);
	}

	/**
	 * View single ad
	 */
	public function view($ad_id, $slug = '')
	{
		$this->base_assigns();
		$this->language->add_lang('common', 'mundophpbb/marketplace');
		$this->ensure_marketplace_available();
		\add_form_key('mundophpbb_marketplace_action');

		$ad_id = (int) $ad_id;

		$sql = 'SELECT a.*, u.username, u.user_colour, u.user_id as poster_id, u.user_regdate, u.user_type, c.cat_name, c.cat_id
				FROM ' . $this->table_ads . ' a
				LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = a.user_id
				LEFT JOIN ' . $this->table_cats . ' c ON c.cat_id = a.cat_id
				WHERE a.ad_id = ' . $ad_id;
		$result = $this->db->sql_query($sql);
		$ad = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$ad)
		{
			\trigger_error($this->language->lang('MARKETPLACE_AD_NOT_FOUND'));
		}

		$this->expire_ad_if_needed($ad);

		$is_owner = ((int) $ad['user_id'] === (int) $this->user->data['user_id']) && (int) $this->user->data['user_id'] !== ANONYMOUS;
		$is_mod = $this->auth->acl_get('m_marketplace_edit') || $this->auth->acl_get('m_marketplace_approve') || $this->auth->acl_get('m_marketplace_delete') || $this->auth->acl_get('m_marketplace_feature') || $this->auth->acl_get('m_marketplace_reports');

		// Permission: public visible ads, own ads, or marketplace moderators.
		$can_view = $this->is_publicly_visible_ad($ad) || $is_owner || $is_mod;
		if ((int) $ad['ad_status'] === 5 && !$is_owner)
		{
			// Drafts are private work in progress.
			$can_view = false;
		}

		if (!$can_view)
		{
			\trigger_error($this->language->lang((int) $ad['ad_status'] === \mundophpbb\marketplace\service\ad_pause::STATUS_PAUSED ? 'MARKETPLACE_AD_PAUSED_PUBLIC' : 'MARKETPLACE_AD_NOT_FOUND'));
		}

		$action = $this->request->variable('action', '');
		if ($action !== '')
		{
			$this->handle_quick_action($action, $ad);
		}

		// Count a view once per visitor every 24 hours; never for the owner or for crawlers.
		if ((int) $ad['ad_status'] === 1 && !$is_owner && $this->should_count_view($ad_id))
		{
			$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ad_views = ad_views + 1 WHERE ad_id = ' . $ad_id);
			$ad['ad_views']++;
		}

		$images = $this->get_ad_images($ad_id);
		$more_ads_from_user = $this->get_more_ads_from_user((int) $ad['user_id'], $ad_id, 6);
		$similar_ads = $this->get_similar_ads($ad, 4);
		$seller_reputation = $this->get_user_reputation_summary((int) $ad['user_id']);
		$ad_reviews = $this->get_ad_reputation_history($ad_id);

		$ad['AD_PRICE_DISPLAY'] = $this->format_price($ad);
		$ad['cat_name'] = $this->translate_category_text(isset($ad['cat_name']) ? $ad['cat_name'] : '');
		$ad['cat_desc'] = $this->translate_category_text(isset($ad['cat_desc']) ? $ad['cat_desc'] : '');
		$ad['U_CATEGORY'] = $this->helper->route('mundophpbb_marketplace_category', ['cat_id' => (int) $ad['cat_id']]);
		$ad['AD_DESC_HTML'] = $this->render_description($ad['ad_desc']);
		$ad['LOCATION_DISPLAY'] = $this->format_ad_location($ad);
		$ad['MAP_QUERY'] = $this->build_map_query($ad);
		$ad['U_MAP'] = $ad['MAP_QUERY'] !== '' ? 'https://www.openstreetmap.org/search?query=' . rawurlencode($ad['MAP_QUERY']) : '';
		$ad['U_MAP_EMBED'] = (!empty($ad['ad_latitude']) && !empty($ad['ad_longitude'])) ? $this->build_osm_embed_url($ad['ad_latitude'], $ad['ad_longitude']) : '';
		$ad_custom_fields = $this->get_ad_custom_fields_for_display($ad_id);
		$ad['U_POSTER'] = $this->helper->route('mundophpbb_marketplace_seller', ['user_id' => (int) $ad['user_id']]);
		$ad['U_PM'] = ((int) $this->user->data['user_id'] !== ANONYMOUS && (int) $ad['ad_status'] === 1 && !$is_owner) ? \append_sid("{$this->root_path}ucp.{$this->php_ext}", ['i' => 'pm', 'mode' => 'compose', 'u' => $ad['user_id'], 'subject' => $this->language->lang('MARKETPLACE_PM_SUBJECT', $ad['ad_title'])]) : '';
		$ad['U_PM_TRACKED'] = $ad['U_PM'] ? $this->helper->route('mundophpbb_marketplace_contact', ['ad_id' => $ad_id, 'method' => 'pm']) : '';
		$ad['U_MESSAGE'] = ((int) $this->user->data['user_id'] !== ANONYMOUS && (int) $ad['ad_status'] === 1 && !$is_owner) ? $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => $ad_id]) : '';
		$ad['U_FAVORITE'] = $this->helper->route('mundophpbb_marketplace_favorite', ['ad_id' => $ad_id, 'hash' => \generate_link_hash('mp_collection')]);
		$ad['U_COMPARE'] = $this->helper->route('mundophpbb_marketplace_compare_add', ['ad_id' => $ad_id, 'hash' => \generate_link_hash('mp_collection')]);
		// The number itself is never printed in the page: members open WhatsApp or reveal it
		// through the contact route, which checks permissions and counts the contact.
		$has_phone = $this->build_whatsapp_url(isset($ad['ad_phone']) ? $ad['ad_phone'] : '') !== '' && (int) $ad['ad_contact_method'] !== 1;
		$ad['U_WHATSAPP'] = '';
		$ad['S_HAS_PHONE'] = $has_phone;
		$ad['U_WHATSAPP_TRACKED'] = $has_phone ? $this->helper->route('mundophpbb_marketplace_contact', ['ad_id' => $ad_id, 'method' => 'whatsapp', 'hash' => \generate_link_hash('mp_contact')]) : '';
		$ad['U_PHONE_REVEAL'] = $has_phone ? $this->helper->route('mundophpbb_marketplace_contact', ['ad_id' => $ad_id, 'method' => 'phone', 'hash' => \generate_link_hash('mp_contact')]) : '';
		if (!$is_owner)
		{
			$ad['ad_phone'] = '';
		}
		$ad['U_EDIT'] = $this->can_edit_ad($ad) ? $this->helper->route('mundophpbb_marketplace_edit', ['ad_id' => $ad_id]) : '';
		$ad['U_DELETE'] = $this->can_delete_ad($ad) ? $this->helper->route('mundophpbb_marketplace_delete', ['ad_id' => $ad_id]) : '';
		$ad['U_ACTION'] = $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => $ad_id]);
		$this->prepare_ad_for_display($ad);

		$this->template->assign_vars([
			'PRICE_HISTORY'    => $this->get_price_history($ad),
			'AD'               => $ad,
			'IMAGES'           => $images,
			'MORE_ADS_FROM_USER' => $more_ads_from_user,
			'SIMILAR_ADS'      => $similar_ads,
			'S_HAS_SIMILAR_ADS' => !empty($similar_ads),
			'S_SAFETY_TIPS'    => !isset($this->config['marketplace_safety_tips']) || !empty($this->config['marketplace_safety_tips']),
			'S_HAS_MORE_ADS_FROM_USER' => !empty($more_ads_from_user),
			'SELLER_REPUTATION' => $seller_reputation,
			'AD_REVIEWS' => $ad_reviews,
			'S_HAS_AD_REVIEWS' => !empty($ad_reviews),
			'AD_CUSTOM_FIELDS' => $ad_custom_fields,
			'S_HAS_CUSTOM_FIELDS' => !empty($ad_custom_fields),
			'S_CAN_CONTACT'    => ((int) $this->user->data['user_id'] !== ANONYMOUS && (int) $ad['ad_status'] === 1 && !$is_owner && !$this->marketplace_contact_is_blocked((int) $ad['user_id'], (int) $this->user->data['user_id'], (int) $ad['ad_id'])),
			'S_CAN_FOLLOW_SELLER' => $this->can_follow_seller($ad),
			'S_IS_FAVORITE_AD' => $this->is_favorite_ad($ad_id),
			'S_IS_FOLLOWING_SELLER' => $this->is_following_seller((int) $ad['user_id']),
			'S_CAN_BUY'        => $this->can_buy_ad($ad),
			'S_CAN_BUY_WITH_PAYPAL' => $this->can_buy_ad_with_paypal($ad),
			'S_CAN_BUY_WITH_PIX' => $this->can_buy_ad_with_pix($ad),
			'S_QUANTITY_ENABLED' => $this->quantity_support_enabled(),
			'S_PAYPAL_GATEWAY_AVAILABLE' => $this->paypal_gateway_available(),
			'S_PIX_GATEWAY_AVAILABLE' => $this->is_pix_gateway_ready(),
			'S_HAS_PENDING_PURCHASE' => $this->has_pending_purchase((int) $ad['ad_id'], (int) $this->user->data['user_id']),
			'S_OWN_AD'         => $is_owner,
			'S_IS_MOD'         => $is_mod,
			'S_CAN_APPROVE'    => $this->can_approve_ad($ad),
			'S_CAN_MARK_SOLD'  => $this->can_mark_sold($ad),
			'S_CAN_TOGGLE_RESERVED' => $this->can_toggle_reserved($ad),
			'S_IS_OWNER'       => $is_owner,
			'S_CAN_MANAGE_STOCK' => $this->can_manage_stock($ad),
			'S_CAN_RENEW'      => $this->can_renew_ad($ad),
			'S_CAN_PAUSE'      => $this->can_pause_ad($ad),
			'S_CAN_RESUME'     => $this->can_resume_ad($ad),
			'S_CAN_BUMP'       => $this->can_bump_ad($ad),
			'S_CAN_FEATURE'    => $this->can_feature_ad($ad),
			'S_CAN_UNFEATURE'  => $this->can_unfeature_ad($ad),
			'S_CAN_BOOST'      => $this->can_boost_ad($ad),
			'S_CAN_UNBOOST'    => $this->can_unboost_ad($ad),
			'S_CAN_REQUEST_FEATURED' => $this->can_request_promotion($ad, 'featured'),
			'S_CAN_REQUEST_BOOSTED'  => $this->can_request_promotion($ad, 'boosted'),
			'FEATURED_PACKAGES'      => $this->get_available_promotion_packages('featured'),
			'BOOSTED_PACKAGES'       => $this->get_available_promotion_packages('boosted'),
			'RENEWAL_PACKAGES'       => $this->get_available_promotion_packages('renewal'),
			'S_CAN_REPORT'     => $this->can_report_ad($ad),
			'S_SHOW_PRICE'     => (bool) $this->config['marketplace_enable_price'],
			'FEATURED_DAYS_DEFAULT' => isset($this->config['marketplace_featured_days']) ? (int) $this->config['marketplace_featured_days'] : 14,
			'BOOSTED_DAYS_DEFAULT' => isset($this->config['marketplace_boosted_days']) ? (int) $this->config['marketplace_boosted_days'] : 7,
		]);
		$this->assign_offers_and_questions($ad, $is_owner, $is_mod);

		$this->assign_ad_seo($ad, $images);

		return $this->helper->render('@mundophpbb_marketplace/marketplace_view.html', $ad['ad_title']);
	}


	private function has_reviews_table()
	{
		return !empty($this->table_reviews) && isset($this->config['marketplace_version']) && version_compare((string) $this->config['marketplace_version'], '1.4.20', '>=');
	}

	private function get_user_reputation_summary($user_id)
	{
		$user_id = (int) $user_id;
		$summary = [
			'AVERAGE' => '0.0',
			'AVERAGE_NUMERIC' => 0.0,
			'TOTAL_REVIEWS' => 0,
			'COMPLETED_SALES' => 0,
			'MEMBER_FOR' => '',
			'S_SELLER_TRUSTED' => false,
			'S_SELLER_VERIFIED' => false,
			'S_GOOD_REPUTATION' => false,
			'AVERAGE_STARS' => '☆☆☆☆☆',
		];

		$sql = 'SELECT user_regdate, user_type FROM ' . USERS_TABLE . ' WHERE user_id = ' . $user_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$user_row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if ($user_row)
		{
			$days = max(0, (int) floor((time() - (int) $user_row['user_regdate']) / 86400));
			$summary['MEMBER_FOR'] = $this->language->lang('MARKETPLACE_SELLER_MEMBER_FOR_DAYS', $days);
			$summary['S_SELLER_VERIFIED'] = $this->is_marketplace_verified_seller($user_id);
		}

		$sql = 'SELECT COUNT(*) AS total FROM ' . $this->table_purchases . '
			WHERE seller_user_id = ' . $user_id . ' AND purchase_status = 5';
		$result = $this->db->sql_query($sql);
		$summary['COMPLETED_SALES'] = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		if ($this->has_reviews_table())
		{
			$sql = 'SELECT COUNT(*) AS total, AVG(review_score) AS avg_score
				FROM ' . $this->table_reviews . '
				WHERE reviewed_user_id = ' . $user_id;
			$result = $this->db->sql_query($sql);
			$row = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
			$summary['TOTAL_REVIEWS'] = (int) $row['total'];
			$summary['AVERAGE_NUMERIC'] = (float) $row['avg_score'];
			$summary['AVERAGE'] = number_format($summary['AVERAGE_NUMERIC'], 1, ',', '.');
		}

		$avg = $summary['AVERAGE_NUMERIC'];
		$summary['AVERAGE_STARS'] = str_repeat('★', max(0, min(5, (int) round($avg)))) . str_repeat('☆', max(0, 5 - max(0, min(5, (int) round($avg)))));
		$summary['S_GOOD_REPUTATION'] = ($summary['TOTAL_REVIEWS'] >= 3 && $avg >= 4.0);
		$summary['S_SELLER_TRUSTED'] = ($summary['COMPLETED_SALES'] >= 3 && $summary['TOTAL_REVIEWS'] >= 3 && $avg >= 4.5);

		return $summary;
	}

	private function get_ad_reputation_history($ad_id)
	{
		if (!$this->has_reviews_table())
		{
			return [];
		}

		$sql = 'SELECT r.*, u.username, u.user_colour
			FROM ' . $this->table_reviews . ' r
			LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = r.reviewer_user_id
			WHERE r.ad_id = ' . (int) $ad_id . '
			ORDER BY r.review_time DESC, r.review_id DESC';
		$result = $this->db->sql_query_limit($sql, 5);
		$reviews = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$row['REVIEW_TIME_DISPLAY'] = !empty($row['review_time']) ? $this->user->format_date((int) $row['review_time']) : '';
			$row['REVIEW_SCORE_STARS'] = str_repeat('★', max(0, (int) $row['review_score'])) . str_repeat('☆', max(0, 5 - (int) $row['review_score']));
			$row['REVIEWER_ROLE_LANG'] = $this->language->lang($row['reviewer_role'] === 'seller' ? 'MARKETPLACE_REVIEW_ROLE_SELLER' : 'MARKETPLACE_REVIEW_ROLE_BUYER');
			$reviews[] = $row;
		}
		$this->db->sql_freeresult($result);

		return $reviews;
	}


	public function contact($ad_id, $method)
	{
		$this->language->add_lang('common', 'mundophpbb/marketplace');
		$this->ensure_marketplace_available();
		$ad_id = (int) $ad_id;
		$method = (string) $method;
		$sql = 'SELECT ad_id, user_id, ad_title, ad_status, ad_phone, ad_contact_method FROM ' . $this->table_ads . ' WHERE ad_id = ' . $ad_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$ad = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$ad || (int) $ad['ad_status'] !== 1 || (int) $ad['user_id'] === (int) $this->user->data['user_id'])
		{
			\trigger_error($this->language->lang('MARKETPLACE_CONTACT_UNAVAILABLE'));
		}

		// Respect the seller's choice: 1 = PM only, 2 = WhatsApp only, 3 = both.
		$contact_method = (int) $ad['ad_contact_method'];
		$wants_phone = in_array($method, ['whatsapp', 'phone'], true);
		if (($wants_phone && $contact_method === 1) || ($method === 'pm' && $contact_method === 2))
		{
			\trigger_error($this->language->lang('MARKETPLACE_CONTACT_UNAVAILABLE'));
		}

		// The phone number is only handed to signed-in members (never to guests or crawlers),
		// from a link generated for their session.
		if ($wants_phone)
		{
			if ((int) $this->user->data['user_id'] === ANONYMOUS)
			{
				\login_box('', $this->language->lang('LOGIN_REQUIRED'));
			}
			if (!empty($this->user->data['is_bot']) || !\check_link_hash($this->request->variable('hash', ''), 'mp_contact')
				|| $this->marketplace_contact_is_blocked((int) $ad['user_id'], (int) $this->user->data['user_id'], $ad_id))
			{
				\trigger_error($this->language->lang('MARKETPLACE_CONTACT_UNAVAILABLE'));
			}
			if ($this->build_whatsapp_url(isset($ad['ad_phone']) ? $ad['ad_phone'] : '') === '')
			{
				\trigger_error($this->language->lang('MARKETPLACE_CONTACT_UNAVAILABLE'));
			}
		}
		if ($this->column_exists($this->table_ads, 'ad_contact_count'))
		{
			$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ad_contact_count = ad_contact_count + 1 WHERE ad_id = ' . $ad_id);
		}
		if ($method === 'phone')
		{
			$phone = trim(html_entity_decode((string) $ad['ad_phone'], ENT_QUOTES, 'UTF-8'));
			$tel = '+' . substr($this->build_whatsapp_url($phone), strlen('https://wa.me/'));
			if ($this->request->is_ajax())
			{
				return new \Symfony\Component\HttpFoundation\JsonResponse(['phone' => $phone, 'tel' => $tel]);
			}

			$back = $this->get_ad_url($ad_id, (string) $ad['ad_title']);
			\trigger_error($this->language->lang('MARKETPLACE_PHONE_REVEALED', htmlspecialchars($tel, ENT_QUOTES, 'UTF-8'), htmlspecialchars($phone, ENT_QUOTES, 'UTF-8')) . '<br><br><a href="' . $back . '">' . $this->language->lang('MARKETPLACE_BACK_TO_AD') . '</a>');
		}
		if ($method === 'whatsapp')
		{
			$url = $this->build_whatsapp_url(isset($ad['ad_phone']) ? $ad['ad_phone'] : '');
		}
		else
		{
			$url = ((int) $this->user->data['user_id'] !== ANONYMOUS) ? \append_sid("{$this->root_path}ucp.{$this->php_ext}", ['i' => 'pm', 'mode' => 'compose', 'u' => (int) $ad['user_id'], 'subject' => $this->language->lang('MARKETPLACE_PM_SUBJECT', $ad['ad_title'])]) : $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => $ad_id]);
		}
		return new \Symfony\Component\HttpFoundation\RedirectResponse($url);
	}

	/**
	 * Serve an uploaded marketplace image through phpBB routing.
	 */

	/**
	 * PayPal IPN endpoint.
	 *
	 * PayPal posts Instant Payment Notification data to this route. The payload is
	 * verified with PayPal before any local promotion is approved.
	 */

	public function payment($context, $id)
	{
		$this->base_assigns();
		$this->language->add_lang('common', 'mundophpbb/marketplace');
		$this->ensure_marketplace_available();

		$context = strtolower((string) $context);
		$id = (int) $id;
		if ((int) $this->user->data['user_id'] === ANONYMOUS || $id <= 0 || !in_array($context, ['purchase', 'promotion'], true))
		{
			\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
		}

		$payment = ($context === 'purchase') ? $this->get_purchase_payment_context($id) : $this->get_promotion_payment_context($id);
		if (!$payment)
		{
			\trigger_error($this->language->lang('MARKETPLACE_PAYMENT_NOT_FOUND'));
		}

		if ($payment['payment_provider'] === 'pix')
		{
			$pix_key_type = (string) ($this->config['marketplace_gateway_pix_key_type'] ?? 'cpf');
			$pix_key = (string) ($this->config['marketplace_gateway_pix_key'] ?? '');
			$receiver_name = (string) ($this->config['marketplace_gateway_pix_receiver_name'] ?? '');
			$receiver_city = (string) ($this->config['marketplace_gateway_pix_receiver_city'] ?? '');
			$amount_cents = $context === 'purchase' ? (int) ($payment['purchase_amount_cents'] ?? 0) : (int) ($payment['promotion_amount_cents'] ?? 0);
			$payment_reference = (string) ($payment['payment_reference'] ?? '');
			$pix_payload = $this->build_pix_emv_payload($pix_key, $receiver_name, $receiver_city, $amount_cents, $payment_reference);

			$payment['PIX_KEY_TYPE_LANG'] = $this->get_pix_key_type_lang($pix_key_type);
			$payment['PIX_KEY_MASKED'] = $this->mask_pix_key($pix_key, $pix_key_type);
			$payment['PIX_KEY_RAW'] = $pix_key;
			$payment['PIX_RECEIVER_NAME'] = $receiver_name;
			$payment['PIX_RECEIVER_CITY'] = $receiver_city;
			$payment['PIX_INSTRUCTIONS'] = (string) ($this->config['marketplace_gateway_pix_instructions'] ?? '');
			$payment['PIX_BR_CODE'] = $pix_payload;
			$payment['S_HAS_PIX_QR'] = $pix_payload !== '';
			$deadline = isset($this->config['marketplace_gateway_pix_deadline_minutes']) ? (int) $this->config['marketplace_gateway_pix_deadline_minutes'] : 1440;
			$payment['PIX_DEADLINE_MINUTES'] = max(5, $deadline);
			$payment['S_IS_PIX'] = true;
		}

		$this->template->assign_vars([
			'PAYMENT' => $payment,
			'U_BACK_TO_AD' => $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => (int) $payment['ad_id']]),
		]);

		return $this->helper->render('@mundophpbb_marketplace/marketplace_payment.html', $this->language->lang('MARKETPLACE_PAYMENT_INSTRUCTIONS'));
	}

	private function get_purchase_payment_context($purchase_id)
	{
		$sql = 'SELECT p.*, a.ad_title
			FROM ' . $this->table_purchases . ' p
			LEFT JOIN ' . $this->table_ads . ' a ON a.ad_id = p.ad_id
			WHERE p.purchase_id = ' . (int) $purchase_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$row || (int) $this->user->data['user_id'] !== (int) $row['buyer_user_id'])
		{
			return null;
		}
		return $this->prepare_payment_context_row($row, 'purchase');
	}

	private function get_promotion_payment_context($promotion_id)
	{
		$sql = 'SELECT p.*, a.ad_title
			FROM ' . $this->table_promotions . ' p
			LEFT JOIN ' . $this->table_ads . ' a ON a.ad_id = p.ad_id
			WHERE p.promotion_id = ' . (int) $promotion_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$row || (int) $row['user_id'] !== (int) $this->user->data['user_id'])
		{
			return null;
		}
		return $this->prepare_payment_context_row($row, 'promotion');
	}

	private function prepare_payment_context_row(array $row, $context)
	{
		$amount = ($context === 'purchase') ? (int) $row['purchase_amount_cents'] : (int) $row['promotion_amount_cents'];
		$currency = ($context === 'purchase') ? (string) $row['purchase_currency'] : (string) $row['promotion_currency'];
		$row['PAYMENT_CONTEXT'] = $context;
		$row['PAYMENT_CONTEXT_LANG'] = $context === 'purchase' ? $this->language->lang('MARKETPLACE_PURCHASE') : $this->language->lang('MARKETPLACE_PROMOTION');
		$row['PAYMENT_AMOUNT_DISPLAY'] = $this->format_package_price($amount, $currency ?: ($this->config['marketplace_paypal_currency'] ?? 'BRL'));
		$row['PAYMENT_REFERENCE_DISPLAY'] = !empty($row['payment_reference']) ? (string) $row['payment_reference'] : '-';
		$row['PAYMENT_PROVIDER_LANG'] = strtoupper((string) $row['payment_provider']);
		return $row;
	}

	private function pix_emv_field($id, $value)
	{
		$value = (string) $value;
		if ($value === '')
		{
			return '';
		}

		return sprintf('%02d%02d%s', (int) $id, strlen($value), $value);
	}

	private function normalize_pix_text($text, $max_length)
	{
		$text = trim((string) $text);
		if (function_exists('iconv'))
		{
			$converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
			if ($converted !== false)
			{
				$text = $converted;
			}
		}
		$text = strtoupper($text);
		$text = preg_replace('/[^A-Z0-9 .\-]/', '', $text);
		$text = preg_replace('/\s+/', ' ', $text);
		$text = trim($text);

		return substr($text, 0, (int) $max_length);
	}

	private function normalize_pix_txid($reference)
	{
		$txid = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) $reference));
		if ($txid === '')
		{
			$txid = 'MARKETPLACE';
		}

		return substr($txid, 0, 25);
	}

	private function pix_crc16($payload)
	{
		$crc = 0xFFFF;
		$payload = (string) $payload;

		for ($i = 0, $len = strlen($payload); $i < $len; $i++)
		{
			$crc ^= ord($payload[$i]) << 8;
			for ($bit = 0; $bit < 8; $bit++)
			{
				if (($crc & 0x8000) !== 0)
				{
					$crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
				}
				else
				{
					$crc = ($crc << 1) & 0xFFFF;
				}
			}
		}

		return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
	}

	private function build_pix_emv_payload($pix_key, $receiver_name, $receiver_city, $amount_cents, $reference)
	{
		$pix_key = trim((string) $pix_key);
		if ($pix_key === '')
		{
			return '';
		}

		$receiver_name = $this->normalize_pix_text($receiver_name ?: 'MARKETPLACE', 25);
		$receiver_city = $this->normalize_pix_text($receiver_city ?: 'BRASIL', 15);
		$txid = $this->normalize_pix_txid($reference);
		$merchant_account = $this->pix_emv_field(0, 'br.gov.bcb.pix') . $this->pix_emv_field(1, $pix_key);
		$payload = '';
		$payload .= $this->pix_emv_field(0, '01');
		$payload .= $this->pix_emv_field(26, $merchant_account);
		$payload .= $this->pix_emv_field(52, '0000');
		$payload .= $this->pix_emv_field(53, '986');
		if ((int) $amount_cents > 0)
		{
			$payload .= $this->pix_emv_field(54, number_format(((int) $amount_cents) / 100, 2, '.', ''));
		}
		$payload .= $this->pix_emv_field(58, 'BR');
		$payload .= $this->pix_emv_field(59, $receiver_name);
		$payload .= $this->pix_emv_field(60, $receiver_city);
		$payload .= $this->pix_emv_field(62, $this->pix_emv_field(5, $txid));
		$payload_without_crc = $payload . '6304';

		return $payload_without_crc . $this->pix_crc16($payload_without_crc);
	}

	public function paypal_ipn()
	{
		if (empty($this->config['marketplace_paypal_enabled']))
		{
			return new \Symfony\Component\HttpFoundation\Response('DISABLED', 200, ['Content-Type' => 'text/plain']);
		}

		$raw_post = file_get_contents('php://input');
		if ($raw_post === false || trim($raw_post) === '')
		{
			$this->log_payment_ipn([], 'invalid', 'EMPTY', 0, 'paypal');
			return new \Symfony\Component\HttpFoundation\Response('EMPTY', 400, ['Content-Type' => 'text/plain']);
		}

		$ipn_data = [];
		parse_str($raw_post, $ipn_data);

		// Ignore requests that do not even look like a PayPal IPN before contacting PayPal.
		if (empty($ipn_data['txn_id']) && empty($ipn_data['payment_status']))
		{
			return new \Symfony\Component\HttpFoundation\Response('INVALID', 400, ['Content-Type' => 'text/plain']);
		}

		if (!$this->verify_paypal_ipn($raw_post))
		{
			if ($this->can_log_unverified_ipn())
			{
				$this->log_payment_ipn($ipn_data, 'invalid', 'PAYPAL_NOT_VERIFIED', 0, 'paypal');
			}
			return new \Symfony\Component\HttpFoundation\Response('INVALID', 200, ['Content-Type' => 'text/plain']);
		}

		$result = $this->process_paypal_ipn($ipn_data);

		return new \Symfony\Component\HttpFoundation\Response($result, 200, ['Content-Type' => 'text/plain']);
	}

	public function image($image_id)
	{
		if (!$this->can_view_marketplace())
		{
			return $this->image_not_found_response();
		}

		$image_id = (int) $image_id;
		if ($image_id <= 0)
		{
			return $this->image_not_found_response();
		}

		$sql = 'SELECT i.*, a.ad_status, a.user_id, a.ad_expires, a.ad_sold_at
				FROM ' . $this->table_images . ' i
				LEFT JOIN ' . $this->table_ads . ' a ON a.ad_id = i.ad_id
				WHERE i.image_id = ' . $image_id;
		$result = $this->db->sql_query($sql);
		$image = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$image || empty($image['image_filename']))
		{
			return $this->image_not_found_response();
		}

		$is_publicly_visible = $this->is_publicly_visible_ad($image);
		$can_view = $is_publicly_visible ||
			((int) $this->user->data['user_id'] !== ANONYMOUS && (int) $image['user_id'] === (int) $this->user->data['user_id']) ||
			$this->auth->acl_get('m_marketplace_edit') ||
			$this->auth->acl_get('m_marketplace_approve') ||
			$this->auth->acl_get('m_marketplace_delete');

		if (!$can_view)
		{
			return $this->image_not_found_response();
		}

		$filename = (string) $image['image_filename'];
		if (!$this->is_safe_image_filename($filename))
		{
			return $this->image_not_found_response();
		}

		$path = $this->upload_path . $filename;
		if (!is_file($path) || !is_readable($path))
		{
			return $this->image_placeholder_response();
		}

		// Listing thumbnails: serve the small copy, creating it on demand for photos
		// uploaded before thumbnails existed. Falls back to the original on any failure.
		if ($this->request->variable('size', '') === 'thumb')
		{
			$thumb = $this->image_processor->thumbnail_path($this->upload_path, $filename);
			if (!is_file($thumb))
			{
				$thumb = $this->image_processor->thumbnail($this->upload_path, $filename);
			}
			if ($thumb !== '' && is_file($thumb) && is_readable($thumb))
			{
				$path = $thumb;
				$filename = basename($thumb);
			}
		}

		$mime_type = $this->detect_image_mime($path);
		if ($mime_type === '')
		{
			return $this->image_placeholder_response();
		}

		$content = @file_get_contents($path);
		if ($content === false)
		{
			return $this->image_placeholder_response();
		}

		$response = new \Symfony\Component\HttpFoundation\Response($content, 200);
		$response->headers->set('Content-Type', $mime_type);
		$response->headers->set('X-Content-Type-Options', 'nosniff');
		$response->headers->set('Content-Disposition', 'inline; filename="' . $filename . '"');
		$response->headers->set('Content-Length', (string) strlen($content));
		$response->headers->set('Cache-Control', $is_publicly_visible ? 'public, max-age=604800' : 'private, no-cache');

		return $response;
	}

	/**
	 * Post new ad
	 */
	public function post()
	{
		return $this->post_or_edit(0);
	}

	/**
	 * Edit existing ad
	 */
	public function edit($ad_id)
	{
		return $this->post_or_edit((int) $ad_id);
	}

	/**
	 * Shared logic for post and edit
	 */
	private function post_or_edit($ad_id = 0)
	{
		$this->base_assigns();
		$this->language->add_lang('common', 'mundophpbb/marketplace');

		if (!$this->config['marketplace_enabled'])
		{
			\trigger_error($this->language->lang('MARKETPLACE_DISABLED'));
		}

		$is_edit = ($ad_id > 0);
		$ad = [];

		if (!$is_edit && !$this->auth->acl_get('u_marketplace_post'))
		{
			\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
		}

		if (!$is_edit && $this->is_user_publish_blocked((int) $this->user->data['user_id']))
		{
			\trigger_error($this->language->lang('MARKETPLACE_USER_BLOCKED_FROM_POSTING'));
		}

		if ($is_edit)
		{
			$sql = 'SELECT * FROM ' . $this->table_ads . ' WHERE ad_id = ' . $ad_id;
			$result = $this->db->sql_query($sql);
			$ad = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);

			if (!$ad)
			{
				\trigger_error($this->language->lang('MARKETPLACE_AD_NOT_FOUND'));
			}

			if (!$this->can_edit_ad($ad))
			{
				\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
			}

			// Drafts belong to their author: nobody else may open or publish them.
			if ((int) $ad['ad_status'] === 5 && (int) $ad['user_id'] !== (int) $this->user->data['user_id'])
			{
				\trigger_error($this->language->lang('MARKETPLACE_AD_NOT_FOUND'));
			}
		}

		\add_form_key('mundophpbb_marketplace_post');

		$is_draft = $is_edit && $ad && (int) $ad['ad_status'] === 5;
		// "Save draft" is offered for new ads and for ads that are still drafts.
		$save_draft = $this->drafts_enabled() && $this->request->is_set_post('save_draft') && (!$is_edit || $is_draft);
		$publishing_draft = $is_draft && !$save_draft && $this->request->is_set_post('submit');
		$submit = $this->request->is_set_post('submit') || $save_draft;
		$errors = [];
		$image_gallery_updated = (bool) $this->request->variable('gallery_updated', 0);
		$ad_saved = (bool) $this->request->variable('ad_saved', 0);
		$quantity_enabled = $this->quantity_support_enabled();
		$show_city = $this->show_city_field();

		if ($submit)
		{
			if (!\check_form_key('mundophpbb_marketplace_post'))
			{
				$errors[] = $this->language->lang('FORM_INVALID');
			}

			$ad_title   = $this->request->variable('ad_title', '', true);
			$cat_id     = $this->request->variable('cat_id', 0);
			$ad_desc    = $this->request->variable('ad_desc', '', true);
			$ad_price   = $this->request->variable('ad_price', '', true);
			$ad_location= $this->request->variable('ad_location', '', true);
			$ad_city = $show_city ? $this->request->variable('ad_city', '', true) : '';
			$ad_region = $this->request->variable('ad_region', '', true);
			$ad_country = $this->request->variable('ad_country', '', true);
			$ad_postal_code = $this->request->variable('ad_postal_code', '', true);
			$ad_location_approx = (int) $this->request->variable('ad_location_approx', 0);
			$ad_latitude = $this->sanitize_coordinate($this->request->variable('ad_latitude', '', true), 90);
			$ad_longitude = $this->sanitize_coordinate($this->request->variable('ad_longitude', '', true), 180);
			$ad_conservation = $this->request->variable('ad_conservation', '', true);
			$ad_delivery_options = $this->sanitize_delivery_options($this->request->variable('ad_delivery_options', [0]));
			if ($ad_location === '')
			{
				$ad_location = $this->compose_location($ad_city, $ad_region, $ad_country);
			}
			$ad_phone   = $this->request->variable('ad_phone', '', true);
			$ad_paypal_email_raw = $this->request->variable('ad_paypal_email', '', true);
			$ad_paypal_email = $this->sanitize_paypal_email($ad_paypal_email_raw);
			if (!$this->paypal_purchase_enabled())
			{
				$ad_paypal_email_raw = '';
				$ad_paypal_email = '';
			}
			$contact_method = $this->request->variable('contact_method', 1);
			$ad_type = $this->sanitize_ad_type($this->request->variable('ad_type', 1));
			$ad_condition = $this->sanitize_ad_condition($this->request->variable('ad_condition', 0));
			$ad_quantity = $quantity_enabled ? $this->sanitize_quantity($this->request->variable('ad_quantity', 1)) : 1;
			$ad_price_type = $this->sanitize_price_type($this->request->variable('ad_price_type', 2));
			$ad_price_cents = in_array($ad_price_type, [3, 4], true) ? 0 : $this->parse_price_amount($ad_price);
			$selected_category = $cat_id > 0 ? $this->get_category($cat_id) : false;
			$matched_forbidden_terms = $this->find_forbidden_terms($ad_title . ' ' . $ad_desc);
			$duplicate_review = false;
			if ($selected_category && isset($selected_category['cat_allow_price']) && !(int) $selected_category['cat_allow_price'])
			{
				$ad_price = '';
				$ad_price_type = 4;
				$ad_price_cents = 0;
			}

			if (\utf8_clean_string($ad_title) === '')
			{
				$errors[] = $this->language->lang('MARKETPLACE_TITLE_REQUIRED');
			}
			if ($cat_id <= 0)
			{
				$errors[] = $this->language->lang('MARKETPLACE_CAT_REQUIRED');
			}
			else if (!$selected_category || empty($selected_category['cat_enabled']))
			{
				$errors[] = $this->language->lang('MARKETPLACE_CAT_NOT_FOUND');
			}
			if (\utf8_clean_string($ad_desc) === '')
			{
				$errors[] = $this->language->lang('MARKETPLACE_DESC_REQUIRED');
			}
			if (!empty($matched_forbidden_terms) && empty($this->config['marketplace_security_auto_flag_forbidden']))
			{
				$errors[] = $this->language->lang('MARKETPLACE_FORBIDDEN_TERMS_FOUND', implode(', ', $matched_forbidden_terms));
			}
			if (!empty($this->config['marketplace_enable_price']) && $ad_price_type === 1 && $ad_price_cents <= 0)
			{
				$errors[] = $this->language->lang('MARKETPLACE_PRICE_INVALID');
			}
			if (in_array($ad_price_type, [3, 4], true))
			{
				$ad_price = '';
			}

			if ($selected_category)
			{
				$this->validate_category_requirements($selected_category, $ad_type, $ad_price_type, $ad_price_cents, $ad_location, $ad_phone, $errors);
				$this->validate_custom_fields((int) $selected_category['cat_id'], $this->request->variable('custom_fields', [0 => ''], true), $errors);
			}

			if (in_array((int) $contact_method, [2, 3], true) && \utf8_clean_string($ad_phone) === '')
			{
				$errors[] = $this->language->lang('MARKETPLACE_WHATSAPP_REQUIRED');
			}

			if (trim((string) $ad_paypal_email_raw) !== '' && $ad_paypal_email === '')
			{
				$errors[] = $this->language->lang('MARKETPLACE_SELLER_PAYPAL_EMAIL_INVALID');
			}

			if ($save_draft)
			{
				// A draft only needs a title; everything else is checked when it is published.
				$keep = [$this->language->lang('FORM_INVALID'), $this->language->lang('MARKETPLACE_TITLE_REQUIRED')];
				$errors = array_values(array_intersect($errors, $keep));

				if (!$is_edit && $this->count_user_drafts((int) $this->user->data['user_id']) >= $this->drafts_max())
				{
					$errors[] = $this->language->lang('MARKETPLACE_DRAFTS_LIMIT', $this->drafts_max());
				}
			}

			// Check effective max ads for new ads (and for drafts being published).
			if (!$save_draft && (!$is_edit || $publishing_draft) && !$this->auth->acl_get('m_marketplace_edit'))
			{
				$effective_limit = $this->get_effective_ad_limit((int) $this->user->data['user_id']);
				// Paused ads keep their slot: pausing must not be a way around the limit.
				$sql = 'SELECT COUNT(*) as cnt FROM ' . $this->table_ads . ' WHERE user_id = ' . (int) $this->user->data['user_id'] . ' AND ad_status IN (0,1,6)';
				$result = $this->db->sql_query($sql);
				$count = (int) $this->db->sql_fetchfield('cnt');
				$this->db->sql_freeresult($result);

				if ($effective_limit > 0 && $count >= $effective_limit)
				{
					$errors[] = $this->language->lang('MARKETPLACE_MAX_ADS_REACHED', $effective_limit);
				}

				// New accounts: at most N ads published per hour.
				$wait_minutes = $this->get_new_account_wait_minutes();
				if ($wait_minutes > 0)
				{
					$errors[] = $this->language->lang('MARKETPLACE_NEWUSER_RATE_LIMIT', (int) $this->config['marketplace_newuser_ads_per_hour'], $wait_minutes);
				}

				// The same member publishing the same ad twice.
				$duplicate = $this->find_duplicate_ad((int) $this->user->data['user_id'], $ad_title, $is_edit ? (int) $ad_id : 0);
				if ($duplicate)
				{
					if ($this->duplicate_action() === 2)
					{
						$errors[] = $this->language->lang('MARKETPLACE_DUPLICATE_AD_BLOCKED', $this->get_ad_url((int) $duplicate['ad_id'], (string) $duplicate['ad_title']), $duplicate['ad_title']);
					}
					else
					{
						$duplicate_review = true;
					}
				}
			}
			$needs_review = !empty($matched_forbidden_terms) || $duplicate_review;

			$delete_image_ids = $is_edit ? $this->get_requested_image_ids('delete_images') : [];
			$main_image_id = $is_edit ? $this->request->variable('main_image_id', 0) : 0;
			$image_order_touched = $is_edit ? (bool) $this->request->variable('image_order_touched', 0) : false;
			$image_order_ids = ($is_edit && $image_order_touched) ? $this->get_requested_image_ids('image_order') : [];
			$uploaded_images = [];

			$can_upload_images = $this->config['marketplace_allow_images'] && (!$selected_category || !isset($selected_category['cat_allow_images']) || (int) $selected_category['cat_allow_images']);
			if ($can_upload_images)
			{
				$existing_count = $is_edit ? $this->get_image_count($ad_id) : 0;
				$delete_count = $is_edit ? $this->count_existing_images($ad_id, $delete_image_ids) : 0;
				$available_slots = max(0, (int) $this->config['marketplace_max_images'] - max(0, $existing_count - $delete_count));
				$uploaded_images = $this->handle_image_uploads($errors, $available_slots);
			}

			if (!empty($errors) && !empty($uploaded_images))
			{
				$this->cleanup_uploaded_images($uploaded_images);
			}

			if (empty($errors))
			{
				$now = time();
				$expires = $this->calculate_expiration_time($now, $cat_id);

				$data = [
					'cat_id'            => $cat_id,
					'ad_title'          => $ad_title,
					'ad_desc'           => $ad_desc,
					'ad_price'          => $ad_price,
					'ad_currency'       => $this->config['marketplace_currency_default'],
					'ad_location'       => $ad_location,
					'ad_city'           => $ad_city,
					'ad_region'         => $ad_region,
					'ad_country'        => $ad_country,
					'ad_postal_code'    => $ad_postal_code,
					'ad_location_approx'=> $ad_location_approx,
					'ad_latitude'       => $ad_latitude,
					'ad_longitude'      => $ad_longitude,
					'ad_conservation'   => $ad_conservation,
					'ad_delivery_options' => $ad_delivery_options,
					'ad_phone'          => $ad_phone,
				'ad_paypal_email'   => $ad_paypal_email,
					'ad_contact_method' => $contact_method,
					'ad_updated'        => $now,
				];

				// These fields were introduced in v1.2.0. Keep submit compatible
				// with databases that are recovering from a partial migration run.
				$package2_fields = [
					'ad_suspicious'  => $needs_review ? 1 : 0,
					'ad_price_type'  => $ad_price_type,
					'ad_price_cents' => $ad_price_cents,
					'ad_type'        => $ad_type,
					'ad_condition'   => $ad_condition,
					'ad_quantity'    => $ad_quantity,
				];
				foreach ($package2_fields as $column => $value)
				{
					if ($this->column_exists($this->table_ads, $column))
					{
						$data[$column] = $value;
					}
				}

				$data = $this->filter_existing_ad_columns($data);

				if ($is_edit)
				{
					$old_ad_snapshot = $ad;
					$ad_resubmitted_for_approval = false;
					$sql = 'UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', $data) . ' WHERE ad_id = ' . $ad_id;
					$this->db->sql_query($sql);
					$this->record_ad_edit_history($ad_id, $old_ad_snapshot, array_merge($old_ad_snapshot, $data));

					if ((int) $ad['user_id'] === (int) $this->user->data['user_id'] && ($this->config['marketplace_require_approval'] || !empty($selected_category['cat_require_approval']) || $needs_review) && (int) $ad['ad_status'] === 1 && !$this->auth->acl_get('m_marketplace_edit'))
					{
						$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ad_status = 0, ad_expires = 0 WHERE ad_id = ' . $ad_id);
						$ad_resubmitted_for_approval = true;
					}

					if ($publishing_draft)
					{
						$new_status = $this->publish_draft($ad_id, $cat_id, $selected_category, $needs_review, $ad_title, $now, $expires);
					}
					else if ($ad_resubmitted_for_approval)
					{
						$this->notify_admins_pending_ad($ad_id, $ad_title, (int) $this->user->data['user_id']);
					}
					else if (!$is_draft)
					{
						$this->record_price_change($old_ad_snapshot, array_merge($old_ad_snapshot, $data));
						$this->notify_price_drop($old_ad_snapshot, $data);
					}

					if ($this->config['marketplace_allow_images'])
					{
						foreach ($delete_image_ids as $image_id)
						{
							$this->delete_ad_image($ad_id, $image_id);
						}

						if ($main_image_id > 0)
						{
							$this->set_main_image($ad_id, $main_image_id);
						}

						if (!empty($image_order_ids))
						{
							$this->update_image_order($ad_id, $image_order_ids);
						}
					}
				}
				else
				{
					$new_status = ($this->config['marketplace_require_approval'] || !empty($selected_category['cat_require_approval']) || $needs_review) ? 0 : 1;
					if ($save_draft)
					{
						$new_status = 5;
					}
					$data = array_merge($data, [
						'user_id'            => $this->user->data['user_id'],
						'ad_status'          => $new_status,
						'ad_created'         => $now,
						'ad_expires'         => ($new_status === 1) ? $expires : 0,
						'ad_views'           => 0,
						'ad_sold_at'         => 0,
						'ad_expired_at'      => 0,
						'ad_last_renewed'    => 0,
						'ad_approved_at'     => ($new_status === 1) ? $now : 0,
						'ad_approved_by'     => ($new_status === 1) ? (int) $this->user->data['user_id'] : 0,
						'ad_hidden_at'       => 0,
						'ad_hidden_by'       => 0,
						'ad_hidden_reason'   => '',
						'ad_last_bumped'     => 0,
						'ad_featured_until'  => 0,
						'ad_featured_by'     => 0,
						'ad_boosted_until'   => 0,
						'ad_boosted_by'      => 0,
					]);

					// Fields introduced by later migrations may be NOT NULL on
					// existing boards running MySQL strict mode. Always provide
					// explicit values when the columns exist, so new ad creation
					// does not depend on database defaults for TEXT/TIMESTAMP fields.
					$later_ad_defaults = [
						'ad_refusal_reason' => '',
						'ad_removed_at'     => 0,
						'ad_removed_by'     => 0,
						'ad_contact_count'  => 0,
					];
					foreach ($later_ad_defaults as $column => $value)
					{
						if ($this->column_exists($this->table_ads, $column))
						{
							$data[$column] = $value;
						}
					}
					$sql = 'INSERT INTO ' . $this->table_ads . ' ' . $this->db->sql_build_array('INSERT', $data);
					$this->db->sql_query($sql);
					$ad_id = (int) $this->db->sql_nextid();
					if ($new_status === 1)
					{
						$this->notify_followers_new_ad($ad_id, (int) $this->user->data['user_id'], $ad_title);
					}
					else if ($new_status === 0)
					{
						$this->notify_admins_pending_ad($ad_id, $ad_title, (int) $this->user->data['user_id']);
					}
				}

				if ($ad_id)
				{
					$this->save_custom_field_values($ad_id, $cat_id, $this->request->variable('custom_fields', [0 => ''], true));
				}

				if (!empty($uploaded_images) && $ad_id)
				{
					$this->save_ad_images($ad_id, $uploaded_images, $is_edit);
				}

				if ($this->config['marketplace_allow_images'] && $ad_id)
				{
					$this->ensure_main_image($ad_id);
				}

				$image_action_performed = !empty($uploaded_images) || !empty($delete_image_ids) || $main_image_id > 0 || !empty($image_order_ids);

				if ($image_action_performed && $ad_id)
				{
					// Keep the user on the ad form after image uploads/changes, but force a fresh
					// reload with a visible confirmation so they do not need to refresh manually
					// or press the publish/update button a second time to see the saved images.
					\redirect($this->helper->route('mundophpbb_marketplace_edit', [
						'ad_id' => $ad_id,
						'gallery_updated' => 1,
						'ad_saved' => $is_edit ? 0 : 1,
						'_mp' => time(),
					]));
				}

				if ($save_draft)
				{
					$edit_url = $this->helper->route('mundophpbb_marketplace_edit', ['ad_id' => $ad_id]);
					\meta_refresh(3, $edit_url);
					\trigger_error($this->language->lang('MARKETPLACE_DRAFT_SAVED') . '<br /><br />'
						. $this->language->lang('MARKETPLACE_DRAFT_CONTINUE', '<a href="' . $edit_url . '">', '</a>') . '<br />'
						. $this->language->lang('MARKETPLACE_DRAFT_MY_DRAFTS', '<a href="' . \append_sid("{$this->root_path}ucp.{$this->php_ext}", 'i=-mundophpbb-marketplace-ucp-main_module&amp;mode=ads') . '">', '</a>'));
				}

				$redirect = $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => $ad_id]);
				$pending_after_save = (!empty($ad_resubmitted_for_approval) || (isset($new_status) && (int) $new_status === 0));
				$success_msg = $pending_after_save ? 'MARKETPLACE_AD_POSTED_PENDING' : ($is_edit ? 'MARKETPLACE_AD_UPDATED' : 'MARKETPLACE_AD_POSTED');

				\meta_refresh(3, $redirect);
				\trigger_error($this->language->lang($success_msg) . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			}
		}

		if ($submit && !empty($errors))
		{
			$ad = array_merge($ad ?: [], [
				'ad_title'        => $this->request->variable('ad_title', '', true),
				'cat_id'          => $this->request->variable('cat_id', 0),
				'ad_desc'         => $this->request->variable('ad_desc', '', true),
				'ad_price'        => $this->request->variable('ad_price', '', true),
				'ad_price_type'   => $this->sanitize_price_type($this->request->variable('ad_price_type', 2)),
				'ad_type'         => $this->sanitize_ad_type($this->request->variable('ad_type', 1)),
				'ad_condition'    => $this->sanitize_ad_condition($this->request->variable('ad_condition', 0)),
				'ad_quantity'     => $quantity_enabled ? $this->sanitize_quantity($this->request->variable('ad_quantity', 1)) : 1,
				'ad_location'     => $this->request->variable('ad_location', '', true),
				'ad_city'         => $show_city ? $this->request->variable('ad_city', '', true) : '',
				'ad_region'       => $this->request->variable('ad_region', '', true),
				'ad_country'      => $this->request->variable('ad_country', '', true),
				'ad_postal_code'  => $this->request->variable('ad_postal_code', '', true),
				'ad_location_approx' => (int) $this->request->variable('ad_location_approx', 0),
				'ad_latitude'     => $this->request->variable('ad_latitude', '', true),
				'ad_longitude'    => $this->request->variable('ad_longitude', '', true),
				'ad_conservation' => $this->request->variable('ad_conservation', '', true),
				'ad_delivery_options' => $this->sanitize_delivery_options($this->request->variable('ad_delivery_options', [0])),
				'ad_phone'        => $this->request->variable('ad_phone', '', true),
				'ad_paypal_email' => $this->sanitize_paypal_email($this->request->variable('ad_paypal_email', '', true)),
				'ad_contact_method' => $this->request->variable('contact_method', 1),
			]);
		}

		// Reuse only listing content; publishing still follows the normal validation path.
		$copy_id = (!$is_edit && !$submit) ? $this->request->variable('copy_from', 0) : 0;
		if ($copy_id > 0)
		{
			$result = $this->db->sql_query('SELECT ad_title, ad_desc, cat_id, ad_type, ad_condition, ad_price, ad_price_type FROM ' . $this->table_ads . ' WHERE ad_id = ' . (int) $copy_id . ' AND user_id = ' . (int) $this->user->data['user_id'] . ' AND ad_status <> 4');
			$source = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
			if (!$source)
			{
				\trigger_error($this->language->lang('MARKETPLACE_AD_NOT_FOUND'));
			}
			$ad = $source;
		}

		$ad = array_merge([
			'ad_title'          => '',
			'cat_id'            => 0,
			'ad_desc'           => '',
			'ad_price'          => '',
			'ad_price_type'     => 2,
			'ad_type'           => 1,
			'ad_condition'      => 0,
			'ad_quantity'       => 1,
			'ad_location'       => '',
			'ad_city'           => '',
			'ad_region'         => '',
			'ad_country'        => '',
			'ad_postal_code'    => '',
			'ad_location_approx'=> 0,
			'ad_latitude'       => '',
			'ad_longitude'      => '',
			'ad_conservation'   => '',
			'ad_delivery_options' => '',
			'ad_phone'          => '',
			'ad_paypal_email'   => '',
			'ad_contact_method' => 1,
		], $ad ?: []);
		$ad['AD_PRICE_DISPLAY'] = $this->format_price($ad);
		$ad['AD_PREVIEW_PRICE_DISPLAY'] = $ad['AD_PRICE_DISPLAY'];
		if (trim((string) $ad['ad_price']) === '' && (!isset($ad['ad_price_cents']) || (int) $ad['ad_price_cents'] <= 0))
		{
			$ad['AD_PREVIEW_PRICE_DISPLAY'] = (isset($this->config['marketplace_currency_default']) ? (string) $this->config['marketplace_currency_default'] : 'R$') . ' 0,00';
		}

		$categories = $this->get_categories(true);
		$current_images = $is_edit ? $this->get_ad_images($ad_id) : [];
		$available_slots = (int) $this->config['marketplace_max_images'];
		if ($is_edit)
		{
			$available_slots = max(0, (int) $this->config['marketplace_max_images'] - $this->get_image_count($ad_id));
		}

		$custom_field_values = $submit ? $this->request->variable('custom_fields', [0 => ''], true) : ($is_edit ? $this->get_ad_custom_field_values($ad_id) : []);
		$category_field_groups = $this->get_category_field_groups((int) $ad['cat_id'], $custom_field_values);

		$this->template->assign_vars([
			'S_COPY_MODE'     => $copy_id > 0,
			'S_POST_MODE'     => true,
			'S_EDIT_MODE'     => $is_edit,
			'S_IS_DRAFT'      => $is_draft,
			'S_CAN_SAVE_DRAFT' => $this->drafts_enabled() && (!$is_edit || $is_draft),
			'AD'              => $ad,
			'ERRORS'          => $errors,
			'CATEGORIES'      => $categories,
			'CURRENT_IMAGES'  => $current_images,
			'S_IMAGE_GALLERY_UPDATED' => $image_gallery_updated,
			'S_AD_SAVED'      => $ad_saved,
			'U_VIEW_AD'       => $is_edit ? $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => $ad_id]) : '',
			'MAX_IMAGES'      => (int) $this->config['marketplace_max_images'],
			'IMAGE_SLOTS_LEFT'=> $available_slots,
			'S_ALLOW_IMAGES'  => (bool) $this->config['marketplace_allow_images'] && $this->category_allows_images((int) $ad['cat_id']),
			'S_ENABLE_PRICE'  => (bool) $this->config['marketplace_enable_price'],
			'S_REQUIRE_APPROVAL' => (bool) $this->config['marketplace_require_approval'],
			'S_QUANTITY_ENABLED' => $quantity_enabled,
			'S_SHOW_CITY' => $show_city,
			'S_PAYPAL_PURCHASE_ENABLED' => $this->paypal_purchase_enabled(),
			'S_LOCATION_PRESETS_ENABLED' => $this->location_presets_enabled(),
			'S_COUNTRY_DEPENDS_REGION' => $this->country_depends_region(),
			'MARKETPLACE_CURRENCY_DEFAULT' => isset($this->config['marketplace_currency_default']) ? (string) $this->config['marketplace_currency_default'] : 'R$',
			'AD_TYPE_OPTIONS' => $this->get_ad_type_options((int) $ad['ad_type'], false),
			'AD_CONDITION_OPTIONS' => $this->get_ad_condition_options((int) $ad['ad_condition'], false),
			'PRICE_TYPE_OPTIONS' => $this->get_price_type_options((int) $ad['ad_price_type']),
			'DELIVERY_OPTIONS' => $this->get_delivery_options(isset($ad['ad_delivery_options']) ? $ad['ad_delivery_options'] : ''),
			'LOCATION_OPTIONS' => $this->get_marketplace_location_options(isset($ad['ad_location']) ? $ad['ad_location'] : '', true),
			'REGION_OPTIONS' => $this->get_marketplace_region_options(isset($ad['ad_region']) ? $ad['ad_region'] : '', true),
			'COUNTRY_OPTIONS' => $this->get_marketplace_country_options(isset($ad['ad_country']) ? $ad['ad_country'] : '', isset($ad['ad_region']) ? $ad['ad_region'] : ''),
			'CATEGORY_FIELD_GROUPS' => $category_field_groups,
			'U_BACK'          => $is_edit ? $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => $ad_id]) : $this->helper->route('mundophpbb_marketplace_index'),
			'U_ACTION'        => $is_edit ? $this->helper->route('mundophpbb_marketplace_edit', ['ad_id' => $ad_id]) : $this->helper->route('mundophpbb_marketplace_post'),
		]);

		$page_title = $is_edit ? $this->language->lang('MARKETPLACE_EDIT_AD') : $this->language->lang('MARKETPLACE_POST_AD');
		return $this->helper->render('@mundophpbb_marketplace/marketplace_post.html', $page_title);
	}

	/**
	 * Delete own ad or moderator delete.
	 */
	public function delete($ad_id)
	{
		$this->language->add_lang('common', 'mundophpbb/marketplace');

		$ad_id = (int) $ad_id;

		$sql = 'SELECT * FROM ' . $this->table_ads . ' WHERE ad_id = ' . $ad_id;
		$result = $this->db->sql_query($sql);
		$ad = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$ad)
		{
			\trigger_error($this->language->lang('MARKETPLACE_AD_NOT_FOUND'));
		}

		if (!$this->can_delete_ad($ad))
		{
			\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
		}

		// A seller cannot delete a listing in the middle of a sale (approved or awaiting payment).
		// Moderators can, for example to remove fraud; open purchases are then closed below.
		if (!$this->auth->acl_get('m_marketplace_delete') && $this->ad_has_active_sale($ad_id))
		{
			\trigger_error($this->language->lang('MARKETPLACE_DELETE_BLOCKED_PURCHASES'));
		}

		if (!\confirm_box(true))
		{
			$s_hidden_fields = \build_hidden_fields([
				'ad_id' => $ad_id,
			]);
			\confirm_box(false, $this->language->lang('MARKETPLACE_CONFIRM_DELETE'), $s_hidden_fields);
			return;
		}

		// Recheck after confirmation: a purchase may have been approved meanwhile.
		if (!$this->auth->acl_get('m_marketplace_delete') && $this->ad_has_active_sale($ad_id))
		{
			\trigger_error($this->language->lang('MARKETPLACE_DELETE_BLOCKED_PURCHASES'));
		}

		$this->close_purchases_for_unavailable_ad($ad);
		$this->delete_ad_images($ad_id);
		// Favorites, comparisons, field values, history, views, alert hits, notifications, reports.
		(new \mundophpbb\marketplace\service\ad_cleanup($this->db, $this->schema, $this->table_ads))->delete_related($ad_id);
		$this->db->sql_query('DELETE FROM ' . $this->table_ads . ' WHERE ad_id = ' . $ad_id);

		$redirect = $this->helper->route('mundophpbb_marketplace_index');
		\meta_refresh(2, $redirect);
		\trigger_error($this->language->lang('MARKETPLACE_AD_DELETED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
	}

	// ----------------- Helper methods -----------------

	private function base_assigns()
	{
		$this->template->assign_vars([
			'U_MARKETPLACE' => $this->helper->route('mundophpbb_marketplace_index'),
			'S_MARKETPLACE_ENABLED' => (bool) $this->config['marketplace_enabled'],
		]);
	}

	private function quantity_support_enabled()
	{
		return !isset($this->config['marketplace_quantity_support']) || !empty($this->config['marketplace_quantity_support']);
	}

	private function show_city_field()
	{
		return !isset($this->config['marketplace_show_city']) || !empty($this->config['marketplace_show_city']);
	}

	private function location_presets_enabled()
	{
		return !empty($this->config['marketplace_location_presets_enabled']) && $this->db_tools_table_exists($this->table_locations);
	}

	private function country_depends_region()
	{
		return !isset($this->config['marketplace_location_country_depends_region']) || !empty($this->config['marketplace_location_country_depends_region']);
	}

	private function paypal_purchase_enabled()
	{
		return !empty($this->config['marketplace_direct_purchase_enabled']) && !empty($this->config['marketplace_paypal_enabled']) && (!isset($this->config['marketplace_gateway_paypal_enabled']) || !empty($this->config['marketplace_gateway_paypal_enabled']));
	}

	private function paypal_gateway_available()
	{
		return !empty($this->config['marketplace_paypal_enabled']) && (!isset($this->config['marketplace_gateway_paypal_enabled']) || !empty($this->config['marketplace_gateway_paypal_enabled'])) && $this->get_paypal_business_account() !== '';
	}

	private function ensure_marketplace_available()
	{
		if (!$this->config['marketplace_enabled'])
		{
			\trigger_error($this->language->lang('MARKETPLACE_DISABLED'));
		}

		if (!$this->can_view_marketplace())
		{
			\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
		}
	}

	private function can_view_marketplace()
	{
		return $this->auth->acl_get('u_marketplace_view') || $this->auth->acl_get('m_marketplace_edit') || $this->auth->acl_get('m_marketplace_approve') || $this->auth->acl_get('m_marketplace_delete') || $this->auth->acl_get('m_marketplace_feature') || $this->auth->acl_get('m_marketplace_reports');
	}

	private function active_ads_where($alias = 'a')
	{
		$now = time();
		$prefix = $alias !== '' ? $alias . '.' : '';
		return '(' . $prefix . 'ad_status = 1 AND (' . $prefix . 'ad_expires = 0 OR ' . $prefix . 'ad_expires >= ' . (int) $now . '))';
	}

	private function sold_ads_where($alias = 'a')
	{
		if (empty($this->config['marketplace_show_sold_ads']))
		{
			return '(1 = 0)';
		}

		$prefix = $alias !== '' ? $alias . '.' : '';
		$where = '(' . $prefix . 'ad_status = 2';
		$sold_days = isset($this->config['marketplace_sold_visible_days']) ? (int) $this->config['marketplace_sold_visible_days'] : 15;
		if ($sold_days > 0)
		{
			$cutoff = time() - ($sold_days * 86400);
			$where .= ' AND (' . $prefix . 'ad_sold_at = 0 OR ' . $prefix . 'ad_sold_at >= ' . (int) $cutoff . ')';
		}
		$where .= ')';

		return $where;
	}

	private function public_ads_where($alias = 'a')
	{
		return '(' . $this->active_ads_where($alias) . ' OR ' . $this->sold_ads_where($alias) . ')';
	}

	private function is_publicly_visible_ad($ad)
	{
		$status = isset($ad['ad_status']) ? (int) $ad['ad_status'] : -1;
		$expires = isset($ad['ad_expires']) ? (int) $ad['ad_expires'] : 0;
		if ($status === 1 && ($expires === 0 || $expires >= time()))
		{
			return true;
		}

		if ($status === 2 && !empty($this->config['marketplace_show_sold_ads']))
		{
			$sold_days = isset($this->config['marketplace_sold_visible_days']) ? (int) $this->config['marketplace_sold_visible_days'] : 15;
			$sold_at = isset($ad['ad_sold_at']) ? (int) $ad['ad_sold_at'] : 0;
			return $sold_days <= 0 || $sold_at === 0 || $sold_at >= (time() - ($sold_days * 86400));
		}

		return false;
	}

	private function get_listing_filters($forced_cat_id = 0)
	{
		$q = trim($this->request->variable('q', '', true));
		$location = trim($this->request->variable('location', '', true));
		$city = $this->show_city_field() ? trim($this->request->variable('city', '', true)) : '';
		$region = trim($this->request->variable('region', '', true));
		$country = trim($this->request->variable('country', '', true));
		$distance = max(0, min(1000, (int) $this->request->variable('distance', 0)));
		$lat_raw = trim($this->request->variable('lat', '', true));
		$lng_raw = trim($this->request->variable('lng', '', true));
		$lat = is_numeric($lat_raw) ? (float) $lat_raw : 0.0;
		$lng = is_numeric($lng_raw) ? (float) $lng_raw : 0.0;
		$price_min_raw = trim($this->request->variable('price_min', '', true));
		$price_max_raw = trim($this->request->variable('price_max', '', true));
		$sort = $this->request->variable('sort', '');
		$status = $this->request->variable('status', !empty($this->config['marketplace_show_sold_ads']) ? 'all' : 'active');

		// No explicit order (the default option posts an empty value): a text search is
		// ordered by relevance, everything else by most recent.
		$allowed_sorts = ['recent', 'updated', 'price_asc', 'price_desc', 'views', 'relevance'];
		if (!in_array($sort, $allowed_sorts, true))
		{
			$sort = $q !== '' ? 'relevance' : 'recent';
		}
		if ($sort === 'relevance' && $q === '')
		{
			$sort = 'recent';
		}

		$allowed_statuses = ['active', 'sold', 'all'];
		if (!in_array($status, $allowed_statuses, true))
		{
			$status = !empty($this->config['marketplace_show_sold_ads']) ? 'all' : 'active';
		}
		if ($status !== 'active' && empty($this->config['marketplace_show_sold_ads']))
		{
			$status = 'active';
		}

		$cat_id = (int) $forced_cat_id;
		if ($cat_id <= 0)
		{
			$cat_id = $this->request->variable('cat_id', 0);
		}

		$price_min = $this->parse_price_amount($price_min_raw);
		$price_max = $this->parse_price_amount($price_max_raw);
		if ($price_min > 0 && $price_max > 0 && $price_min > $price_max)
		{
			$tmp = $price_min;
			$price_min = $price_max;
			$price_max = $tmp;
		}

		return [
			'q'             => $q,
			'cat_id'        => max(0, (int) $cat_id),
			'location'      => $location,
			'city'          => $city,
			'region'        => $region,
			'country'       => $country,
			'distance'      => $distance,
			'lat_raw'       => $lat_raw,
			'lng_raw'       => $lng_raw,
			'lat'           => $lat,
			'lng'           => $lng,
			'price_min_raw' => $price_min_raw,
			'price_max_raw' => $price_max_raw,
			'price_min'     => $price_min,
			'price_max'     => $price_max,
			'ad_type'       => $this->sanitize_filter_ad_type($this->request->variable('ad_type', 0)),
			'ad_condition'  => $this->sanitize_filter_ad_condition($this->request->variable('ad_condition', -1)),
			'with_image'    => (int) $this->request->variable('with_image', 0) ? 1 : 0,
			'status'        => $status,
			'sort'          => $sort,
		];
	}

	/**
	 * Saved searches are available when enabled, the table exists and the member is logged in.
	 */
	private function saved_searches_available()
	{
		return !empty($this->config['marketplace_saved_search_enabled'])
			&& (int) $this->user->data['user_id'] !== ANONYMOUS
			&& empty($this->user->data['is_bot'])
			&& $this->db_tools_table_exists($this->table_saved_searches);
	}

	/**
	 * "Save this search" button on the listing.
	 *
	 * @param array $filters Current listing filters
	 * @return void
	 */
	private function assign_save_search_form(array $filters)
	{
		if (!$this->saved_searches_available() || !$this->search_filter->has_criteria($filters))
		{
			return;
		}

		$params = $this->search_filter->to_params($filters);
		$fields = [];
		foreach ($params as $key => $value)
		{
			$fields[] = ['NAME' => $key, 'VALUE' => $value];
		}

		$sql = 'SELECT search_id
			FROM ' . $this->table_saved_searches . '
			WHERE user_id = ' . (int) $this->user->data['user_id'] . "
				AND search_fingerprint = '" . $this->db->sql_escape($this->search_filter->fingerprint($params)) . "'";
		$result = $this->db->sql_query_limit($sql, 1);
		$already_saved = (bool) $this->db->sql_fetchfield('search_id');
		$this->db->sql_freeresult($result);

		\add_form_key('mundophpbb_marketplace_search', '_SAVE_SEARCH');

		$this->template->assign_vars([
			'S_CAN_SAVE_SEARCH' => true,
			'S_SEARCH_ALREADY_SAVED' => $already_saved,
			'SAVE_SEARCH_FIELDS' => $fields,
			'SAVE_SEARCH_SUMMARY' => $this->search_filter->describe($filters),
			'U_SAVE_SEARCH' => $this->helper->route('mundophpbb_marketplace_search_save'),
			'U_UCP_SEARCHES' => $this->get_ucp_searches_url(),
		]);
	}

	private function get_ucp_searches_url()
	{
		return \append_sid("{$this->root_path}ucp.{$this->php_ext}", 'i=-mundophpbb-marketplace-ucp-main_module&amp;mode=searches');
	}

	/**
	 * POST /marketplace/searches/save — store the current filters as an alert.
	 */
	public function save_search()
	{
		$this->language->add_lang('common', 'mundophpbb/marketplace');
		$this->ensure_marketplace_available();

		if ((int) $this->user->data['user_id'] === ANONYMOUS)
		{
			\login_box('', $this->language->lang('LOGIN_REQUIRED'));
		}
		if (!$this->saved_searches_available())
		{
			\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
		}
		if (!\check_form_key('mundophpbb_marketplace_search'))
		{
			\trigger_error($this->language->lang('FORM_INVALID'), E_USER_WARNING);
		}

		$raw = [];
		foreach (\mundophpbb\marketplace\service\search_filter::SAVED_KEYS as $key)
		{
			if (in_array($key, ['cat_id', 'distance', 'ad_type', 'with_image'], true))
			{
				$raw[$key] = $this->request->variable($key, 0);
			}
			else if ($key === 'ad_condition')
			{
				$raw[$key] = $this->request->variable($key, -1);
			}
			else
			{
				$raw[$key] = $this->request->variable($key, '', true);
			}
		}
		if (!$this->show_city_field())
		{
			$raw['city'] = '';
		}

		$filters = $this->search_filter->from_params($raw);
		$params = $this->search_filter->to_params($filters);
		$listing_url = $this->append_url_params($this->helper->route('mundophpbb_marketplace_index'), $params);
		$ucp_url = $this->get_ucp_searches_url();
		$links = '<br /><br />' . $this->language->lang('MARKETPLACE_SAVED_SEARCH_MANAGE_LINK', '<a href="' . $ucp_url . '">', '</a>')
			. '<br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $listing_url . '">', '</a>');

		if (!$this->search_filter->has_criteria($filters))
		{
			\trigger_error($this->language->lang('MARKETPLACE_SAVED_SEARCH_NEED_FILTER') . $links, E_USER_WARNING);
		}

		$user_id = (int) $this->user->data['user_id'];
		$fingerprint = $this->search_filter->fingerprint($params);

		$result = $this->db->sql_query_limit('SELECT search_id FROM ' . $this->table_saved_searches . ' WHERE user_id = ' . $user_id . " AND search_fingerprint = '" . $this->db->sql_escape($fingerprint) . "'", 1);
		$existing = (int) $this->db->sql_fetchfield('search_id');
		$this->db->sql_freeresult($result);
		if ($existing)
		{
			\trigger_error($this->language->lang('MARKETPLACE_SAVED_SEARCH_EXISTS') . $links);
		}

		$max = max(1, (int) (isset($this->config['marketplace_saved_search_max']) ? $this->config['marketplace_saved_search_max'] : 10));
		$result = $this->db->sql_query('SELECT COUNT(search_id) AS total FROM ' . $this->table_saved_searches . ' WHERE user_id = ' . $user_id);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);
		if ($total >= $max)
		{
			\trigger_error($this->language->lang('MARKETPLACE_SAVED_SEARCH_LIMIT', $max) . $links, E_USER_WARNING);
		}

		// Default name: the readable summary, trimmed so it fits the column once escaped.
		$name = html_entity_decode($this->search_filter->describe($filters), ENT_QUOTES, 'UTF-8');
		$name = function_exists('utf8_substr') ? utf8_substr($name, 0, 80) : mb_substr($name, 0, 80);
		$now = time();

		$this->db->sql_query('INSERT INTO ' . $this->table_saved_searches . ' ' . $this->db->sql_build_array('INSERT', [
			'user_id'            => $user_id,
			'search_name'        => htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
			'search_params'      => (string) json_encode($params, JSON_UNESCAPED_UNICODE),
			'search_fingerprint' => $fingerprint,
			'search_frequency'   => 1,
			'search_email'       => !empty($this->config['marketplace_saved_search_email']) ? 1 : 0,
			'search_active'      => 1,
			'search_created'     => $now,
			// Only ads published from now on trigger alerts.
			'search_last_run'    => $now,
			'search_last_sent'   => 0,
			'search_total_sent'  => 0,
		]));

		\meta_refresh(3, $listing_url);
		\trigger_error($this->language->lang('MARKETPLACE_SAVED_SEARCH_SAVED') . $links);
	}

	/**
	 * Lowest and highest asking price among the listings that match the current
	 * filters, ignoring the price filter itself, for the price range slider.
	 *
	 * Values are whole currency units (floor / ceil). Returns an empty array when
	 * prices are off or there are fewer than two distinct prices to choose between.
	 *
	 * @param array $filters Listing filters from get_listing_filters()
	 * @return array{MIN?: int, MAX?: int, CURRENCY?: string}
	 */
	private function get_listing_price_bounds(array $filters)
	{
		if (empty($this->config['marketplace_enable_price']) || !$this->column_exists($this->table_ads, 'ad_price_cents'))
		{
			return [];
		}

		$filters['price_min'] = 0;
		$filters['price_max'] = 0;
		$sql = 'SELECT MIN(a.ad_price_cents) AS price_low, MAX(a.ad_price_cents) AS price_high
			FROM ' . $this->table_ads . ' a
			WHERE ' . $this->build_listing_where($filters) . '
				AND a.ad_price_cents > 0';
		$result = $this->db->sql_query($sql);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		$low = $row ? (int) floor(((int) $row['price_low']) / 100) : 0;
		$high = $row ? (int) ceil(((int) $row['price_high']) / 100) : 0;
		if ($high <= 0 || $high - $low < 2)
		{
			return [];
		}

		return [
			'MIN'      => $low,
			'MAX'      => $high,
			'CURRENCY' => isset($this->config['marketplace_currency_default']) ? (string) $this->config['marketplace_currency_default'] : 'R$',
		];
	}

	private function build_listing_where($filters)
	{
		$where = [];

		switch ($filters['status'])
		{
			case 'sold':
				$where[] = $this->sold_ads_where('a');
			break;

			case 'all':
				$where[] = $this->public_ads_where('a');
			break;

			case 'active':
			default:
				$where[] = $this->active_ads_where('a');
			break;
		}

		// Criteria are shared with saved-search alerts (service/search_filter.php).
		$where = array_merge($where, $this->search_filter->build_conditions($filters, 'a'));

		return implode(' AND ', $where);
	}

	private function sql_like_contains($column, $text)
	{
		return $column . ' ' . $this->db->sql_like_expression($this->db->get_any_char() . $this->db->sql_escape($text) . $this->db->get_any_char());
	}

	private function get_listing_order_by($sort, $q = '')
	{
		$now = (int) time();
		$order_prefix = '';

		if ((!isset($this->config['marketplace_allow_featured']) || !empty($this->config['marketplace_allow_featured'])) && $this->column_exists($this->table_ads, 'ad_featured_until'))
		{
			$order_prefix .= 'CASE WHEN a.ad_featured_until >= ' . $now . ' THEN 1 ELSE 0 END DESC, ';
		}

		if ((!isset($this->config['marketplace_allow_boosted']) || !empty($this->config['marketplace_allow_boosted'])) && $this->column_exists($this->table_ads, 'ad_boosted_until'))
		{
			$order_prefix .= 'CASE WHEN a.ad_boosted_until >= ' . $now . ' THEN 1 ELSE 0 END DESC, ';
		}

		$bumped = $this->column_exists($this->table_ads, 'ad_last_bumped')
			? 'CASE WHEN a.ad_last_bumped > a.ad_created THEN a.ad_last_bumped ELSE a.ad_created END DESC'
			: 'a.ad_created DESC';

		switch ($sort)
		{
			case 'updated':
				return $order_prefix . 'a.ad_updated DESC, ' . $bumped;
			case 'price_asc':
				return $this->column_exists($this->table_ads, 'ad_price_cents') ? $order_prefix . 'a.ad_price_cents ASC, ' . $bumped : $order_prefix . $bumped;
			case 'price_desc':
				return $this->column_exists($this->table_ads, 'ad_price_cents') ? $order_prefix . 'a.ad_price_cents DESC, ' . $bumped : $order_prefix . $bumped;
			case 'views':
				return $order_prefix . 'a.ad_views DESC, ' . $bumped;
			case 'relevance':
				$score = $this->search_filter->relevance_expression($q, 'a');
				return $score !== '' ? $order_prefix . $score . ' DESC, ' . $bumped : $order_prefix . $bumped;
			case 'recent':
			default:
				return $order_prefix . $bumped;
		}
	}



	private function is_marketplace_verified_seller($user_id)
	{
		$sql = 'SELECT verified_seller FROM ' . $this->table_user_security . ' WHERE user_id = ' . (int) $user_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$verified = (int) $this->db->sql_fetchfield('verified_seller');
		$this->db->sql_freeresult($result);
		return $verified === 1;
	}

	private function is_user_publish_blocked($user_id)
	{
		if (!$this->column_exists($this->table_ads, 'ad_suspicious'))
		{
			return false;
		}
		$sql = 'SELECT seller_suspended, publish_blocked FROM ' . $this->table_user_security . ' WHERE user_id = ' . (int) $user_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return $row && (!empty($row['seller_suspended']) || !empty($row['publish_blocked']));
	}

	private function find_forbidden_terms($text)
	{
		$matches = [];
		$text_clean = utf8_strtolower((string) $text);
		$sql = 'SELECT term_text FROM ' . $this->table_forbidden_terms . ' WHERE term_enabled = 1';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$term = trim((string) $row['term_text']);
			if ($term !== '' && strpos($text_clean, utf8_strtolower($term)) !== false)
			{
				$matches[] = $term;
			}
		}
		$this->db->sql_freeresult($result);
		return array_values(array_unique($matches));
	}

	private function get_effective_ad_limit($user_id)
	{
		$limit = isset($this->config['marketplace_max_ads_per_user']) ? (int) $this->config['marketplace_max_ads_per_user'] : 10;

		$sql = 'SELECT max_ads FROM ' . $this->table_user_limits . ' WHERE user_id = ' . (int) $user_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$user_limit = $this->db->sql_fetchfield('max_ads');
		$this->db->sql_freeresult($result);
		if ($user_limit !== false && $user_limit !== null)
		{
			return (int) $user_limit;
		}

		$sql = 'SELECT MIN(l.max_ads) AS max_ads
			FROM ' . USER_GROUP_TABLE . ' ug
			INNER JOIN ' . $this->table_group_limits . ' l ON l.group_id = ug.group_id
			WHERE ug.user_id = ' . (int) $user_id . '
				AND ug.user_pending = 0';
		$result = $this->db->sql_query($sql);
		$group_limit = $this->db->sql_fetchfield('max_ads');
		$this->db->sql_freeresult($result);
		if ($group_limit !== false && $group_limit !== null)
		{
			return (int) $group_limit;
		}

		return $limit;
	}

	private function record_ad_edit_history($ad_id, array $old_ad, array $new_ad)
	{
		if (!$this->column_exists($this->table_ads, 'ad_suspicious'))
		{
			return;
		}
		$fields = ['ad_title', 'ad_desc', 'ad_price', 'ad_location', 'ad_phone', 'ad_quantity', 'cat_id', 'ad_type', 'ad_condition'];
		$changes = [];
		foreach ($fields as $field)
		{
			$old = isset($old_ad[$field]) ? (string) $old_ad[$field] : '';
			$new = isset($new_ad[$field]) ? (string) $new_ad[$field] : '';
			if ($old !== $new)
			{
				$changes[] = $field;
			}
		}
		if (empty($changes))
		{
			return;
		}
		$sql_ary = [
			'ad_id' => (int) $ad_id,
			'user_id' => (int) $this->user->data['user_id'],
			'edit_time' => time(),
			'edit_summary' => implode(', ', $changes),
			'old_data' => json_encode(array_intersect_key($old_ad, array_flip($fields))),
			'new_data' => json_encode(array_intersect_key($new_ad, array_flip($fields))),
		];
		$this->db->sql_query('INSERT INTO ' . $this->table_ad_edit_history . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
	}


	private function column_exists($table, $column)
	{
		if ($this->schema)
		{
			return $this->schema->column_exists($table, $column);
		}

		$key = $table . '.' . $column;
		if (!isset($this->column_exists_cache[$key]))
		{
			$this->db->sql_return_on_error(true);
			$result = $this->db->sql_query_limit('SELECT ' . $column . ' FROM ' . $table, 1);
			$this->db->sql_return_on_error(false);
			$this->column_exists_cache[$key] = (bool) $result;
			if ($result)
			{
				$this->db->sql_freeresult($result);
			}
		}

		return $this->column_exists_cache[$key];
	}


	private function filter_existing_ad_columns(array $sql_ary)
	{
		foreach (array_keys($sql_ary) as $column)
		{
			if (!$this->column_exists($this->table_ads, $column))
			{
				unset($sql_ary[$column]);
			}
		}

		return $sql_ary;
	}

	/**
	 * Clickable filters for the listing (categories with counts, type, condition), the
	 * "active filter" chips with their remove links and the hidden fields of the sort form.
	 */
	private function assign_listing_facets(array $filters, array $categories)
	{
		$index_url = $this->helper->route('mundophpbb_marketplace_index');
		$current = $this->get_filter_url_params($filters);
		unset($current['sort']);
		$sort_param = $this->get_filter_url_params($filters);
		$sort_value = isset($sort_param['sort']) ? $sort_param['sort'] : null;

		// URL of the listing with some parameters changed (null removes one).
		$url = function (array $changes, $keep_sort = true) use ($index_url, $current, $sort_value) {
			$params = $current;
			if ($keep_sort && $sort_value !== null)
			{
				$params['sort'] = $sort_value;
			}
			foreach ($changes as $key => $value)
			{
				if ($value === null)
				{
					unset($params[$key]);
				}
				else
				{
					$params[$key] = $value;
				}
			}
			return $this->append_url_params($index_url, $params);
		};

		// Active ads per category, one grouped query.
		$counts = [];
		$result = $this->db->sql_query('SELECT a.cat_id, COUNT(a.ad_id) AS total FROM ' . $this->table_ads . ' a WHERE ' . $this->active_ads_where('a') . ' GROUP BY a.cat_id');
		while ($row = $this->db->sql_fetchrow($result))
		{
			$counts[(int) $row['cat_id']] = (int) $row['total'];
		}
		$this->db->sql_freeresult($result);

		$category_facets = [];
		$active_cat_name = '';
		foreach ($categories as $cat)
		{
			$id = (int) $cat['cat_id'];
			$is_active = (int) $filters['cat_id'] === $id;
			if ($is_active)
			{
				$active_cat_name = $cat['cat_name'];
			}
			$category_facets[] = [
				'LABEL'    => $cat['cat_name'],
				'COUNT'    => isset($counts[$id]) ? $counts[$id] : 0,
				'U_SELECT' => $url(['cat_id' => $id, 'start' => null]),
				'S_ACTIVE' => $is_active,
			];
		}

		$type_facets = [];
		$type_label = '';
		foreach ($this->get_ad_type_options($filters['ad_type'], true) as $option)
		{
			if ((int) $option['VALUE'] === 0)
			{
				continue;
			}
			if ($option['SELECTED'])
			{
				$type_label = $option['LABEL'];
			}
			$type_facets[] = ['LABEL' => $option['LABEL'], 'S_ACTIVE' => (bool) $option['SELECTED'], 'U_SELECT' => $url(['ad_type' => (int) $option['VALUE']])];
		}

		$condition_facets = [];
		$condition_label = '';
		foreach ($this->get_ad_condition_options($filters['ad_condition'], true) as $option)
		{
			if ((int) $option['VALUE'] <= 0)
			{
				continue;
			}
			if ($option['SELECTED'] && (int) $filters['ad_condition'] > 0)
			{
				$condition_label = $option['LABEL'];
			}
			$condition_facets[] = ['LABEL' => $option['LABEL'], 'S_ACTIVE' => (bool) $option['SELECTED'] && (int) $filters['ad_condition'] > 0, 'U_SELECT' => $url(['ad_condition' => (int) $option['VALUE']])];
		}

		$chips = [];
		$chip = function ($label, array $remove) use (&$chips, $url) {
			$chips[] = ['LABEL' => $label, 'U_REMOVE' => $url($remove)];
		};
		if ($filters['q'] !== '')
		{
			$chip('“' . $filters['q'] . '”', ['q' => null]);
		}
		if (!empty($filters['cat_id']) && $active_cat_name !== '')
		{
			$chip($active_cat_name, ['cat_id' => null]);
		}
		if ($type_label !== '')
		{
			$chip($type_label, ['ad_type' => null]);
		}
		if ($condition_label !== '')
		{
			$chip($condition_label, ['ad_condition' => null]);
		}
		foreach (['city', 'region', 'country', 'location'] as $key)
		{
			if (isset($filters[$key]) && $filters[$key] !== '')
			{
				$chip($filters[$key], [$key => null]);
			}
		}
		if ($filters['price_min_raw'] !== '' || $filters['price_max_raw'] !== '')
		{
			$label = $filters['price_min_raw'] !== '' && $filters['price_max_raw'] !== ''
				? $this->language->lang('MARKETPLACE_FILTER_PRICE_RANGE', $filters['price_min_raw'], $filters['price_max_raw'])
				: ($filters['price_min_raw'] !== '' ? $this->language->lang('MARKETPLACE_FILTER_PRICE_FROM', $filters['price_min_raw']) : $this->language->lang('MARKETPLACE_FILTER_PRICE_UPTO', $filters['price_max_raw']));
			$chip($label, ['price_min' => null, 'price_max' => null]);
		}
		if (!empty($filters['with_image']))
		{
			$chip($this->language->lang('MARKETPLACE_WITH_IMAGES'), ['with_image' => null]);
		}

		$hidden = [];
		foreach ($current as $key => $value)
		{
			$hidden[] = ['NAME' => $key, 'VALUE' => $value];
		}

		$this->template->assign_vars([
			'CATEGORY_FACETS'   => $category_facets,
			'TYPE_FACETS'       => $type_facets,
			'CONDITION_FACETS'  => $condition_facets,
			'ACTIVE_FILTERS'    => $chips,
			'SORT_HIDDEN_FIELDS'=> $hidden,
			'U_ALL_CATEGORIES'  => $url(['cat_id' => null]),
			'U_ANY_TYPE'        => $url(['ad_type' => null]),
			'U_ANY_CONDITION'   => $url(['ad_condition' => null]),
			'S_OFFERS_ENABLED'  => $this->get_offers_service()->available(),
		]);
	}

	private function get_filter_url_params($filters, $omit_cat_id = false)
	{
		$params = [];
		foreach (['q', 'location', 'city', 'region', 'country', 'lat_raw', 'lng_raw', 'price_min_raw', 'price_max_raw'] as $key)
		{
			if ($filters[$key] !== '')
			{
				$url_key = str_replace('_raw', '', $key);
				$params[$url_key] = $filters[$key];
			}
		}
		if (!$omit_cat_id && !empty($filters['cat_id']))
		{
			$params['cat_id'] = (int) $filters['cat_id'];
		}
		if (!empty($filters['ad_type']))
		{
			$params['ad_type'] = (int) $filters['ad_type'];
		}
		if ((int) $filters['ad_condition'] >= 0)
		{
			$params['ad_condition'] = (int) $filters['ad_condition'];
		}
		if (!empty($filters['distance']))
		{
			$params['distance'] = (int) $filters['distance'];
		}
		if (!empty($filters['with_image']))
		{
			$params['with_image'] = 1;
		}
		if ($filters['status'] !== (!empty($this->config['marketplace_show_sold_ads']) ? 'all' : 'active'))
		{
			$params['status'] = $filters['status'];
		}
		// The default order is "relevance" for a text search and "recent" otherwise.
		$default_sort = (isset($filters['q']) && $filters['q'] !== '') ? 'relevance' : 'recent';
		if ($filters['sort'] !== $default_sort)
		{
			$params['sort'] = $filters['sort'];
		}
		return $params;
	}

	private function append_url_params($url, $params)
	{
		if (empty($params))
		{
			return $url;
		}
		$separator = (strpos($url, '?') === false) ? '?' : '&amp;';
		return $url . $separator . http_build_query($params, '', '&amp;');
	}

	private function calculate_expiration_time($base_time = null, $cat_id = 0)
	{
		$days = 0;
		if ((int) $cat_id > 0)
		{
			$category = $this->get_category((int) $cat_id);
			if ($category && isset($category['cat_expiration_days']) && (int) $category['cat_expiration_days'] > 0)
			{
				$days = (int) $category['cat_expiration_days'];
			}
		}

		if ($days <= 0)
		{
			$days = (int) $this->config['marketplace_ad_expiration_days'];
		}

		if ($days <= 0)
		{
			return 0;
		}

		$base_time = $base_time ?: time();
		return (int) $base_time + ($days * 86400);
	}

	private function expire_ad_if_needed(&$ad)
	{
		$now = time();
		if ((int) $ad['ad_status'] === 1 && !empty($ad['ad_expires']) && (int) $ad['ad_expires'] < $now)
		{
			$sql_ary = [
				'ad_status'     => 3,
				'ad_expired_at' => $now,
				'ad_updated'    => $now,
			];
			$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . ' WHERE ad_id = ' . (int) $ad['ad_id']);
			$ad['ad_status'] = 3;
			$ad['ad_expired_at'] = $now;
			$ad['ad_updated'] = $now;
		}
	}

	private function prepare_ad_for_display(&$ad)
	{
		if (isset($ad['cat_name']))
		{
			$ad['cat_name'] = $this->translate_category_text($ad['cat_name']);
		}
		if (isset($ad['cat_desc']))
		{
			$ad['cat_desc'] = $this->translate_category_text($ad['cat_desc']);
		}

		$ad['STATUS_LANG'] = $this->get_status_lang((int) $ad['ad_status']);
		$ad['AD_TYPE_LANG'] = $this->get_ad_type_lang(isset($ad['ad_type']) ? (int) $ad['ad_type'] : 1);
		$ad['AD_CONDITION_LANG'] = $this->get_ad_condition_lang(isset($ad['ad_condition']) ? (int) $ad['ad_condition'] : 0);
		$ad['DELIVERY_OPTIONS_LANG'] = $this->format_delivery_options(isset($ad['ad_delivery_options']) ? $ad['ad_delivery_options'] : '');
		$delivery = array_filter(explode(',', isset($ad['ad_delivery_options']) ? (string) $ad['ad_delivery_options'] : ''));
		$ad['S_SHIPS'] = in_array('shipping', $delivery, true) || in_array('both', $delivery, true);
		// Cards show the amount alone and "negotiable" as a separate tag.
		$ad['S_PRICE_NEGOTIABLE'] = isset($ad['ad_price_type']) && (int) $ad['ad_price_type'] === 2 && !empty($ad['ad_price_cents']);
		$ad['AD_PRICE_SHORT'] = $ad['S_PRICE_NEGOTIABLE']
			? (!empty($ad['ad_currency']) ? $ad['ad_currency'] : $this->config['marketplace_currency_default']) . ' ' . $this->format_price_amount((int) $ad['ad_price_cents'])
			: $this->format_price($ad);
		$ad['S_PICKUP'] = in_array('pickup', $delivery, true) || in_array('both', $delivery, true);
		$ad['LOCATION_DISPLAY'] = $this->format_ad_location($ad);
		$ad['AD_PRICE_TYPE_LANG'] = $this->get_price_type_lang(isset($ad['ad_price_type']) ? (int) $ad['ad_price_type'] : 2);
		$ad['AD_CREATED_DISPLAY'] = !empty($ad['ad_created']) ? $this->user->format_date((int) $ad['ad_created']) : '';
		$ad['ad_quantity'] = isset($ad['ad_quantity']) ? max(0, (int) $ad['ad_quantity']) : 1;
		$ad['AD_QUANTITY_LANG'] = $this->quantity_support_enabled() ? $this->format_quantity($ad['ad_quantity']) : '';
		$ad['S_IN_STOCK'] = $this->quantity_support_enabled() ? ($ad['ad_quantity'] > 0) : ((int) $ad['ad_status'] === 1);
		$ad['AD_EXPIRES_DISPLAY'] = '';
		$ad['AD_EXPIRES_IN_LANG'] = '';
		$ad['AD_SOLD_AT_DISPLAY'] = '';
		$ad['AD_EXPIRED_AT_DISPLAY'] = '';
		$ad['AD_APPROVED_AT_DISPLAY'] = '';
		$ad['AD_HIDDEN_AT_DISPLAY'] = '';
		$ad['AD_FEATURED_UNTIL_DISPLAY'] = '';
		$ad['AD_BOOSTED_UNTIL_DISPLAY'] = '';
		$ad['AD_LAST_BUMPED_DISPLAY'] = '';
		$ad['AD_LAST_RENEWED_DISPLAY'] = '';
		$ad['AD_BUMPED_AT_DISPLAY'] = '';
		$ad['AD_NEXT_BUMP_DISPLAY'] = '';
		$ad['S_IS_RESERVED'] = !empty($ad['ad_reserved']) && (int) $ad['ad_status'] === 1;
		$ad['S_IS_FEATURED'] = (!isset($this->config['marketplace_allow_featured']) || !empty($this->config['marketplace_allow_featured'])) && !empty($ad['ad_featured_until']) && (int) $ad['ad_featured_until'] >= time();
		$ad['S_IS_BOOSTED'] = (!isset($this->config['marketplace_allow_boosted']) || !empty($this->config['marketplace_allow_boosted'])) && !empty($ad['ad_boosted_until']) && (int) $ad['ad_boosted_until'] >= time();

		$expires = isset($ad['ad_expires']) ? (int) $ad['ad_expires'] : 0;
		if ($expires > 0)
		{
			$ad['AD_EXPIRES_DISPLAY'] = $this->user->format_date($expires);
			$days = (int) ceil(($expires - time()) / 86400);
			if ($days <= 0 && (int) $ad['ad_status'] === 1)
			{
				$ad['AD_EXPIRES_IN_LANG'] = $this->language->lang('MARKETPLACE_EXPIRES_TODAY');
			}
			else if ($days > 0 && (int) $ad['ad_status'] === 1)
			{
				$ad['AD_EXPIRES_IN_LANG'] = $this->language->lang('MARKETPLACE_EXPIRES_IN_DAYS', $days);
			}
		}

		$sold_at = isset($ad['ad_sold_at']) ? (int) $ad['ad_sold_at'] : 0;
		if ($sold_at > 0)
		{
			$ad['AD_SOLD_AT_DISPLAY'] = $this->user->format_date($sold_at);
		}

		$expired_at = isset($ad['ad_expired_at']) ? (int) $ad['ad_expired_at'] : 0;
		if ($expired_at > 0)
		{
			$ad['AD_EXPIRED_AT_DISPLAY'] = $this->user->format_date($expired_at);
		}

		$approved_at = isset($ad['ad_approved_at']) ? (int) $ad['ad_approved_at'] : 0;
		if ($approved_at > 0)
		{
			$ad['AD_APPROVED_AT_DISPLAY'] = $this->user->format_date($approved_at);
		}

		$hidden_at = isset($ad['ad_hidden_at']) ? (int) $ad['ad_hidden_at'] : 0;
		if ($hidden_at > 0)
		{
			$ad['AD_HIDDEN_AT_DISPLAY'] = $this->user->format_date($hidden_at);
		}

		$featured_until = isset($ad['ad_featured_until']) ? (int) $ad['ad_featured_until'] : 0;
		if ($featured_until > 0)
		{
			$ad['AD_FEATURED_UNTIL_DISPLAY'] = $this->user->format_date($featured_until);
		}

		$boosted_until = isset($ad['ad_boosted_until']) ? (int) $ad['ad_boosted_until'] : 0;
		if ($boosted_until > 0)
		{
			$ad['AD_BOOSTED_UNTIL_DISPLAY'] = $this->user->format_date($boosted_until);
		}

		$last_renewed = isset($ad['ad_last_renewed']) ? (int) $ad['ad_last_renewed'] : 0;
		if ($last_renewed > 0)
		{
			$ad['AD_LAST_RENEWED_DISPLAY'] = $this->user->format_date($last_renewed);
		}

		$last_bumped = isset($ad['ad_last_bumped']) ? (int) $ad['ad_last_bumped'] : 0;
		if ($last_bumped > 0)
		{
			$ad['AD_LAST_BUMPED_DISPLAY'] = $this->user->format_date($last_bumped);
			$ad['AD_BUMPED_AT_DISPLAY'] = $ad['AD_LAST_BUMPED_DISPLAY'];
		}

		if (!$this->can_bump_ad($ad))
		{
			$next_bump = $this->next_bump_time($ad);
			if ($next_bump > time())
			{
				$ad['AD_NEXT_BUMP_DISPLAY'] = $this->user->format_date($next_bump);
			}
		}
	}

	private function build_whatsapp_url($phone)
	{
		$digits = preg_replace('/\D+/', '', (string) $phone);

		if ($digits === '')
		{
			return '';
		}

		$digits = ltrim($digits, '0');

		// Brazilian local numbers are commonly entered without the country code.
		// WhatsApp wa.me links require the international format without +, spaces or punctuation.
		if (strlen($digits) === 10 || strlen($digits) === 11)
		{
			$digits = '55' . $digits;
		}

		return 'https://wa.me/' . $digits;
	}

	private function can_edit_ad($ad)
	{
		$is_owner = ((int) $ad['user_id'] === (int) $this->user->data['user_id']) && (int) $this->user->data['user_id'] !== ANONYMOUS;
		return ($is_owner && $this->auth->acl_get('u_marketplace_edit_own')) || $this->auth->acl_get('m_marketplace_edit');
	}

	/**
	 * Whether an ad has a sale in progress: approved but not completed, or awaiting payment.
	 *
	 * @param int $ad_id
	 * @return bool
	 */
	private function ad_has_active_sale($ad_id)
	{
		if (empty($this->table_purchases) || !$this->db_tools_table_exists($this->table_purchases))
		{
			return false;
		}
		return \mundophpbb\marketplace\service\purchase_integrity::count_for_ad($this->db, $this->table_purchases, (int) $ad_id, [1, 3]) > 0;
	}

	private function can_delete_ad($ad)
	{
		$is_owner = ((int) $ad['user_id'] === (int) $this->user->data['user_id']) && (int) $this->user->data['user_id'] !== ANONYMOUS;
		return ($is_owner && $this->auth->acl_get('u_marketplace_delete_own')) || $this->auth->acl_get('m_marketplace_delete');
	}

	private function can_approve_ad($ad)
	{
		return ((int) $ad['ad_status'] === 0) && $this->auth->acl_get('m_marketplace_approve');
	}

	/**
	 * Canonical URL, Open Graph / Twitter tags and schema.org Product (JSON-LD)
	 * for an ad page. Only publicly visible ads are exposed; anything else is
	 * marked noindex so pending or hidden ads never reach search engines.
	 *
	 * Stored ad text is already HTML-escaped by phpBB's request class, so it is
	 * decoded first and re-escaped for each output context.
	 *
	 * @param array $ad     Ad row (after prepare_ad_for_display)
	 * @param array $images Rows from get_ad_images()
	 * @return void
	 */
	private function assign_ad_seo(array $ad, array $images)
	{
		$ad_id = (int) $ad['ad_id'];
		$absolute = \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL;

		if (!$this->is_publicly_visible_ad($ad))
		{
			$this->template->assign_var('MP_SEO', ['S_NOINDEX' => true]);
			return;
		}

		$decode = function ($text) {
			return trim(html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
		};
		$attr = function ($text) {
			return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
		};

		$title = $decode($ad['ad_title']);
		$description = preg_replace('/\s+/u', ' ', $decode(isset($ad['ad_desc']) ? $ad['ad_desc'] : ''));
		if (function_exists('utf8_strlen') && utf8_strlen($description) > 200)
		{
			$description = rtrim(utf8_substr($description, 0, 197)) . '...';
		}
		else if (!function_exists('utf8_strlen') && strlen($description) > 200)
		{
			$description = rtrim(mb_substr($description, 0, 197)) . '...';
		}

		$url = $this->get_ad_url($ad_id, $title, true);

		$image_urls = [];
		foreach (array_slice($images, 0, 6) as $image)
		{
			$image_urls[] = $this->helper->route('mundophpbb_marketplace_image', [
				'image_id' => (int) $image['image_id'],
				'v' => substr(md5((string) $image['image_filename']), 0, 8),
			], false, '', $absolute);
		}

		// Price & availability
		$price_type = isset($ad['ad_price_type']) ? (int) $ad['ad_price_type'] : 2;
		$amount = isset($ad['ad_price_cents']) ? (int) $ad['ad_price_cents'] : 0;
		$has_price = !empty($this->config['marketplace_enable_price']) && (($price_type === 3) || (in_array($price_type, [1, 2], true) && $amount > 0));
		$price = ($price_type === 3) ? '0.00' : number_format($amount / 100, 2, '.', '');
		$currency = $this->currency_to_iso(isset($ad['ad_currency']) ? (string) $ad['ad_currency'] : '');

		$status = (int) $ad['ad_status'];
		$out_of_stock = $this->quantity_support_enabled() && isset($ad['ad_quantity']) && (int) $ad['ad_quantity'] <= 0;
		if ($status === 2)
		{
			$availability = 'https://schema.org/SoldOut';
		}
		else if ($out_of_stock)
		{
			$availability = 'https://schema.org/OutOfStock';
		}
		else if (!empty($ad['ad_reserved']))
		{
			$availability = 'https://schema.org/LimitedAvailability';
		}
		else
		{
			$availability = 'https://schema.org/InStock';
		}

		$conditions = [
			1 => 'https://schema.org/NewCondition',
			2 => 'https://schema.org/UsedCondition',
			3 => 'https://schema.org/RefurbishedCondition',
		];
		$condition = isset($ad['ad_condition']) ? (int) $ad['ad_condition'] : 0;

		$product = [
			'@context' => 'https://schema.org',
			'@type' => 'Product',
			'name' => $title,
			'sku' => 'MP-' . $ad_id,
			'url' => $url,
		];
		if ($description !== '')
		{
			$product['description'] = $description;
		}
		if ($image_urls)
		{
			$product['image'] = $image_urls;
		}
		if (!empty($ad['cat_name']))
		{
			$product['category'] = $decode($ad['cat_name']);
		}
		if (isset($conditions[$condition]))
		{
			$product['itemCondition'] = $conditions[$condition];
		}
		if ($has_price)
		{
			$offer = [
				'@type' => 'Offer',
				'url' => $url,
				'price' => $price,
				'priceCurrency' => $currency,
				'availability' => $availability,
			];
			if ($condition && isset($conditions[$condition]))
			{
				$offer['itemCondition'] = $conditions[$condition];
			}
			if (!empty($ad['username']))
			{
				$offer['seller'] = ['@type' => 'Person', 'name' => $decode($ad['username'])];
			}
			if (!empty($ad['ad_expires']) && (int) $ad['ad_expires'] > time())
			{
				$offer['priceValidUntil'] = gmdate('Y-m-d', (int) $ad['ad_expires']);
			}
			$product['offers'] = $offer;
		}

		// JSON_HEX_* keeps "</script>" and quotes inert inside the <script> element.
		$json_ld = json_encode($product, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

		if (!isset($this->config['marketplace_share_buttons']) || !empty($this->config['marketplace_share_buttons']))
		{
			$this->template->assign_vars([
				'S_SHARE' => true,
				'SHARE_URL' => $attr($url),
				'U_SHARE_WHATSAPP' => $attr('https://wa.me/?text=' . rawurlencode($title . ' ' . $url)),
			]);
		}

		$this->template->assign_vars([
			'U_CANONICAL' => $attr($url),
			'MP_SEO' => [
				'S_NOINDEX' => false,
				'TITLE' => $attr($title),
				'DESCRIPTION' => $attr($description),
				'URL' => $attr($url),
				'IMAGE' => $image_urls ? $attr($image_urls[0]) : '',
				'SITE_NAME' => $attr($decode(isset($this->config['sitename']) ? $this->config['sitename'] : '')),
				'PRICE' => $has_price ? $price : '',
				'CURRENCY' => $currency,
				'AVAILABILITY' => ($availability === 'https://schema.org/InStock' || $availability === 'https://schema.org/LimitedAvailability') ? 'instock' : 'oos',
				'JSON_LD' => $json_ld !== false ? $json_ld : '',
			],
		]);
	}

	/**
	 * Readable URL part from an ad title: "Bicicleta Caloi Aro 29 – ótimo!" → "bicicleta-caloi-aro-29-otimo".
	 *
	 * @param string $title Title as stored (HTML-escaped)
	 * @return string Slug of [a-z0-9-], at most 80 characters (may be empty)
	 */
	private function make_slug($title)
	{
		$text = html_entity_decode((string) $title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$text = strtr($text, [
			'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'Á' => 'a', 'À' => 'a', 'Â' => 'a', 'Ã' => 'a', 'Ä' => 'a', 'Å' => 'a',
			'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e',
			'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'Í' => 'i', 'Ì' => 'i', 'Î' => 'i', 'Ï' => 'i',
			'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o', 'Ó' => 'o', 'Ò' => 'o', 'Ô' => 'o', 'Õ' => 'o', 'Ö' => 'o', 'Ø' => 'o',
			'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'Ú' => 'u', 'Ù' => 'u', 'Û' => 'u', 'Ü' => 'u',
			'ç' => 'c', 'Ç' => 'c', 'ñ' => 'n', 'Ñ' => 'n', 'ß' => 'ss', 'ý' => 'y', 'ÿ' => 'y', 'Ý' => 'y',
			'æ' => 'ae', 'Æ' => 'ae', 'œ' => 'oe', 'Œ' => 'oe',
		]);
		$text = strtolower($text);
		$text = preg_replace('/[^a-z0-9]+/', '-', $text);
		$text = trim((string) $text, '-');
		if (strlen($text) > 80)
		{
			$text = rtrim(substr($text, 0, 80), '-');
			// Do not end in the middle of a word when a hyphen is reasonably close.
			$cut = strrpos($text, '-');
			if ($cut !== false && $cut > 40)
			{
				$text = substr($text, 0, $cut);
			}
		}

		return $text;
	}

	/**
	 * URL of an ad with its readable slug (falls back to the id-only URL).
	 *
	 * @param int    $ad_id
	 * @param string $title    Title as stored
	 * @param bool   $absolute Absolute URL without session id (canonical, sitemap, sharing)
	 * @return string
	 */
	private function get_ad_url($ad_id, $title, $absolute = false)
	{
		$slug = $this->make_slug($title);
		$route = ($slug !== '') ? 'mundophpbb_marketplace_view_slug' : 'mundophpbb_marketplace_view';
		$params = ($slug !== '') ? ['ad_id' => (int) $ad_id, 'slug' => $slug] : ['ad_id' => (int) $ad_id];

		if ($absolute)
		{
			return $this->helper->route($route, $params, false, '', \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL);
		}

		return $this->helper->route($route, $params);
	}

	/**
	 * GET /marketplace/sitemap.xml — public listing, categories and active ads.
	 *
	 * Only served when the visitor (a search engine is a guest/bot) may view the
	 * marketplace. Cached for one hour; at most 5000 ads, newest activity first.
	 */
	/**
	 * Help center: every enabled article on one page, grouped by section,
	 * with an instant client-side search.
	 */
	public function help()
	{
		$this->base_assigns();
		$this->language->add_lang('common', 'mundophpbb/marketplace');
		$this->ensure_marketplace_available();

		$help = $this->get_help_service();
		if (!$help->available())
		{
			\trigger_error($this->language->lang('MARKETPLACE_HELP_DISABLED'));
		}
		$help->ensure_seeded();

		$sections = [];
		foreach (\mundophpbb\marketplace\service\help::SECTIONS as $key => $info)
		{
			$sections[$key] = [
				'KEY'      => $key,
				'TITLE'    => $this->language->lang($info[0]),
				'ICON'     => $info[1],
				'ARTICLES' => [],
			];
		}

		$total = 0;
		foreach ($help->get_articles(true) as $row)
		{
			$key = \mundophpbb\marketplace\service\help::valid_section($row['help_section']);
			$sections[$key]['ARTICLES'][] = [
				'ID'     => (int) $row['help_id'],
				'SLUG'   => $row['help_slug'],
				'TITLE'  => $row['help_title'],
				'BODY'   => $help->render_body($row),
				'SEARCH' => $help->search_text($row),
			];
			$total++;
		}

		$sections = array_values(array_filter($sections, function ($section) {
			return !empty($section['ARTICLES']);
		}));
		foreach ($sections as &$section)
		{
			$section['COUNT'] = count($section['ARTICLES']);
		}
		unset($section);

		$this->template->assign_vars([
			'HELP_SECTIONS' => $sections,
			'HELP_TOTAL'    => $total,
			'U_HELP'        => $this->helper->route('mundophpbb_marketplace_help'),
			'U_MARKETPLACE_UCP' => \append_sid("{$this->root_path}ucp.{$this->php_ext}", ['i' => '\\mundophpbb\\marketplace\\ucp\\main_module', 'mode' => 'overview']),
			'S_GUEST'       => (int) $this->user->data['user_id'] === ANONYMOUS,
		]);

		$this->template->assign_block_vars('navlinks', [
			'FORUM_NAME'   => $this->language->lang('MARKETPLACE'),
			'U_VIEW_FORUM' => $this->helper->route('mundophpbb_marketplace_index'),
		]);
		$this->template->assign_block_vars('navlinks', [
			'FORUM_NAME'   => $this->language->lang('MARKETPLACE_HELP_TITLE'),
			'U_VIEW_FORUM' => $this->helper->route('mundophpbb_marketplace_help'),
		]);

		return $this->helper->render('@mundophpbb_marketplace/marketplace_help.html', $this->language->lang('MARKETPLACE_HELP_TITLE'));
	}

	public function sitemap()
	{
		if (empty($this->config['marketplace_enabled']) || !$this->auth->acl_get('u_marketplace_view'))
		{
			return new \Symfony\Component\HttpFoundation\Response('', 404, ['Content-Type' => 'text/plain']);
		}

		$cache_key = '_marketplace_sitemap';
		$xml = $this->cache->get($cache_key);
		if ($xml === false)
		{
			$absolute = \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL;
			$entries = [];
			$entries[] = ['loc' => $this->helper->route('mundophpbb_marketplace_index', [], false, '', $absolute), 'lastmod' => 0];

			foreach ($this->get_categories(true) as $cat)
			{
				if (!empty($cat['cat_id']))
				{
					$entries[] = ['loc' => $this->helper->route('mundophpbb_marketplace_category', ['cat_id' => (int) $cat['cat_id']], false, '', $absolute), 'lastmod' => 0];
				}
			}

			$activity = $this->column_exists($this->table_ads, 'ad_last_bumped')
				? 'CASE WHEN a.ad_last_bumped > a.ad_updated THEN a.ad_last_bumped ELSE a.ad_updated END'
				: 'a.ad_updated';
			$sql = 'SELECT a.ad_id, a.ad_title, a.ad_created, a.ad_updated' . ($this->column_exists($this->table_ads, 'ad_last_bumped') ? ', a.ad_last_bumped' : '') . '
				FROM ' . $this->table_ads . ' a
				WHERE ' . $this->active_ads_where('a') . '
				ORDER BY ' . $activity . ' DESC, a.ad_id DESC';
			$result = $this->db->sql_query_limit($sql, 5000);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$entries[] = [
					'loc' => $this->get_ad_url((int) $row['ad_id'], $row['ad_title'], true),
					'lastmod' => max((int) $row['ad_created'], (int) $row['ad_updated'], isset($row['ad_last_bumped']) ? (int) $row['ad_last_bumped'] : 0),
				];
			}
			$this->db->sql_freeresult($result);

			$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
			foreach ($entries as $entry)
			{
				$xml .= '<url><loc>' . htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>'
					. ($entry['lastmod'] > 0 ? '<lastmod>' . gmdate('Y-m-d\TH:i:s\Z', $entry['lastmod']) . '</lastmod>' : '')
					. "</url>\n";
			}
			$xml .= '</urlset>' . "\n";

			$this->cache->put($cache_key, $xml, 3600);
		}

		return new \Symfony\Component\HttpFoundation\Response($xml, 200, [
			'Content-Type' => 'application/xml; charset=UTF-8',
			'X-Robots-Tag' => 'noindex',
			'Cache-Control' => 'public, max-age=3600',
		]);
	}

	/**
	 * RSS 2.0 feed of the newest active ads, for the whole marketplace or one category.
	 * Served only to visitors allowed to view the marketplace (feed readers usually come as guests).
	 */
	public function feed($cat_id = 0)
	{
		$cat_id = (int) $cat_id;
		if (empty($this->config['marketplace_enabled']) || !$this->feed_enabled() || !$this->auth->acl_get('u_marketplace_view'))
		{
			return new \Symfony\Component\HttpFoundation\Response('', 404, ['Content-Type' => 'text/plain']);
		}

		$category = null;
		if ($cat_id > 0)
		{
			$category = $this->get_category($cat_id);
			if (!$category || empty($category['cat_enabled']))
			{
				return new \Symfony\Component\HttpFoundation\Response('', 404, ['Content-Type' => 'text/plain']);
			}
		}

		$this->language->add_lang('common', 'mundophpbb/marketplace');
		$cache_key = '_marketplace_feed_' . $cat_id . '_' . preg_replace('/[^a-z_]/', '', (string) $this->user->lang_name);
		$xml = $this->cache->get($cache_key);
		if ($xml === false)
		{
			$xml = $this->build_feed_xml($category);
			$this->cache->put($cache_key, $xml, 900);
		}

		return new \Symfony\Component\HttpFoundation\Response($xml, 200, [
			'Content-Type' => 'application/rss+xml; charset=UTF-8',
			'X-Robots-Tag' => 'noindex',
			'Cache-Control' => 'public, max-age=900',
		]);
	}

	private function feed_enabled()
	{
		return !isset($this->config['marketplace_rss_enabled']) || !empty($this->config['marketplace_rss_enabled']);
	}

	private function get_feed_url($cat_id = 0, $absolute = false)
	{
		$ref = $absolute ? \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL : \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_PATH;
		return $cat_id > 0
			? $this->helper->route('mundophpbb_marketplace_feed_category', ['cat_id' => (int) $cat_id], false, '', $ref)
			: $this->helper->route('mundophpbb_marketplace_feed', [], false, '', $ref);
	}

	private function get_feed_title($category = null)
	{
		$site = html_entity_decode((string) $this->config['sitename'], ENT_QUOTES, 'UTF-8');
		$title = $this->language->lang('MARKETPLACE_TITLE');
		if ($category)
		{
			$title .= ' › ' . html_entity_decode($this->translate_category_text((string) $category['cat_name']), ENT_QUOTES, 'UTF-8');
		}
		return $title . ($site !== '' ? ' – ' . $site : '');
	}

	private function build_feed_xml($category)
	{
		$absolute = \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL;
		$x = function ($text) {
			return htmlspecialchars((string) $text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
		};
		$plain = function ($text) {
			$text = html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8');
			$text = function_exists('censor_text') ? \censor_text($text) : $text;
			// Drop BBCode-like tags and collapse whitespace.
			$text = preg_replace('/\[\/?[a-z*][^\]]{0,40}\]/i', '', $text);
			return trim(preg_replace('/\s+/u', ' ', $text));
		};
		$cut = function ($text, $max) {
			if ((function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text)) <= $max)
			{
				return $text;
			}
			$text = function_exists('mb_substr') ? mb_substr($text, 0, $max, 'UTF-8') : substr($text, 0, $max);
			return rtrim(preg_replace('/\s+\S*$/u', '', $text)) . '…';
		};

		$cat_id = $category ? (int) $category['cat_id'] : 0;
		$channel_link = $cat_id
			? $this->helper->route('mundophpbb_marketplace_category', ['cat_id' => $cat_id], false, '', $absolute)
			: $this->helper->route('mundophpbb_marketplace_index', [], false, '', $absolute);

		$sql = 'SELECT a.*, c.cat_name
			FROM ' . $this->table_ads . ' a
			LEFT JOIN ' . $this->table_cats . ' c ON c.cat_id = a.cat_id
			WHERE ' . $this->active_ads_where('a') . ($cat_id ? ' AND a.cat_id = ' . $cat_id : '') . '
			ORDER BY a.ad_created DESC, a.ad_id DESC';
		$result = $this->db->sql_query_limit($sql, 30);
		$items = '';
		$last = 0;
		while ($row = $this->db->sql_fetchrow($result))
		{
			$url = $this->get_ad_url((int) $row['ad_id'], $row['ad_title'], true);
			$created = (int) $row['ad_created'];
			$last = max($last, $created);

			$summary = [];
			$price = $plain($this->format_price($row));
			if ($price !== '')
			{
				$summary[] = $price;
			}
			$location = $plain($this->format_ad_location($row));
			if ($location !== '')
			{
				$summary[] = $location;
			}
			$desc = $cut($plain($row['ad_desc']), 400);
			$description = implode(' · ', $summary) . ($summary && $desc !== '' ? ' — ' : '') . $desc;

			$items .= '<item>'
				. '<title>' . $x($plain($row['ad_title'])) . '</title>'
				. '<link>' . $x($url) . '</link>'
				. '<guid isPermaLink="false">' . $x('marketplace-ad-' . (int) $row['ad_id']) . '</guid>'
				. '<pubDate>' . gmdate('D, d M Y H:i:s', $created) . ' +0000</pubDate>'
				. ($row['cat_name'] !== null && $row['cat_name'] !== '' ? '<category>' . $x($plain($this->translate_category_text($row['cat_name']))) . '</category>' : '')
				. '<description>' . $x($description) . '</description>';

			$image_sql = 'SELECT image_id, image_filename FROM ' . $this->table_images . ' WHERE ad_id = ' . (int) $row['ad_id'] . ' ORDER BY image_is_main DESC, image_order ASC';
			$image_result = $this->db->sql_query_limit($image_sql, 1);
			$image = $this->db->sql_fetchrow($image_result);
			$this->db->sql_freeresult($image_result);
			if ($image)
			{
				$image_url = $this->helper->route('mundophpbb_marketplace_image', [
					'image_id' => (int) $image['image_id'],
					'v'        => substr(md5((string) $image['image_filename']), 0, 8),
					'size'     => 'thumb',
				], false, '', $absolute);
				$items .= '<media:thumbnail url="' . $x($image_url) . '"/>';
			}
			$items .= "</item>\n";
		}
		$this->db->sql_freeresult($result);

		return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
			. '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:media="http://search.yahoo.com/mrss/"><channel>' . "\n"
			. '<title>' . $x($this->get_feed_title($category)) . '</title>'
			. '<link>' . $x($channel_link) . '</link>'
			. '<atom:link href="' . $x($this->get_feed_url($cat_id, true)) . '" rel="self" type="application/rss+xml"/>'
			. '<description>' . $x($this->get_feed_title($category)) . '</description>'
			. '<language>' . $x(str_replace('_', '-', (string) $this->user->lang_name)) . '</language>'
			. '<ttl>15</ttl>'
			. ($last ? '<lastBuildDate>' . gmdate('D, d M Y H:i:s', $last) . ' +0000</lastBuildDate>' : '') . "\n"
			. $items
			. '</channel></rss>' . "\n";
	}

	/**
	 * Map the stored currency (symbol or code) to an ISO 4217 code for structured data.
	 */
	private function currency_to_iso($currency)
	{
		$currency = trim(html_entity_decode((string) $currency, ENT_QUOTES, 'UTF-8'));
		$symbols = [
			'R$' => 'BRL', 'US$' => 'USD', '$' => 'USD', '€' => 'EUR', '£' => 'GBP',
			'¥' => 'JPY', 'CHF' => 'CHF', 'AR$' => 'ARS', 'MX$' => 'MXN', 'C$' => 'CAD',
			'A$' => 'AUD', 'Kz' => 'AOA', 'MT' => 'MZN', 'Gs' => 'PYG', '₲' => 'PYG', 'S/' => 'PEN',
		];
		if (isset($symbols[$currency]))
		{
			return $symbols[$currency];
		}

		$code = strtoupper(preg_replace('/[^A-Za-z]/', '', $currency));
		if (strlen($code) === 3)
		{
			return $code;
		}

		return $this->get_paypal_currency_code('');
	}

	private function can_toggle_reserved($ad)
	{
		if ((int) $ad['ad_status'] !== 1 || !$this->column_exists($this->table_ads, 'ad_reserved'))
		{
			return false;
		}

		$is_owner = ((int) $ad['user_id'] === (int) $this->user->data['user_id']) && (int) $this->user->data['user_id'] !== ANONYMOUS;
		return ($is_owner && $this->auth->acl_get('u_marketplace_edit_own')) || $this->auth->acl_get('m_marketplace_edit');
	}

	private function can_mark_sold($ad)
	{
		$is_owner = ((int) $ad['user_id'] === (int) $this->user->data['user_id']) && (int) $this->user->data['user_id'] !== ANONYMOUS;
		return ((int) $ad['ad_status'] === 1) && (($is_owner && $this->auth->acl_get('u_marketplace_edit_own')) || $this->auth->acl_get('m_marketplace_edit'));
	}

	private function can_manage_stock($ad)
	{
		if (!$this->quantity_support_enabled())
		{
			return false;
		}

		$is_owner = ((int) $this->user->data['user_id'] !== ANONYMOUS && (int) $ad['user_id'] === (int) $this->user->data['user_id']);
		return in_array((int) $ad['ad_status'], [1, 2], true) && (($is_owner && $this->auth->acl_get('u_marketplace_edit_own')) || $this->auth->acl_get('m_marketplace_edit'));
	}

	private function can_renew_ad($ad)
	{
		$is_owner = ((int) $ad['user_id'] === (int) $this->user->data['user_id']) && (int) $this->user->data['user_id'] !== ANONYMOUS;
		$status = (int) $ad['ad_status'];
		// Status 4 is a moderator decision: only moderators may bring a hidden ad back.
		if ($this->auth->acl_get('m_marketplace_edit'))
		{
			return in_array($status, [1, 3, 4], true);
		}
		return in_array($status, [1, 3], true) && $is_owner && $this->auth->acl_get('u_marketplace_edit_own');
	}

	private function can_pause_ad($ad)
	{
		$is_owner = ((int) $ad['user_id'] === (int) $this->user->data['user_id']) && (int) $this->user->data['user_id'] !== ANONYMOUS;
		return ((int) $ad['ad_status'] === 1) && (($is_owner && $this->auth->acl_get('u_marketplace_edit_own')) || $this->auth->acl_get('m_marketplace_edit'));
	}

	private function can_resume_ad($ad)
	{
		$is_owner = ((int) $ad['user_id'] === (int) $this->user->data['user_id']) && (int) $this->user->data['user_id'] !== ANONYMOUS;
		return ((int) $ad['ad_status'] === \mundophpbb\marketplace\service\ad_pause::STATUS_PAUSED) && (($is_owner && $this->auth->acl_get('u_marketplace_edit_own')) || $this->auth->acl_get('m_marketplace_edit'));
	}

	private function get_offers_service()
	{
		return new \mundophpbb\marketplace\service\offers($this->db, $this->config, $this->table_ads, $this->schema);
	}

	private function get_help_service()
	{
		return new \mundophpbb\marketplace\service\help($this->db, $this->config, $this->table_ads, $this->schema, $this->root_path, $this->php_ext);
	}

	private function get_questions_service()
	{
		return new \mundophpbb\marketplace\service\questions($this->db, $this->config, $this->table_ads, $this->schema);
	}

	private function get_ucp_offers_url()
	{
		return \append_sid("{$this->root_path}ucp.{$this->php_ext}", ['i' => '\\mundophpbb\\marketplace\\ucp\\main_module', 'mode' => 'offers']);
	}

	private function format_offer_amount($cents, $ad)
	{
		$currency = !empty($ad['ad_currency']) ? $ad['ad_currency'] : $this->config['marketplace_currency_default'];
		return $currency . ' ' . $this->format_price_amount((int) $cents);
	}

	/**
	 * Members who may make offers / ask questions on an ad: signed in, not the seller,
	 * not blocked by the seller.
	 */
	private function can_interact_with_ad($ad)
	{
		$user_id = (int) $this->user->data['user_id'];
		return $user_id !== ANONYMOUS
			&& empty($this->user->data['is_bot'])
			&& (int) $ad['user_id'] !== $user_id
			&& (int) $ad['ad_status'] === 1
			&& !$this->marketplace_contact_is_blocked((int) $ad['user_id'], $user_id, (int) $ad['ad_id']);
	}

	private function service_error_message($response, $ad)
	{
		$args = isset($response['args']) ? $response['args'] : [];
		if ($response['error'] === 'MARKETPLACE_OFFER_TOO_LOW' && isset($args[0]))
		{
			$args[0] = $this->format_offer_amount($args[0], $ad);
		}
		return $this->language->lang($response['error'], ...$args);
	}

	private function assign_offers_and_questions($ad, $is_owner, $is_mod)
	{
		$user_id = (int) $this->user->data['user_id'];
		$offers = $this->get_offers_service();
		$questions = $this->get_questions_service();
		$can_interact = $this->can_interact_with_ad($ad);

		$offer_vars = [
			'S_OFFERS_ENABLED'   => $offers->available(),
			'S_CAN_MAKE_OFFER'   => false,
			'MY_OFFER'           => [],
			'OFFER_MIN_HINT'     => '',
			'OWNER_OPEN_OFFERS'  => 0,
			'S_OFFER_PAY'        => false,
			'S_OFFER_PAY_PAYPAL' => false,
			'S_OFFER_PAY_PIX'    => false,
			'U_UCP_OFFERS'       => $this->get_ucp_offers_url(),
		];

		if ($offers->available())
		{
			$latest = ($user_id !== ANONYMOUS && !$is_owner) ? $offers->get_latest_offer((int) $ad['ad_id'], $user_id) : false;
			$open = $latest && in_array((int) $latest['offer_status'], [\mundophpbb\marketplace\service\offers::PENDING, \mundophpbb\marketplace\service\offers::COUNTERED], true)
				&& ((int) $latest['offer_expires'] === 0 || (int) $latest['offer_expires'] >= time());

			$offer_vars['S_CAN_MAKE_OFFER'] = $can_interact && $offers->ad_accepts_offers($ad) && empty($ad['ad_reserved']) && !$open;
			if ($latest && ($open || (int) $latest['offer_updated'] > time() - 30 * 86400))
			{
				$status = (int) $latest['offer_status'];
				if (!$open && in_array($status, [\mundophpbb\marketplace\service\offers::PENDING, \mundophpbb\marketplace\service\offers::COUNTERED], true))
				{
					$status = \mundophpbb\marketplace\service\offers::EXPIRED;
				}
				$payable = $this->get_offer_for_purchase($ad);
				$paid = !empty($latest['offer_purchase_id']);
				$offer_vars['S_OFFER_PAY'] = (bool) $payable;
				$offer_vars['S_OFFER_PAY_PAYPAL'] = $payable && $this->can_pay_offer_with_paypal($ad);
				$offer_vars['S_OFFER_PAY_PIX'] = $payable && $this->can_pay_offer_with_pix($ad);
				if ($payable)
				{
					// The agreed price replaces the regular buy buttons for this member.
					$offer_vars['S_CAN_BUY'] = false;
					$offer_vars['S_CAN_BUY_WITH_PAYPAL'] = false;
					$offer_vars['S_CAN_BUY_WITH_PIX'] = false;
				}
				$offer_vars['MY_OFFER'] = [
					'S_PAYABLE'   => (bool) $payable,
					'S_PAID'      => $paid,
					'PAY_UNTIL'   => $payable && (int) $payable['offer_expires'] > 0 ? $this->user->format_date((int) $payable['offer_expires']) : '',
					'U_PURCHASES' => \append_sid("{$this->root_path}ucp.{$this->php_ext}", ['i' => '\\mundophpbb\\marketplace\\ucp\\main_module', 'mode' => 'purchases']),
					'AMOUNT'      => $this->format_offer_amount($latest['offer_amount_cents'], $ad),
					'COUNTER'     => (int) $latest['counter_amount_cents'] > 0 ? $this->format_offer_amount($latest['counter_amount_cents'], $ad) : '',
					'FINAL'       => (int) $latest['final_amount_cents'] > 0 ? $this->format_offer_amount($latest['final_amount_cents'], $ad) : '',
					'STATUS'      => $status,
					'STATUS_LANG' => $this->language->lang(\mundophpbb\marketplace\service\offers::status_lang($status)),
					'S_OPEN'      => $open,
					'S_COUNTERED' => $open && $status === \mundophpbb\marketplace\service\offers::COUNTERED,
				];
			}

			$bounds = $offers->bounds($ad);
			if (!empty($ad['ad_price_cents']) && $bounds['min'] > 1)
			{
				$offer_vars['OFFER_MIN_HINT'] = $this->language->lang('MARKETPLACE_OFFER_MIN_HINT', $this->format_offer_amount($bounds['min'], $ad));
			}
			if ($is_owner)
			{
				$offer_vars['OWNER_OPEN_OFFERS'] = $offers->count_open_for_seller($user_id, (int) $ad['ad_id']);
			}
		}

		$question_rows = [];
		if ($questions->available())
		{
			$can_moderate = $is_owner || $is_mod;
			foreach ($questions->list_for_ad((int) $ad['ad_id'], $user_id, $can_moderate) as $row)
			{
				$answered = (int) $row['answer_time'] > 0;
				$question_rows[] = [
					'ID'            => (int) $row['question_id'],
					'ASKER'         => (string) $row['asker_name'],
					'ASKER_COLOUR'  => (string) $row['asker_colour'],
					'QUESTION_HTML' => nl2br(\censor_text((string) $row['question_text'])),
					'ANSWER_HTML'   => $answered ? nl2br(\censor_text((string) $row['answer_text'])) : '',
					'ANSWER_RAW'    => (string) $row['answer_text'],
					'QUESTION_TIME' => $this->user->format_date((int) $row['question_time']),
					'ANSWER_TIME'   => $answered ? $this->user->format_date((int) $row['answer_time']) : '',
					'S_ANSWERED'    => $answered,
					'S_CAN_ANSWER'  => $can_moderate,
					'S_CAN_DELETE'  => $can_moderate || ((int) $row['asker_id'] === $user_id && !$answered),
				];
			}
		}

		$this->template->assign_vars($offer_vars + [
			'S_QUESTIONS_ENABLED' => $questions->available(),
			'S_CAN_ASK'           => $questions->available() && $can_interact,
			'AD_QUESTIONS'        => $question_rows,
			'S_ASK_LOGIN'         => $questions->available() && (int) $this->user->data['user_id'] === ANONYMOUS && (int) $ad['ad_status'] === 1,
			'S_GUEST'             => (int) $this->user->data['user_id'] === ANONYMOUS,
			'U_LOGIN'             => \append_sid("{$this->root_path}ucp.{$this->php_ext}", ['mode' => 'login', 'redirect' => $this->get_ad_url((int) $ad['ad_id'], (string) $ad['ad_title'])]),
			'U_ASK_LOGIN'         => \append_sid("{$this->root_path}ucp.{$this->php_ext}", ['mode' => 'login', 'redirect' => $this->get_ad_url((int) $ad['ad_id'], (string) $ad['ad_title'])]),
		]);
	}

	private function get_ad_pause()
	{
		return new \mundophpbb\marketplace\service\ad_pause($this->db, $this->table_ads, $this->schema);
	}

	private function get_categories($only_enabled = false)
	{
		$where = $only_enabled ? 'WHERE cat_enabled = 1' : '';
		$sql = 'SELECT * FROM ' . $this->table_cats . ' ' . $where . ' ORDER BY cat_order, cat_id';
		$result = $this->db->sql_query($sql);
		$cats = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$row = $this->prepare_category_for_display($row);
			$row['U_CATEGORY'] = $this->helper->route('mundophpbb_marketplace_category', ['cat_id' => $row['cat_id']]);
			$cats[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $cats;
	}

	private function get_category($cat_id)
	{
		$sql = 'SELECT * FROM ' . $this->table_cats . ' WHERE cat_id = ' . (int) $cat_id;
		$result = $this->db->sql_query($sql);
		$cat = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return $cat ? $this->prepare_category_for_display($cat) : $cat;
	}

	private function prepare_category_for_display(array $category)
	{
		$category['CAT_NAME_RAW'] = isset($category['cat_name']) ? $category['cat_name'] : '';
		$category['CAT_DESC_RAW'] = isset($category['cat_desc']) ? $category['cat_desc'] : '';
		$category['CAT_NAME_DISPLAY'] = $this->translate_category_text($category['CAT_NAME_RAW']);
		$category['CAT_DESC_DISPLAY'] = $this->translate_category_text($category['CAT_DESC_RAW']);
		$category['cat_name'] = $category['CAT_NAME_DISPLAY'];
		$category['cat_desc'] = $category['CAT_DESC_DISPLAY'];

		return $category;
	}

	private function translate_category_text($text)
	{
		$text = (string) $text;
		if (strpos($text, 'MARKETPLACE_CAT_') === 0)
		{
			return $this->language->lang($text);
		}

		return $text;
	}

	private function format_price($ad)
	{
		if (!$this->config['marketplace_enable_price'])
		{
			return '';
		}

		$currency = !empty($ad['ad_currency']) ? $ad['ad_currency'] : $this->config['marketplace_currency_default'];
		$price_type = isset($ad['ad_price_type']) ? (int) $ad['ad_price_type'] : 2;
		$amount = isset($ad['ad_price_cents']) ? (int) $ad['ad_price_cents'] : $this->parse_price_amount(isset($ad['ad_price']) ? $ad['ad_price'] : '');

		switch ($price_type)
		{
			case 1:
				return $amount > 0 ? $currency . ' ' . $this->format_price_amount($amount) : $this->language->lang('MARKETPLACE_PRICE_NEGOTIABLE');
			case 2:
				return $amount > 0 ? $currency . ' ' . $this->format_price_amount($amount) . ' (' . $this->language->lang('MARKETPLACE_PRICE_TYPE_NEGOTIABLE') . ')' : $this->language->lang('MARKETPLACE_PRICE_NEGOTIABLE');
			case 3:
				return $this->language->lang('MARKETPLACE_PRICE_TYPE_FREE');
			case 4:
				return $this->language->lang('MARKETPLACE_PRICE_TYPE_ON_REQUEST');
		}

		return $this->language->lang('MARKETPLACE_PRICE_NEGOTIABLE');
	}

	private function parse_price_amount($price)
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

	private function format_price_amount($amount)
	{
		return number_format(((int) $amount) / 100, 2, ',', '.');
	}

	private function sanitize_ad_type($value)
	{
		$value = (int) $value;
		return in_array($value, [1, 2, 3, 4, 5, 6], true) ? $value : 1;
	}

	private function sanitize_filter_ad_type($value)
	{
		$value = (int) $value;
		return in_array($value, [0, 1, 2, 3, 4, 5, 6], true) ? $value : 0;
	}

	private function sanitize_ad_condition($value)
	{
		$value = (int) $value;
		return in_array($value, [0, 1, 2, 3], true) ? $value : 0;
	}

	private function sanitize_filter_ad_condition($value)
	{
		$value = (int) $value;
		return in_array($value, [-1, 0, 1, 2, 3], true) ? $value : -1;
	}

	private function sanitize_price_type($value)
	{
		$value = (int) $value;
		return in_array($value, [1, 2, 3, 4], true) ? $value : 2;
	}

	private function sanitize_quantity($value)
	{
		$value = (int) $value;
		return max(0, min(999999, $value));
	}

	private function format_quantity($quantity)
	{
		$quantity = max(0, (int) $quantity);
		if ($quantity === 0)
		{
			return $this->language->lang('MARKETPLACE_STOCK_OUT');
		}
		return $this->language->lang($quantity === 1 ? 'MARKETPLACE_STOCK_ONE' : 'MARKETPLACE_STOCK_MANY', $quantity);
	}

	private function get_ad_type_lang($type)
	{
		$keys = [
			1 => 'MARKETPLACE_TYPE_SELL',
			2 => 'MARKETPLACE_TYPE_BUY',
			3 => 'MARKETPLACE_TYPE_TRADE',
			4 => 'MARKETPLACE_TYPE_SERVICE',
			5 => 'MARKETPLACE_TYPE_RENT',
			6 => 'MARKETPLACE_TYPE_WANTED',
		];
		$type = $this->sanitize_ad_type($type);
		return $this->language->lang($keys[$type]);
	}

	private function get_ad_condition_lang($condition)
	{
		$keys = [
			0 => 'MARKETPLACE_CONDITION_NA',
			1 => 'MARKETPLACE_CONDITION_NEW',
			2 => 'MARKETPLACE_CONDITION_USED',
			3 => 'MARKETPLACE_CONDITION_REFURBISHED',
		];
		$condition = $this->sanitize_ad_condition($condition);
		return $this->language->lang($keys[$condition]);
	}

	private function get_price_type_lang($price_type)
	{
		$keys = [
			1 => 'MARKETPLACE_PRICE_TYPE_FIXED',
			2 => 'MARKETPLACE_PRICE_TYPE_NEGOTIABLE',
			3 => 'MARKETPLACE_PRICE_TYPE_FREE',
			4 => 'MARKETPLACE_PRICE_TYPE_ON_REQUEST',
		];
		$price_type = $this->sanitize_price_type($price_type);
		return $this->language->lang($keys[$price_type]);
	}

	private function get_ad_type_options($selected = 1, $include_all = false)
	{
		$options = [];
		if ($include_all)
		{
			$options[] = ['VALUE' => 0, 'LABEL' => $this->language->lang('MARKETPLACE_ALL_TYPES'), 'SELECTED' => ((int) $selected === 0)];
		}
		foreach ([1, 2, 3, 4, 5, 6] as $value)
		{
			$options[] = ['VALUE' => $value, 'LABEL' => $this->get_ad_type_lang($value), 'SELECTED' => ((int) $selected === $value)];
		}
		return $options;
	}

	private function get_ad_condition_options($selected = 0, $include_all = false)
	{
		$options = [];
		if ($include_all)
		{
			$options[] = ['VALUE' => -1, 'LABEL' => $this->language->lang('MARKETPLACE_ALL_CONDITIONS'), 'SELECTED' => ((int) $selected === -1)];
		}
		foreach ([0, 1, 2, 3] as $value)
		{
			$options[] = ['VALUE' => $value, 'LABEL' => $this->get_ad_condition_lang($value), 'SELECTED' => ((int) $selected === $value)];
		}
		return $options;
	}

	private function get_price_type_options($selected = 2)
	{
		$options = [];
		foreach ([1, 2, 3, 4] as $value)
		{
			$options[] = ['VALUE' => $value, 'LABEL' => $this->get_price_type_lang($value), 'SELECTED' => ((int) $selected === $value)];
		}
		return $options;
	}

	private function get_public_status_options($selected = 'active')
	{
		$options = [
			'active' => 'MARKETPLACE_STATUS_ACTIVE_ONLY',
		];

		if (!empty($this->config['marketplace_show_sold_ads']))
		{
			$options['all'] = 'MARKETPLACE_STATUS_ACTIVE_AND_SOLD';
			$options['sold'] = 'MARKETPLACE_STATUS_SOLD_ONLY';
		}

		$rows = [];
		foreach ($options as $value => $key)
		{
			$rows[] = ['VALUE' => $value, 'LABEL' => $this->language->lang($key), 'SELECTED' => ($selected === $value)];
		}
		return $rows;
	}

	private function get_sort_options($selected = 'recent', $has_query = false)
	{
		$options = $has_query ? ['relevance' => 'MARKETPLACE_SORT_RELEVANCE'] : [];
		$options += [
			'recent'     => 'MARKETPLACE_SORT_RECENT',
			'updated'    => 'MARKETPLACE_SORT_UPDATED',
			'price_asc'  => 'MARKETPLACE_SORT_PRICE_ASC',
			'price_desc' => 'MARKETPLACE_SORT_PRICE_DESC',
			'views'      => 'MARKETPLACE_SORT_VIEWS',
		];
		// The default order posts an empty value, so a new text search falls back to relevance.
		$default = $has_query ? 'relevance' : 'recent';
		$rows = [];
		foreach ($options as $value => $key)
		{
			$rows[] = ['VALUE' => ($value === $default ? '' : $value), 'LABEL' => $this->language->lang($key), 'SELECTED' => ($selected === $value)];
		}
		return $rows;
	}

	/** @var array ad_id => thumbnail URL ('' = no photo), filled by prefetch_ad_cards() */
	private $main_image_cache = [];

	/** @var array ad_id => bool, filled by prefetch_ad_cards() for the current member */
	private $favorite_cache = [];

	/**
	 * Read every row of an ads query and load the cards' photos and favorite flags in two
	 * queries, instead of two queries per card.
	 */
	private function fetch_ad_rows($result)
	{
		$rows = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[] = $row;
		}
		$this->prefetch_ad_cards(array_column($rows, 'ad_id'));

		return $rows;
	}

	private function prefetch_ad_cards(array $ad_ids)
	{
		$ad_ids = array_values(array_unique(array_filter(array_map('intval', $ad_ids))));
		$missing = array_values(array_filter($ad_ids, function ($id) {
			return !array_key_exists($id, $this->main_image_cache);
		}));
		if (!empty($missing))
		{
			foreach ($missing as $id)
			{
				$this->main_image_cache[$id] = '';
			}
			$sql = 'SELECT ad_id, image_id, image_filename
				FROM ' . $this->table_images . '
				WHERE ' . $this->db->sql_in_set('ad_id', $missing) . '
				ORDER BY ad_id ASC, image_is_main DESC, image_order ASC, image_id ASC';
			$result = $this->db->sql_query($sql);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$id = (int) $row['ad_id'];
				if ($this->main_image_cache[$id] === '')
				{
					$this->main_image_cache[$id] = $this->get_image_url((int) $row['image_id'], (string) $row['image_filename'], true);
				}
			}
			$this->db->sql_freeresult($result);
		}

		$user_id = (int) $this->user->data['user_id'];
		$unknown = array_values(array_filter($ad_ids, function ($id) {
			return !array_key_exists($id, $this->favorite_cache);
		}));
		if (!empty($unknown) && $user_id !== ANONYMOUS && $this->db_tools_table_exists($this->table_favorites))
		{
			foreach ($unknown as $id)
			{
				$this->favorite_cache[$id] = false;
			}
			$result = $this->db->sql_query('SELECT ad_id FROM ' . $this->table_favorites . '
				WHERE user_id = ' . $user_id . ' AND ' . $this->db->sql_in_set('ad_id', $unknown));
			while ($row = $this->db->sql_fetchrow($result))
			{
				$this->favorite_cache[(int) $row['ad_id']] = true;
			}
			$this->db->sql_freeresult($result);
		}
	}

	private function get_main_image($ad_id)
	{
		if (array_key_exists((int) $ad_id, $this->main_image_cache))
		{
			return $this->main_image_cache[(int) $ad_id];
		}
		$sql = 'SELECT image_id, image_filename FROM ' . $this->table_images . ' WHERE ad_id = ' . (int) $ad_id . ' ORDER BY image_is_main DESC, image_order ASC';
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ? $this->get_image_url((int) $row['image_id'], (string) $row['image_filename'], true) : '';
	}



	private function sanitize_coordinate($value, $limit)
	{
		$value = trim((string) $value);
		if ($value === '' || !is_numeric($value))
		{
			return '';
		}
		$float = (float) $value;
		$limit = (float) $limit;
		if ($float < -$limit || $float > $limit)
		{
			return '';
		}
		return number_format($float, 6, '.', '');
	}

	private function sanitize_delivery_options($values)
	{
		if (!is_array($values))
		{
			$values = explode(',', (string) $values);
		}
		$allowed = ['shipping', 'pickup', 'both'];
		$clean = [];
		foreach ($values as $value)
		{
			$value = trim((string) $value);
			if (in_array($value, $allowed, true))
			{
				$clean[] = $value;
			}
		}
		$clean = array_values(array_unique($clean));
		return implode(',', $clean);
	}

	private function get_marketplace_location_options($selected = '', $include_defaults = true)
	{
		$defaults = $include_defaults ? [
			'Retirada no local',
			'Entrega combinada',
			'Envio pelos Correios',
			'Envio por transportadora',
			'Online',
		] : [];

		return $this->build_distinct_text_options('ad_location', $selected, $defaults);
	}

	private function get_marketplace_region_options($selected = '', $include_defaults = true)
	{
		if ($this->location_presets_enabled())
		{
			return $this->get_location_preset_options('region', $selected);
		}

		$defaults = $include_defaults ? [
			'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG',
			'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO',
		] : [];

		return $this->build_distinct_text_options('ad_region', $selected, $defaults);
	}

	private function get_marketplace_country_options($selected = '', $parent = '')
	{
		if ($this->location_presets_enabled())
		{
			return $this->get_location_preset_options('country', $selected, $parent);
		}

		return $this->build_distinct_text_options('ad_country', $selected);
	}

	private function get_location_preset_options($type, $selected = '', $parent = '')
	{
		$selected = trim((string) $selected);
		$parent = trim((string) $parent);
		$options = [];
		if (!$this->location_presets_enabled())
		{
			return $options;
		}

		$sql = 'SELECT parent_value, location_label, location_value
			FROM ' . $this->table_locations . "
			WHERE location_type = '" . $this->db->sql_escape((string) $type) . "'
				AND location_enabled = 1
			ORDER BY location_order ASC, location_label ASC";
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$value = trim((string) $row['location_value']);
			$label = trim((string) $row['location_label']);
			if ($value === '')
			{
				continue;
			}
			$options[] = [
				'VALUE' => $value,
				'LABEL' => $label !== '' ? $label : $value,
				'PARENT' => trim((string) $row['parent_value']),
				'SELECTED' => ($selected !== '' && $selected === $value),
			];
		}
		$this->db->sql_freeresult($result);

		if ($selected !== '')
		{
			$has_selected = false;
			foreach ($options as $option)
			{
				if ($option['VALUE'] === $selected)
				{
					$has_selected = true;
					break;
				}
			}
			if (!$has_selected)
			{
				$options[] = [
					'VALUE' => $selected,
					'LABEL' => $selected,
					'PARENT' => $parent,
					'SELECTED' => true,
				];
			}
		}

		return $options;
	}

	private function build_distinct_text_options($column, $selected = '', array $defaults = [])
	{
		$allowed_columns = ['ad_location', 'ad_region', 'ad_country'];
		if (!in_array($column, $allowed_columns, true))
		{
			return [];
		}

		$values = [];
		foreach ($defaults as $value)
		{
			$value = trim((string) $value);
			if ($value !== '')
			{
				$values[$value] = $value;
			}
		}

		$selected = trim((string) $selected);
		if ($selected !== '')
		{
			$values[$selected] = $selected;
		}

		if ($this->column_exists($this->table_ads, $column))
		{
			$sql = 'SELECT DISTINCT ' . $column . ' AS option_value
				FROM ' . $this->table_ads . "
				WHERE " . $column . " <> ''
				ORDER BY " . $column . ' ASC';
			$result = $this->db->sql_query_limit($sql, 100);
			while ($row = $this->db->sql_fetchrow($result))
			{
				$value = trim((string) $row['option_value']);
				if ($value !== '')
				{
					$values[$value] = $value;
				}
			}
			$this->db->sql_freeresult($result);
		}

		$options = [];
		foreach ($values as $value => $label)
		{
			$options[] = [
				'VALUE' => $value,
				'LABEL' => $label,
				'SELECTED' => ($selected !== '' && $selected === $value),
			];
		}

		return $options;
	}

	private function get_delivery_options($selected = '')
	{
		$selected = array_filter(explode(',', (string) $selected));
		$options = [
			'shipping' => 'MARKETPLACE_DELIVERY_SHIPPING',
			'pickup' => 'MARKETPLACE_DELIVERY_PICKUP',
			'both' => 'MARKETPLACE_DELIVERY_BOTH',
		];
		$rows = [];
		foreach ($options as $value => $key)
		{
			$rows[] = ['VALUE' => $value, 'LABEL' => $this->language->lang($key), 'CHECKED' => in_array($value, $selected, true)];
		}
		return $rows;
	}

	private function format_delivery_options($selected = '')
	{
		$selected = array_filter(explode(',', (string) $selected));
		if (empty($selected))
		{
			return '';
		}
		$labels = [];
		foreach ($this->get_delivery_options(implode(',', $selected)) as $option)
		{
			if (!empty($option['CHECKED']))
			{
				$labels[] = $option['LABEL'];
			}
		}
		return implode(', ', $labels);
	}

	private function compose_location($city, $region, $country)
	{
		$parts = array_filter([trim((string) $city), trim((string) $region), trim((string) $country)]);
		return implode(' - ', $parts);
	}

	private function format_ad_location($ad)
	{
		$parts = [];
		foreach (['ad_city', 'ad_region', 'ad_country'] as $key)
		{
			if (!empty($ad[$key])) { $parts[] = $ad[$key]; }
		}
		if (empty($parts) && !empty($ad['ad_location']))
		{
			return $ad['ad_location'];
		}
		return implode(' - ', $parts);
	}

	private function build_map_query($ad)
	{
		if (!empty($ad['ad_latitude']) && !empty($ad['ad_longitude']))
		{
			return $ad['ad_latitude'] . ',' . $ad['ad_longitude'];
		}
		$parts = [];
		foreach (['ad_city', 'ad_region', 'ad_country'] as $key)
		{
			if (!empty($ad[$key])) { $parts[] = $ad[$key]; }
		}
		if (empty($parts) && !empty($ad['ad_location'])) { $parts[] = $ad['ad_location']; }
		return implode(', ', $parts);
	}


	private function build_osm_embed_url($lat, $lng)
	{
		$lat = (float) $lat;
		$lng = (float) $lng;
		$delta = 0.01;
		$bbox = ($lng - $delta) . ',' . ($lat - $delta) . ',' . ($lng + $delta) . ',' . ($lat + $delta);
		return 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode($bbox) . '&layer=mapnik&marker=' . rawurlencode($lat . ',' . $lng);
	}

	private function custom_fields_available()
	{
		return !empty($this->table_category_fields) && !empty($this->table_ad_field_values);
	}

	private function get_category_custom_fields($cat_id)
	{
		$cat_id = (int) $cat_id;
		if ($cat_id <= 0 || !$this->custom_fields_available()) { return []; }
		$sql = 'SELECT * FROM ' . $this->table_category_fields . ' WHERE cat_id = ' . $cat_id . ' ORDER BY field_order ASC, field_id ASC';
		$result = $this->db->sql_query($sql);
		$rows = [];
		while ($row = $this->db->sql_fetchrow($result)) { $rows[] = $row; }
		$this->db->sql_freeresult($result);
		return $rows;
	}

	private function get_ad_custom_field_values($ad_id)
	{
		$ad_id = (int) $ad_id;
		if ($ad_id <= 0 || !$this->custom_fields_available()) { return []; }
		$sql = 'SELECT field_id, field_value FROM ' . $this->table_ad_field_values . ' WHERE ad_id = ' . $ad_id;
		$result = $this->db->sql_query($sql);
		$values = [];
		while ($row = $this->db->sql_fetchrow($result)) { $values[(int) $row['field_id']] = $row['field_value']; }
		$this->db->sql_freeresult($result);
		return $values;
	}

	private function get_category_field_groups($selected_cat_id = 0, array $values = [])
	{
		if (!$this->custom_fields_available()) { return []; }
		$sql = 'SELECT f.*, c.cat_name FROM ' . $this->table_category_fields . ' f LEFT JOIN ' . $this->table_cats . ' c ON c.cat_id = f.cat_id ORDER BY c.cat_order ASC, f.field_order ASC, f.field_id ASC';
		$result = $this->db->sql_query($sql);
		$groups = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$cid = (int) $row['cat_id'];
			if (!isset($groups[$cid]))
			{
				$groups[$cid] = ['CAT_ID' => $cid, 'CAT_NAME' => $this->translate_category_text($row['cat_name']), 'S_ACTIVE' => ($cid === (int) $selected_cat_id), 'FIELDS' => []];
			}
			$value = isset($values[(int) $row['field_id']]) ? $values[(int) $row['field_id']] : '';
			$row['FIELD_VALUE'] = $value;
			$row['S_REQUIRED'] = !empty($row['field_required']);
			$groups[$cid]['FIELDS'][] = $row;
		}
		$this->db->sql_freeresult($result);
		return array_values($groups);
	}

	private function validate_custom_fields($cat_id, array $submitted, array &$errors)
	{
		foreach ($this->get_category_custom_fields($cat_id) as $field)
		{
			$value = isset($submitted[(int) $field['field_id']]) ? trim((string) $submitted[(int) $field['field_id']]) : '';
			if (!empty($field['field_required']) && $value === '')
			{
				$errors[] = $this->language->lang('MARKETPLACE_CUSTOM_FIELD_REQUIRED', $field['field_label']);
			}
		}
	}

	private function save_custom_field_values($ad_id, $cat_id, array $submitted)
	{
		$ad_id = (int) $ad_id;
		if ($ad_id <= 0 || !$this->custom_fields_available()) { return; }
		$fields = $this->get_category_custom_fields((int) $cat_id);
		$this->db->sql_query('DELETE FROM ' . $this->table_ad_field_values . ' WHERE ad_id = ' . $ad_id);
		foreach ($fields as $field)
		{
			$field_id = (int) $field['field_id'];
			$value = isset($submitted[$field_id]) ? trim((string) $submitted[$field_id]) : '';
			if ($value === '') { continue; }
			$sql_ary = ['ad_id' => $ad_id, 'field_id' => $field_id, 'field_value' => $value];
			$this->db->sql_query('INSERT INTO ' . $this->table_ad_field_values . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
		}
	}

	private function get_ad_custom_fields_for_display($ad_id)
	{
		$ad_id = (int) $ad_id;
		if ($ad_id <= 0 || !$this->custom_fields_available()) { return []; }
		$sql = 'SELECT f.field_label, v.field_value FROM ' . $this->table_ad_field_values . ' v INNER JOIN ' . $this->table_category_fields . ' f ON f.field_id = v.field_id WHERE v.ad_id = ' . $ad_id . ' ORDER BY f.field_order ASC, f.field_id ASC';
		$result = $this->db->sql_query($sql);
		$rows = [];
		while ($row = $this->db->sql_fetchrow($result)) { $rows[] = $row; }
		$this->db->sql_freeresult($result);
		return $rows;
	}

	private function get_more_ads_from_user($user_id, $current_ad_id, $limit = 6)
	{
		$user_id = (int) $user_id;
		$current_ad_id = (int) $current_ad_id;
		$limit = max(1, min(12, (int) $limit));

		if ($user_id <= 0)
		{
			return [];
		}

		$sql = 'SELECT a.*, u.username, u.user_colour, c.cat_name
				FROM ' . $this->table_ads . ' a
				LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = a.user_id
				LEFT JOIN ' . $this->table_cats . ' c ON c.cat_id = a.cat_id
				WHERE a.user_id = ' . $user_id . '
					AND a.ad_id <> ' . $current_ad_id . '
					AND ' . $this->public_ads_where('a') . '
				ORDER BY a.ad_last_bumped DESC, a.ad_created DESC';
		$result = $this->db->sql_query_limit($sql, $limit);

		$ads = [];
		foreach ($this->fetch_ad_rows($result) as $row)
		{
			$row['U_VIEW'] = $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => (int) $row['ad_id']]);
			$row['U_POSTER'] = \append_sid("{$this->root_path}memberlist.{$this->php_ext}", ['mode' => 'viewprofile', 'u' => (int) $row['user_id']]);
			$row['AD_PRICE_DISPLAY'] = $this->format_price($row);
			$row['MAIN_IMAGE'] = $this->get_main_image((int) $row['ad_id']);
			$this->prepare_ad_for_display($row);
			$ads[] = $row;
		}
		$this->db->sql_freeresult($result);

		return $ads;
	}

	/**
	 * Active ads from the same category, closest in price first; the seller's own
	 * ads are excluded because they already appear in "More ads from this seller".
	 *
	 * @param array $ad    Current ad
	 * @param int   $limit
	 * @return array
	 */
	private function get_similar_ads(array $ad, $limit = 4)
	{
		if ((isset($this->config['marketplace_similar_ads']) && empty($this->config['marketplace_similar_ads'])) || empty($ad['cat_id']))
		{
			return [];
		}

		$price = isset($ad['ad_price_cents']) ? (int) $ad['ad_price_cents'] : 0;
		$recent = $this->column_exists($this->table_ads, 'ad_last_bumped')
			? 'CASE WHEN a.ad_last_bumped > a.ad_created THEN a.ad_last_bumped ELSE a.ad_created END DESC'
			: 'a.ad_created DESC';
		$order = ($price > 0 && $this->column_exists($this->table_ads, 'ad_price_cents'))
			? 'CASE WHEN a.ad_price_cents > 0 THEN 0 ELSE 1 END ASC, ABS(a.ad_price_cents - ' . $price . ') ASC, ' . $recent
			: $recent;

		$sql = 'SELECT a.*, u.username, u.user_colour, c.cat_name
				FROM ' . $this->table_ads . ' a
				LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = a.user_id
				LEFT JOIN ' . $this->table_cats . ' c ON c.cat_id = a.cat_id
				WHERE a.cat_id = ' . (int) $ad['cat_id'] . '
					AND a.ad_id <> ' . (int) $ad['ad_id'] . '
					AND a.user_id <> ' . (int) $ad['user_id'] . '
					AND ' . $this->active_ads_where('a') . '
				ORDER BY ' . $order;
		$result = $this->db->sql_query_limit($sql, max(1, min(12, (int) $limit)));

		$ads = [];
		foreach ($this->fetch_ad_rows($result) as $row)
		{
			$row['U_VIEW'] = $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => (int) $row['ad_id']]);
			$row['U_POSTER'] = $this->helper->route('mundophpbb_marketplace_seller', ['user_id' => (int) $row['user_id']]);
			$row['AD_PRICE_DISPLAY'] = $this->format_price($row);
			$row['MAIN_IMAGE'] = $this->get_main_image((int) $row['ad_id']);
			$this->prepare_ad_for_display($row);
			$ads[] = $row;
		}
		$this->db->sql_freeresult($result);

		return $ads;
	}

	/**
	 * Minutes a new account still has to wait before publishing another ad (0 = may publish).
	 * Moderators and accounts older than marketplace_newuser_days are never limited.
	 */
	private function get_new_account_wait_minutes()
	{
		$days = isset($this->config['marketplace_newuser_days']) ? (int) $this->config['marketplace_newuser_days'] : 0;
		$per_hour = isset($this->config['marketplace_newuser_ads_per_hour']) ? (int) $this->config['marketplace_newuser_ads_per_hour'] : 0;
		$user_id = (int) $this->user->data['user_id'];

		if ($days <= 0 || $per_hour <= 0 || $user_id === ANONYMOUS || $this->auth->acl_get('m_marketplace_edit'))
		{
			return 0;
		}

		$now = time();
		if ((int) $this->user->data['user_regdate'] <= $now - ($days * 86400))
		{
			return 0;
		}

		$sql = 'SELECT ad_created FROM ' . $this->table_ads . '
			WHERE user_id = ' . $user_id . '
				AND ad_status <> 5
				AND ad_created > ' . ($now - 3600) . '
			ORDER BY ad_created DESC';
		$result = $this->db->sql_query_limit($sql, $per_hour);
		$times = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$times[] = (int) $row['ad_created'];
		}
		$this->db->sql_freeresult($result);

		if (count($times) < $per_hour)
		{
			return 0;
		}

		// The oldest of the last N ads decides when a slot frees up.
		$free_at = min($times) + 3600;
		return max(1, (int) ceil(($free_at - $now) / 60));
	}

	/**
	 * 0 = off, 1 = send the new ad to moderation, 2 = refuse it.
	 */
	private function duplicate_action()
	{
		$action = isset($this->config['marketplace_duplicate_action']) ? (int) $this->config['marketplace_duplicate_action'] : 0;
		return in_array($action, [0, 1, 2], true) ? $action : 0;
	}

	/**
	 * Comparable form of a title: case and accents folded, punctuation dropped.
	 */
	private function normalize_title_for_duplicates($title)
	{
		$title = html_entity_decode((string) $title, ENT_QUOTES, 'UTF-8');
		$title = function_exists('mb_strtolower') ? mb_strtolower($title, 'UTF-8') : strtolower($title);
		$title = strtr($title, [
			'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
			'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
			'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
			'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
			'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
			'ç' => 'c', 'ñ' => 'n', 'ß' => 'ss',
		]);
		$title = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $title);
		return trim(preg_replace('/\s+/u', ' ', (string) $title));
	}

	/**
	 * Another live ad (pending or active) of the same member with the same or a nearly identical title.
	 *
	 * @return array|false ad_id / ad_title of the existing ad
	 */
	private function find_duplicate_ad($user_id, $title, $exclude_ad_id = 0)
	{
		if ($this->duplicate_action() === 0 || $this->auth->acl_get('m_marketplace_edit'))
		{
			return false;
		}

		$needle = $this->normalize_title_for_duplicates($title);
		if ($needle === '')
		{
			return false;
		}

		$sql = 'SELECT ad_id, ad_title FROM ' . $this->table_ads . '
			WHERE user_id = ' . (int) $user_id . '
				AND ad_status IN (0, 1, 6)
				AND ad_id <> ' . (int) $exclude_ad_id . '
			ORDER BY ad_created DESC';
		$result = $this->db->sql_query_limit($sql, 300);
		$found = false;
		while ($row = $this->db->sql_fetchrow($result))
		{
			$other = $this->normalize_title_for_duplicates($row['ad_title']);
			if ($other === '')
			{
				continue;
			}
			if ($other === $needle)
			{
				$found = $row;
				break;
			}
			// Nearly identical (a typo): only for titles long enough to be meaningful, and never
			// when the numbers differ ("aro 26" / "aro 29", "iPhone 12" / "iPhone 13" are other products).
			if (strlen($needle) >= 12 && strlen($other) >= 12 && abs(strlen($needle) - strlen($other)) <= 4
				&& preg_replace('/\D+/', ' ', $needle) === preg_replace('/\D+/', ' ', $other))
			{
				similar_text($needle, $other, $percent);
				if ($percent >= 92)
				{
					$found = $row;
					break;
				}
			}
		}
		$this->db->sql_freeresult($result);

		return $found;
	}

	private function drafts_enabled()
	{
		return !isset($this->config['marketplace_drafts_enabled']) || !empty($this->config['marketplace_drafts_enabled']);
	}

	private function drafts_max()
	{
		return max(1, isset($this->config['marketplace_drafts_max']) ? (int) $this->config['marketplace_drafts_max'] : 5);
	}

	private function count_user_drafts($user_id)
	{
		$result = $this->db->sql_query('SELECT COUNT(ad_id) AS total FROM ' . $this->table_ads . ' WHERE user_id = ' . (int) $user_id . ' AND ad_status = 5');
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		return $total;
	}

	/**
	 * Turn a draft into a real ad: same approval rules as a new ad, publication date = now
	 * (so saved-search alerts and "newest" sorting treat it as new), and the usual
	 * notifications to followers or moderators.
	 *
	 * @return int New status (0 pending, 1 active)
	 */
	private function publish_draft($ad_id, $cat_id, $category, $has_forbidden_terms, $ad_title, $now, $expires)
	{
		$status = ($this->config['marketplace_require_approval'] || !empty($category['cat_require_approval']) || $has_forbidden_terms) ? 0 : 1;
		$sql_ary = $this->filter_existing_ad_columns([
			'ad_status'      => $status,
			'ad_created'     => $now,
			'ad_updated'     => $now,
			'ad_expires'     => ($status === 1) ? $expires : 0,
			'ad_approved_at' => ($status === 1) ? $now : 0,
			'ad_approved_by' => ($status === 1) ? (int) $this->user->data['user_id'] : 0,
		]);
		$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . ' WHERE ad_id = ' . (int) $ad_id . ' AND ad_status = 5');

		if ($status === 1)
		{
			$this->notify_followers_new_ad((int) $ad_id, (int) $this->user->data['user_id'], $ad_title);
		}
		else
		{
			$this->notify_admins_pending_ad((int) $ad_id, $ad_title, (int) $this->user->data['user_id']);
		}

		return $status;
	}

	/**
	 * Tell members who favorited an ad that its price went down.
	 *
	 * Only for ads that stay public, priced (fixed or negotiable) before and after,
	 * with a drop of at least 1%. Each member gets at most one alert per ad every
	 * 24 hours (checked against the notifications table).
	 *
	 * @param array $old Ad row before the edit
	 * @param array $new Columns written by the edit
	 * @return int Number of members notified
	 */
	private function price_history_table()
	{
		return preg_replace('/marketplace_ads$/', 'marketplace_price_history', $this->table_ads);
	}

	private function comparable_price(array $ad)
	{
		return in_array((int) ($ad['ad_price_type'] ?? 0), [1, 2], true) && (int) ($ad['ad_price_cents'] ?? 0) > 0 && !empty($ad['ad_currency']);
	}

	private function record_price_change(array $old, array $new)
	{
		if (empty($this->config['marketplace_enable_price']) || (int) $old['ad_status'] !== 1 || !$this->comparable_price($old) || !$this->comparable_price($new)
			|| $old['ad_currency'] !== $new['ad_currency'] || (int) $old['ad_price_cents'] === (int) $new['ad_price_cents'])
		{
			return;
		}
		$table = $this->price_history_table();
		if (!$this->db_tools_table_exists($table))
		{
			return;
		}
		$data = [
			'ad_id' => (int) $old['ad_id'],
			'old_cents' => (int) $old['ad_price_cents'],
			'new_cents' => (int) $new['ad_price_cents'],
			'currency' => (string) $new['ad_currency'],
			'change_time' => time(),
		];
		$this->db->sql_query('INSERT INTO ' . $table . ' ' . $this->db->sql_build_array('INSERT', $data));
	}

	private function get_price_history(array $ad)
	{
		if (empty($this->config['marketplace_enable_price']) || (int) $ad['ad_status'] !== 1 || !$this->comparable_price($ad))
		{
			return [];
		}
		$table = $this->price_history_table();
		if (!$this->db_tools_table_exists($table))
		{
			return [];
		}
		$sql = 'SELECT old_cents, new_cents, change_time FROM ' . $table . ' WHERE ad_id = ' . (int) $ad['ad_id'] . " AND currency = '" . $this->db->sql_escape($ad['ad_currency']) . "' ORDER BY history_id DESC";
		$result = $this->db->sql_query_limit($sql, 30);
		$rows = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[] = $row;
		}
		$this->db->sql_freeresult($result);
		if (!$rows)
		{
			return [];
		}
		$current = (int) $ad['ad_price_cents'];
		$minimum = $maximum = $current;
		foreach ($rows as $row)
		{
			$minimum = min($minimum, (int) $row['old_cents'], (int) $row['new_cents']);
			$maximum = max($maximum, (int) $row['old_cents'], (int) $row['new_cents']);
		}
		$items = [];
		foreach ($rows as $row)
		{
			$old = (int) $row['old_cents'];
			$new = (int) $row['new_cents'];
			$items[] = [
				'DATE' => $this->user->format_date((int) $row['change_time']),
				'OLD' => $ad['ad_currency'] . ' ' . $this->format_price_amount($old),
				'NEW' => $ad['ad_currency'] . ' ' . $this->format_price_amount($new),
				'WIDTH' => max(1, (int) round(100 * ($new / $maximum))),
				'CHANGE' => round(100 * (($new - $old) / $old), 1),
			];
		}
		return [
			'ITEMS' => $items,
			'MINIMUM' => $ad['ad_currency'] . ' ' . $this->format_price_amount($minimum),
			'CURRENT' => $ad['ad_currency'] . ' ' . $this->format_price_amount($current),
		];
	}

	private function notify_price_drop(array $old, array $new)
	{
		if ((isset($this->config['marketplace_price_drop_alerts']) && empty($this->config['marketplace_price_drop_alerts']))
			|| empty($this->config['marketplace_enable_price'])
			|| !isset($new['ad_price_cents'], $old['ad_price_cents'])
			|| (int) $old['ad_status'] !== 1
			|| !$this->db_tools_table_exists($this->table_favorites))
		{
			return 0;
		}

		$old_cents = (int) $old['ad_price_cents'];
		$new_cents = (int) $new['ad_price_cents'];
		$old_type = isset($old['ad_price_type']) ? (int) $old['ad_price_type'] : 2;
		$new_type = isset($new['ad_price_type']) ? (int) $new['ad_price_type'] : $old_type;
		if (!in_array($old_type, [1, 2], true) || !in_array($new_type, [1, 2], true) || $old_cents <= 0 || $new_cents <= 0 || $new_cents >= $old_cents)
		{
			return 0;
		}

		$percent = (int) floor((($old_cents - $new_cents) / $old_cents) * 100);
		if ($percent < 1)
		{
			return 0;
		}

		$ad_id = (int) $old['ad_id'];
		$seller_id = (int) $old['user_id'];
		$now = time();

		// Members already told about this ad in the last 24 hours.
		$recent = [];
		$result = $this->db->sql_query('SELECT user_id FROM ' . $this->table_notifications . "
			WHERE notification_type = 'price_drop' AND ad_id = " . $ad_id . ' AND notification_time > ' . ($now - 86400));
		while ($row = $this->db->sql_fetchrow($result))
		{
			$recent[(int) $row['user_id']] = true;
		}
		$this->db->sql_freeresult($result);

		$sql = 'SELECT f.user_id, u.username, u.user_email, u.user_lang
			FROM ' . $this->table_favorites . ' f
			INNER JOIN ' . USERS_TABLE . ' u ON u.user_id = f.user_id
			WHERE f.ad_id = ' . $ad_id . '
				AND f.user_id <> ' . $seller_id . '
				AND ' . $this->db->sql_in_set('u.user_type', [USER_INACTIVE, USER_IGNORE], true);
		$result = $this->db->sql_query_limit($sql, 500);
		$members = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		$currency = !empty($new['ad_currency']) ? $new['ad_currency'] : (!empty($old['ad_currency']) ? $old['ad_currency'] : $this->config['marketplace_currency_default']);
		$old_display = $currency . ' ' . $this->format_price_amount($old_cents);
		$new_display = $currency . ' ' . $this->format_price_amount($new_cents);
		$title = isset($new['ad_title']) ? $new['ad_title'] : $old['ad_title'];
		$send_email = (!isset($this->config['marketplace_price_drop_email']) || !empty($this->config['marketplace_price_drop_email'])) && !empty($this->config['email_enable']);
		$plain = function ($text) {
			return html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8');
		};

		$sent = 0;
		foreach ($members as $member)
		{
			$user_id = (int) $member['user_id'];
			if (isset($recent[$user_id]))
			{
				continue;
			}

			$this->add_notification($user_id, $ad_id, 'price_drop',
				$this->language->lang('MARKETPLACE_PRICE_DROP_TITLE', $percent),
				$this->language->lang('MARKETPLACE_PRICE_DROP_MESSAGE', $title, $old_display, $new_display));

			if ($send_email)
			{
				$this->send_marketplace_email($member['user_email'], $member['username'], '@mundophpbb_marketplace/marketplace_price_drop', [
					'USERNAME'  => $plain($member['username']),
					'SITENAME'  => $plain(isset($this->config['sitename']) ? $this->config['sitename'] : ''),
					'AD_TITLE'  => $plain($title),
					'OLD_PRICE' => $plain($old_display),
					'NEW_PRICE' => $plain($new_display),
					'PERCENT'   => $percent,
					'AD_URL'    => \generate_board_url() . '/app.php/marketplace/ad/' . $ad_id,
				], (string) $member['user_lang']);
			}
			$sent++;
		}

		return $sent;
	}

	private function get_ad_images($ad_id)
	{
		$sql = 'SELECT * FROM ' . $this->table_images . ' WHERE ad_id = ' . (int) $ad_id . ' ORDER BY image_is_main DESC, image_order ASC';
		$result = $this->db->sql_query($sql);
		$images = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$row['SRC'] = $this->get_image_url((int) $row['image_id'], (string) $row['image_filename']);
			$row['THUMB'] = $this->get_image_url((int) $row['image_id'], (string) $row['image_filename'], true);
			$row['S_IS_MAIN'] = !empty($row['image_is_main']);
			$images[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $images;
	}

	/**
	 * Decide whether this request is a new view of the ad.
	 *
	 * Logged-in members are identified by user id, guests by IP + user agent.
	 * Bots (phpBB's bot list or a crawler user agent) are ignored. Each visitor
	 * counts once per ad every 24 hours. Without the views table (migration not
	 * run yet) every non-bot request counts, as before.
	 *
	 * @param int $ad_id
	 * @return bool
	 */
	private function should_count_view($ad_id)
	{
		if (!empty($this->user->data['is_bot']))
		{
			return false;
		}

		$agent = (string) $this->request->header('User-Agent', '');
		if ($agent === '' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|curl|wget|python|headless|monitor/i', $agent))
		{
			return false;
		}

		if (!$this->db_tools_table_exists($this->table_ad_views))
		{
			return true;
		}

		$user_id = (int) $this->user->data['user_id'];
		$viewer = ($user_id !== ANONYMOUS) ? 'u:' . $user_id : 'g:' . (string) $this->user->ip . '|' . $agent;
		$hash = md5($viewer);
		$now = time();

		$sql = 'SELECT view_time
			FROM ' . $this->table_ad_views . '
			WHERE ad_id = ' . (int) $ad_id . "
				AND viewer_hash = '" . $this->db->sql_escape($hash) . "'";
		$result = $this->db->sql_query_limit($sql, 1);
		$last = $this->db->sql_fetchfield('view_time');
		$this->db->sql_freeresult($result);

		if ($last !== false && (int) $last > $now - 86400)
		{
			return false;
		}

		if ($last !== false)
		{
			$this->db->sql_query('UPDATE ' . $this->table_ad_views . ' SET view_time = ' . $now . '
				WHERE ad_id = ' . (int) $ad_id . " AND viewer_hash = '" . $this->db->sql_escape($hash) . "'");
		}
		else
		{
			// A parallel request may have inserted the same row; a duplicate key just means "already counted".
			$this->db->sql_return_on_error(true);
			$inserted = $this->db->sql_query('INSERT INTO ' . $this->table_ad_views . ' ' . $this->db->sql_build_array('INSERT', [
				'ad_id' => (int) $ad_id,
				'viewer_hash' => $hash,
				'view_time' => $now,
			]));
			$this->db->sql_return_on_error(false);
			if (!$inserted)
			{
				return false;
			}
		}

		return true;
	}

	/**
	 * Image URL with a stable cache-busting token (derived from the stored file name,
	 * which changes on every upload), so browsers can actually use the 7-day cache.
	 */
	private function get_image_url($image_id, $filename = '', $thumbnail = false)
	{
		$params = [
			'image_id' => (int) $image_id,
			'v' => $filename !== '' ? substr(md5((string) $filename), 0, 8) : (int) $image_id,
		];
		if ($thumbnail)
		{
			$params['size'] = 'thumb';
		}

		return $this->helper->route('mundophpbb_marketplace_image', $params);
	}

	private function get_status_lang($status)
	{
		$status_keys = [
			0 => 'MARKETPLACE_STATUS_PENDING',
			1 => 'MARKETPLACE_STATUS_ACTIVE',
			2 => 'MARKETPLACE_STATUS_SOLD',
			3 => 'MARKETPLACE_STATUS_EXPIRED',
			4 => 'MARKETPLACE_STATUS_HIDDEN',
			5 => 'MARKETPLACE_STATUS_DRAFT',
			6 => 'MARKETPLACE_STATUS_PAUSED',
		];

		$key = isset($status_keys[(int) $status]) ? $status_keys[(int) $status] : 'MARKETPLACE_STATUS_UNKNOWN';
		return $this->language->lang($key);
	}

	private function image_not_found_response()
	{
		return new \Symfony\Component\HttpFoundation\Response('', 404, [
			'Cache-Control' => 'no-store',
			'X-Content-Type-Options' => 'nosniff',
		]);
	}

	private function image_placeholder_response()
	{
		$this->language->add_lang('common', 'mundophpbb/marketplace');
		$text = htmlspecialchars($this->language->lang('MARKETPLACE_IMAGE_UNAVAILABLE'), ENT_XML1, 'UTF-8');
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="640" height="420" viewBox="0 0 640 420" role="img" aria-label="' . $text . '"><rect width="640" height="420" rx="18" fill="#f1f3f5"/><path d="M156 294l92-112 72 86 48-58 116 84H156z" fill="#d2d7de"/><circle cx="410" cy="142" r="36" fill="#d2d7de"/><text x="320" y="355" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="24" fill="#6b7280">' . $text . '</text></svg>';

		$response = new \Symfony\Component\HttpFoundation\Response($svg, 200);
		$response->headers->set('Content-Type', 'image/svg+xml; charset=UTF-8');
		$response->headers->set('X-Content-Type-Options', 'nosniff');
		$response->headers->set('Cache-Control', 'private, no-cache');

		return $response;
	}

	private function is_safe_image_filename($filename)
	{
		return $filename !== '' && basename($filename) === $filename && (bool) preg_match('/^[A-Za-z0-9_.-]+\.(jpe?g|png|gif|webp)$/i', $filename);
	}

	private function detect_image_mime($path)
	{
		$info = @getimagesize($path);
		if (!is_array($info) || empty($info['mime']))
		{
			return '';
		}

		$allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
		return in_array($info['mime'], $allowed, true) ? $info['mime'] : '';
	}

	private function ensure_upload_path()
	{
		if (!is_dir($this->upload_path))
		{
			@mkdir($this->upload_path, 0755, true);
		}

		if (is_dir($this->upload_path) && !file_exists($this->upload_path . 'index.htm'))
		{
			@file_put_contents($this->upload_path . 'index.htm', '');
		}

		$htaccess = $this->upload_path . '.htaccess';
		if (is_dir($this->upload_path) && !file_exists($htaccess))
		{
			@file_put_contents($htaccess, "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
		}
	}

	private function render_description($text)
	{
		$text = \censor_text($text);
		return nl2br(\make_clickable($text));
	}

	/**
	 * Handle multiple image uploads.
	 * Returns array of saved filenames.
	 */
	private function handle_image_uploads(&$errors, $available_slots = null)
	{
		$this->ensure_upload_path();

		$allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
		$max_size = 2 * 1024 * 1024;

		$files = $this->request->variable(
			'images',
			['name' => ['']],
			true,
			\phpbb\request\request_interface::FILES
		);
		$saved = [];

		if (empty($files) || !isset($files['name']) || !is_array($files['name']))
		{
			return $saved;
		}

		foreach (['name', 'type', 'tmp_name', 'error', 'size'] as $key)
		{
			if (!isset($files[$key]) || !is_array($files[$key]))
			{
				$files[$key] = [];
			}
		}

		$attempts = $this->count_upload_attempts($files);
		if ($attempts === 0)
		{
			return $saved;
		}

		$max_allowed = (int) $this->config['marketplace_max_images'];
		$available_slots = ($available_slots === null) ? $max_allowed : min($max_allowed, max(0, (int) $available_slots));
		if ($available_slots <= 0 || $attempts > $available_slots)
		{
			$errors[] = $this->language->lang('MARKETPLACE_IMAGE_LIMIT_REACHED', $max_allowed);
			return $saved;
		}

		$count = count($files['name']);
		for ($i = 0; $i < $count; $i++)
		{
			$name = isset($files['name'][$i]) ? (string) $files['name'][$i] : '';
			$tmp  = isset($files['tmp_name'][$i]) ? (string) $files['tmp_name'][$i] : '';
			$error = isset($files['error'][$i]) ? (int) $files['error'][$i] : UPLOAD_ERR_NO_FILE;
			$size = isset($files['size'][$i]) ? (int) $files['size'][$i] : 0;

			if ($error === UPLOAD_ERR_NO_FILE || ($name === '' && $tmp === ''))
			{
				continue;
			}

			if ($error !== UPLOAD_ERR_OK)
			{
				$errors[] = $this->language->lang('MARKETPLACE_IMAGE_UPLOAD_FAILED', $name);
				continue;
			}

			$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
			if (!in_array($ext, $allowed_exts, true))
			{
				$errors[] = $this->language->lang('MARKETPLACE_INVALID_IMAGE_EXT', $name);
				continue;
			}
			if ($size > $max_size)
			{
				$errors[] = $this->language->lang('MARKETPLACE_IMAGE_TOO_BIG', $name);
				continue;
			}

			if (!@getimagesize($tmp))
			{
				$errors[] = $this->language->lang('MARKETPLACE_INVALID_IMAGE_EXT', $name);
				continue;
			}

			// Refuse huge pixel counts before GD tries to decode them.
			if (!$this->image_processor->has_safe_dimensions($tmp))
			{
				$errors[] = $this->language->lang('MARKETPLACE_IMAGE_TOO_BIG', $name);
				continue;
			}

			$new_name = 'mp_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
			$dest = $this->upload_path . $new_name;

			if (@move_uploaded_file($tmp, $dest))
			{
				// Strip EXIF/GPS, fix orientation, cap size, then build the listing thumbnail.
				$this->image_processor->optimise($dest);
				$this->image_processor->thumbnail($this->upload_path, $new_name);
				$saved[] = $new_name;
			}
			else
			{
				$errors[] = $this->language->lang('MARKETPLACE_IMAGE_UPLOAD_FAILED', $name);
			}
		}

		return $saved;
	}

	private function count_upload_attempts($files)
	{
		$count = isset($files['name']) && is_array($files['name']) ? count($files['name']) : 0;
		$attempts = 0;
		for ($i = 0; $i < $count; $i++)
		{
			$name = isset($files['name'][$i]) ? (string) $files['name'][$i] : '';
			$tmp = isset($files['tmp_name'][$i]) ? (string) $files['tmp_name'][$i] : '';
			$error = isset($files['error'][$i]) ? (int) $files['error'][$i] : UPLOAD_ERR_NO_FILE;
			if ($error !== UPLOAD_ERR_NO_FILE && ($name !== '' || $tmp !== ''))
			{
				$attempts++;
			}
		}
		return $attempts;
	}

	private function cleanup_uploaded_images($filenames)
	{
		foreach ($filenames as $filename)
		{
			if (!$this->is_safe_image_filename($filename))
			{
				continue;
			}
			$path = $this->upload_path . $filename;
			if (file_exists($path))
			{
				@unlink($path);
			}
			$this->image_processor->delete_thumbnail($this->upload_path, $filename);
		}
	}

	private function save_ad_images($ad_id, $filenames, $is_edit = false)
	{
		$order = $this->get_next_image_order($ad_id);
		$has_main = $this->ad_has_main_image($ad_id);
		foreach ($filenames as $idx => $filename)
		{
			$is_main = (!$has_main && $idx === 0) ? 1 : 0;
			$sql_ary = [
				'ad_id'          => $ad_id,
				'image_filename' => $filename,
				'image_order'    => $order,
				'image_is_main'  => $is_main,
			];
			$this->db->sql_query('INSERT INTO ' . $this->table_images . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
			if ($is_main)
			{
				$has_main = true;
			}
			$order += 10;
		}
	}

	private function get_requested_image_ids($field)
	{
		$ids = $this->request->variable($field, [0]);
		if (!is_array($ids))
		{
			return [];
		}
		$clean = [];
		foreach ($ids as $id)
		{
			$id = (int) $id;
			if ($id > 0)
			{
				$clean[$id] = $id;
			}
		}
		return array_values($clean);
	}

	private function get_image_count($ad_id)
	{
		$sql = 'SELECT COUNT(*) AS cnt FROM ' . $this->table_images . ' WHERE ad_id = ' . (int) $ad_id;
		$result = $this->db->sql_query($sql);
		$count = (int) $this->db->sql_fetchfield('cnt');
		$this->db->sql_freeresult($result);
		return $count;
	}

	private function count_existing_images($ad_id, $image_ids)
	{
		if (empty($image_ids))
		{
			return 0;
		}
		$sql = 'SELECT COUNT(*) AS cnt FROM ' . $this->table_images . '
			WHERE ad_id = ' . (int) $ad_id . '
			AND ' . $this->db->sql_in_set('image_id', array_map('intval', $image_ids));
		$result = $this->db->sql_query($sql);
		$count = (int) $this->db->sql_fetchfield('cnt');
		$this->db->sql_freeresult($result);
		return $count;
	}

	private function get_next_image_order($ad_id)
	{
		$sql = 'SELECT MAX(image_order) AS max_order FROM ' . $this->table_images . ' WHERE ad_id = ' . (int) $ad_id;
		$result = $this->db->sql_query($sql);
		$max = (int) $this->db->sql_fetchfield('max_order');
		$this->db->sql_freeresult($result);
		return $max + 10;
	}

	private function update_image_order($ad_id, array $image_ids)
	{
		$order = 10;
		foreach ($image_ids as $image_id)
		{
			$image_id = (int) $image_id;
			if ($image_id <= 0)
			{
				continue;
			}

			$sql = 'UPDATE ' . $this->table_images . '
				SET image_order = ' . (int) $order . '
				WHERE ad_id = ' . (int) $ad_id . '
					AND image_id = ' . (int) $image_id;
			$this->db->sql_query($sql);
			$order += 10;
		}
	}

	private function ad_has_main_image($ad_id)
	{
		$sql = 'SELECT COUNT(*) AS cnt FROM ' . $this->table_images . ' WHERE ad_id = ' . (int) $ad_id . ' AND image_is_main = 1';
		$result = $this->db->sql_query($sql);
		$count = (int) $this->db->sql_fetchfield('cnt');
		$this->db->sql_freeresult($result);
		return $count > 0;
	}

	private function set_main_image($ad_id, $image_id)
	{
		$sql = 'SELECT image_id FROM ' . $this->table_images . ' WHERE ad_id = ' . (int) $ad_id . ' AND image_id = ' . (int) $image_id;
		$result = $this->db->sql_query($sql);
		$exists = (int) $this->db->sql_fetchfield('image_id');
		$this->db->sql_freeresult($result);
		if (!$exists)
		{
			return;
		}

		$this->db->sql_query('UPDATE ' . $this->table_images . ' SET image_is_main = 0 WHERE ad_id = ' . (int) $ad_id);
		$this->db->sql_query('UPDATE ' . $this->table_images . ' SET image_is_main = 1 WHERE ad_id = ' . (int) $ad_id . ' AND image_id = ' . (int) $image_id);
	}

	private function ensure_main_image($ad_id)
	{
		if ($this->ad_has_main_image($ad_id))
		{
			return;
		}

		$sql = 'SELECT image_id FROM ' . $this->table_images . ' WHERE ad_id = ' . (int) $ad_id . ' ORDER BY image_order ASC, image_id ASC';
		$result = $this->db->sql_query_limit($sql, 1);
		$image_id = (int) $this->db->sql_fetchfield('image_id');
		$this->db->sql_freeresult($result);
		if ($image_id > 0)
		{
			$this->set_main_image($ad_id, $image_id);
		}
	}

	private function delete_ad_image($ad_id, $image_id)
	{
		$sql = 'SELECT image_filename FROM ' . $this->table_images . ' WHERE ad_id = ' . (int) $ad_id . ' AND image_id = ' . (int) $image_id;
		$result = $this->db->sql_query($sql);
		$filename = (string) $this->db->sql_fetchfield('image_filename');
		$this->db->sql_freeresult($result);

		if ($filename !== '' && $this->is_safe_image_filename($filename))
		{
			$path = $this->upload_path . $filename;
			if (file_exists($path))
			{
				@unlink($path);
			}
			$this->image_processor->delete_thumbnail($this->upload_path, $filename);
		}

		$this->db->sql_query('DELETE FROM ' . $this->table_images . ' WHERE ad_id = ' . (int) $ad_id . ' AND image_id = ' . (int) $image_id);
	}

	private function delete_ad_images($ad_id)
	{
		$images = $this->get_ad_images($ad_id);
		foreach ($images as $img)
		{
			$filename = (string) $img['image_filename'];
			if (!$this->is_safe_image_filename($filename))
			{
				continue;
			}

			$path = $this->upload_path . $filename;
			if (file_exists($path))
			{
				@unlink($path);
			}
			$this->image_processor->delete_thumbnail($this->upload_path, $filename);
		}
		$this->db->sql_query('DELETE FROM ' . $this->table_images . ' WHERE ad_id = ' . (int) $ad_id);
	}


	private function validate_category_requirements($category, $ad_type, $ad_price_type, $ad_price_cents, $ad_location, $ad_phone, &$errors)
	{
		if (!$this->category_allows_type($category, (int) $ad_type))
		{
			$errors[] = $this->language->lang('MARKETPLACE_CAT_TYPE_NOT_ALLOWED');
		}

		if (!empty($category['cat_require_price']) && !empty($this->config['marketplace_enable_price']) && (!isset($category['cat_allow_price']) || (int) $category['cat_allow_price']))
		{
			if (in_array((int) $ad_price_type, [3, 4], true) || (int) $ad_price_cents <= 0)
			{
				$errors[] = $this->language->lang('MARKETPLACE_CAT_PRICE_REQUIRED');
			}
		}

		if (!empty($category['cat_require_location']) && \utf8_clean_string($ad_location) === '')
		{
			$errors[] = $this->language->lang('MARKETPLACE_CAT_LOCATION_REQUIRED');
		}

		if (!empty($category['cat_require_phone']) && \utf8_clean_string($ad_phone) === '')
		{
			$errors[] = $this->language->lang('MARKETPLACE_CAT_PHONE_REQUIRED');
		}
	}


	private function category_allows_type($category, $type)
	{
		if (!$category || !isset($category['cat_allowed_types']) || trim((string) $category['cat_allowed_types']) === '')
		{
			return true;
		}

		$allowed = array_map('intval', explode(',', (string) $category['cat_allowed_types']));
		return in_array((int) $type, $allowed, true);
	}

	private function category_allows_images($cat_id)
	{
		if ((int) $cat_id <= 0)
		{
			return true;
		}

		$category = $this->get_category((int) $cat_id);
		return !$category || !isset($category['cat_allow_images']) || (int) $category['cat_allow_images'];
	}

	private function next_bump_time($ad)
	{
		$interval = max(0, (int) $this->config['marketplace_bump_interval_days']) * 86400;
		if ($interval <= 0)
		{
			return 0;
		}

		$last = !empty($ad['ad_last_bumped']) ? (int) $ad['ad_last_bumped'] : (int) $ad['ad_created'];
		return $last + $interval;
	}

	private function can_bump_ad($ad)
	{
		if (empty($this->config['marketplace_allow_bump']) || (int) $ad['ad_status'] !== 1)
		{
			return false;
		}

		$is_owner = ((int) $ad['user_id'] === (int) $this->user->data['user_id']) && (int) $this->user->data['user_id'] !== ANONYMOUS;
		if (!(($is_owner && ($this->auth->acl_get('u_marketplace_bump_own') || $this->auth->acl_get('u_marketplace_edit_own'))) || $this->auth->acl_get('m_marketplace_edit')))
		{
			return false;
		}

		if ($this->auth->acl_get('m_marketplace_edit'))
		{
			return true;
		}

		$next_bump = $this->next_bump_time($ad);
		return $next_bump <= time();
	}

	private function can_feature_ad($ad)
	{
		return (!isset($this->config['marketplace_allow_featured']) || !empty($this->config['marketplace_allow_featured'])) && (int) $ad['ad_status'] === 1 && ($this->auth->acl_get('m_marketplace_feature') || $this->auth->acl_get('m_marketplace_edit')) && (empty($ad['ad_featured_until']) || (int) $ad['ad_featured_until'] < time());
	}

	private function can_unfeature_ad($ad)
	{
		return (!isset($this->config['marketplace_allow_featured']) || !empty($this->config['marketplace_allow_featured'])) && ($this->auth->acl_get('m_marketplace_feature') || $this->auth->acl_get('m_marketplace_edit')) && !empty($ad['ad_featured_until']) && (int) $ad['ad_featured_until'] >= time();
	}

	private function can_boost_ad($ad)
	{
		return (!isset($this->config['marketplace_allow_boosted']) || !empty($this->config['marketplace_allow_boosted'])) && (int) $ad['ad_status'] === 1 && ($this->auth->acl_get('m_marketplace_feature') || $this->auth->acl_get('m_marketplace_edit')) && (empty($ad['ad_boosted_until']) || (int) $ad['ad_boosted_until'] < time());
	}

	private function can_unboost_ad($ad)
	{
		return (!isset($this->config['marketplace_allow_boosted']) || !empty($this->config['marketplace_allow_boosted'])) && ($this->auth->acl_get('m_marketplace_feature') || $this->auth->acl_get('m_marketplace_edit')) && !empty($ad['ad_boosted_until']) && (int) $ad['ad_boosted_until'] >= time();
	}


	private function can_request_promotion($ad, $type)
	{
		if (empty($this->config['marketplace_allow_promotion_requests']) || (int) $this->user->data['user_id'] === ANONYMOUS)
		{
			return false;
		}

		if ((int) $ad['ad_status'] !== 1 || (int) $ad['user_id'] !== (int) $this->user->data['user_id'])
		{
			return false;
		}

		if ($type === 'featured')
		{
			if (isset($this->config['marketplace_allow_featured']) && empty($this->config['marketplace_allow_featured']))
			{
				return false;
			}
			if (!empty($ad['ad_featured_until']) && (int) $ad['ad_featured_until'] >= time())
			{
				return false;
			}
		}
		else if ($type === 'boosted')
		{
			if (isset($this->config['marketplace_allow_boosted']) && empty($this->config['marketplace_allow_boosted']))
			{
				return false;
			}
			if (!empty($ad['ad_boosted_until']) && (int) $ad['ad_boosted_until'] >= time())
			{
				return false;
			}
		}
		else
		{
			return false;
		}

		return !$this->has_pending_promotion((int) $ad['ad_id'], $type);
	}

	private function has_pending_promotion($ad_id, $type)
	{
		$sql = 'SELECT promotion_id
			FROM ' . $this->table_promotions . "
			WHERE ad_id = " . (int) $ad_id . "
				AND promotion_type = '" . $this->db->sql_escape($type) . "'
				AND promotion_status IN (0, 3)";
		$result = $this->db->sql_query_limit($sql, 1);
		$promotion_id = (int) $this->db->sql_fetchfield('promotion_id');
		$this->db->sql_freeresult($result);

		return $promotion_id > 0;
	}


	private function get_available_promotion_packages($type)
	{
		$sql = 'SELECT * FROM ' . $this->table_promotion_packages . "
			WHERE package_enabled = 1
				AND package_type = '" . $this->db->sql_escape($type) . "'
			ORDER BY package_order ASC, package_days ASC, package_id ASC";
		$result = $this->db->sql_query($sql);
		$packages = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$row = $this->apply_package_discounts($row, false);
			$row['PACKAGE_PRICE_DISPLAY'] = $this->format_package_price((int) $row['package_amount_cents'], $row['package_currency']);
			$packages[] = $row;
		}
		$this->db->sql_freeresult($result);
		return $packages;
	}

	private function get_requested_promotion_package($type)
	{
		$package_id = $this->request->variable('package_id', 0);
		if (!$package_id)
		{
			return null;
		}

		$sql = 'SELECT * FROM ' . $this->table_promotion_packages . "
			WHERE package_id = " . (int) $package_id . "
				AND package_enabled = 1
				AND package_type = '" . $this->db->sql_escape($type) . "'";
		$result = $this->db->sql_query_limit($sql, 1);
		$package = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return $package ? $this->apply_package_discounts($package, true) : null;
	}

	private function format_package_price($amount_cents, $currency)
	{
		if ((int) $amount_cents <= 0)
		{
			return $this->language->lang('MARKETPLACE_PACKAGE_FREE_MANUAL');
		}
		return trim((string) $currency . ' ' . number_format(((int) $amount_cents) / 100, 2, ',', '.'));
	}

	private function create_promotion_request($ad, $type, $days, $package = null)
	{
		$payment_provider = $this->get_requested_payment_provider($package);
		$requires_payment = ($payment_provider !== 'manual');
		$payment_reference = $requires_payment ? $this->generate_payment_reference((int) $ad['ad_id'], $type) : '';

		$sql_ary = [
			'ad_id' => (int) $ad['ad_id'],
			'user_id' => (int) $this->user->data['user_id'],
			'promotion_type' => (string) $type,
			'package_id' => $package ? (int) $package['package_id'] : 0,
			'promotion_status' => $requires_payment ? 3 : 0,
			'promotion_days' => max(1, (int) $days),
			'promotion_amount_cents' => $package ? (int) $package['package_amount_cents'] : 0,
			'promotion_currency' => $package ? (string) $package['package_currency'] : (isset($ad['ad_currency']) ? (string) $ad['ad_currency'] : ''),
			'payment_provider' => $payment_provider,
			'payment_reference' => $payment_reference,
			'promotion_requested' => time(),
			'promotion_decided' => 0,
			'promotion_decided_by' => 0,
			'promotion_note' => $package ? (string) $package['package_title'] . (!empty($package['DISCOUNT_NOTE']) ? ' | ' . (string) $package['DISCOUNT_NOTE'] : '') : '',
		];
		$this->db->sql_query('INSERT INTO ' . $this->table_promotions . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
		$promotion_id = (int) $this->db->sql_nextid();
		if ($payment_provider === 'pix')
		{
			$this->log_manual_payment_request('pix', $payment_reference, $promotion_id, (int) $sql_ary['promotion_amount_cents'], (string) $sql_ary['promotion_currency']);
		}
		return $promotion_id;
	}


	private function apply_package_discounts(array $package, $consume_coupon = false)
	{
		$original_amount = isset($package['package_amount_cents']) ? (int) $package['package_amount_cents'] : 0;
		$amount = $original_amount;
		$notes = [];

		if ($this->is_package_free_for_user($package))
		{
			$amount = 0;
			$notes[] = $this->language->lang('MARKETPLACE_FREE_BY_GROUP');
		}

		$period_discount = $this->get_active_period_discount(isset($package['package_type']) ? (string) $package['package_type'] : '');
		if ($amount > 0 && $period_discount)
		{
			$amount = $this->apply_discount_amount($amount, $period_discount['discount_type'], (int) $period_discount['discount_value']);
			$notes[] = $this->language->lang('MARKETPLACE_PROMOTIONAL_PERIOD_APPLIED');
		}

		$coupon_code = strtoupper(preg_replace('/[^A-Z0-9_-]/i', '', $this->request->variable('coupon_code', '', true)));
		if ($amount > 0 && $coupon_code !== '')
		{
			$coupon = $this->get_valid_coupon($coupon_code, isset($package['package_currency']) ? (string) $package['package_currency'] : '');
			if ($coupon)
			{
				$amount = $this->apply_discount_amount($amount, $coupon['discount_type'], (int) $coupon['discount_value']);
				$notes[] = $this->language->lang('MARKETPLACE_COUPON_APPLIED', $coupon['coupon_code']);
				if ($consume_coupon)
				{
					$this->db->sql_query('UPDATE ' . $this->table_coupons . ' SET coupon_used_count = coupon_used_count + 1 WHERE coupon_id = ' . (int) $coupon['coupon_id']);
				}
			}
		}

		$package['package_original_amount_cents'] = $original_amount;
		$package['package_amount_cents'] = max(0, (int) $amount);
		$package['DISCOUNT_NOTE'] = implode(', ', $notes);
		return $package;
	}

	private function apply_discount_amount($amount, $type, $value)
	{
		$amount = max(0, (int) $amount);
		$value = max(0, (int) $value);
		if ($type === 'fixed')
		{
			return max(0, $amount - $value);
		}
		return max(0, (int) floor($amount * (100 - min(100, $value)) / 100));
	}

	private function get_valid_coupon($code, $currency)
	{
		$now = time();
		$sql = 'SELECT * FROM ' . $this->table_coupons . "
			WHERE coupon_enabled = 1
				AND coupon_code = '" . $this->db->sql_escape((string) $code) . "'
				AND (coupon_starts = 0 OR coupon_starts <= " . (int) $now . ")
				AND (coupon_ends = 0 OR coupon_ends >= " . (int) $now . ")
				AND (coupon_usage_limit = 0 OR coupon_used_count < coupon_usage_limit)";
		$result = $this->db->sql_query_limit($sql, 1);
		$coupon = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$coupon)
		{
			return null;
		}
		if ($coupon['discount_type'] === 'fixed' && strtoupper((string) $coupon['coupon_currency']) !== strtoupper((string) $currency))
		{
			return null;
		}
		return $coupon;
	}

	private function get_active_period_discount($package_type)
	{
		$now = time();
		$sql = 'SELECT * FROM ' . $this->table_promo_periods . "
			WHERE period_enabled = 1
				AND (period_package_type = 'all' OR period_package_type = '" . $this->db->sql_escape((string) $package_type) . "')
				AND (period_starts = 0 OR period_starts <= " . (int) $now . ")
				AND (period_ends = 0 OR period_ends >= " . (int) $now . ")
			ORDER BY period_id DESC";
		$result = $this->db->sql_query_limit($sql, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		return $row ?: null;
	}

	private function is_package_free_for_user(array $package)
	{
		if ((int) $this->user->data['user_id'] === ANONYMOUS)
		{
			return false;
		}

		$column = '';
		if ($package['package_type'] === 'featured')
		{
			$column = 'free_featured';
		}
		else if ($package['package_type'] === 'boosted' || $package['package_type'] === 'boost_bundle')
		{
			$column = 'free_boosted';
		}
		else if ($package['package_type'] === 'seller_plan')
		{
			$column = 'free_seller_plan';
		}
		if ($column === '')
		{
			return false;
		}

		$sql = 'SELECT gf.' . $column . '
			FROM ' . USER_GROUP_TABLE . ' ug
			INNER JOIN ' . $this->table_group_freebies . ' gf ON gf.group_id = ug.group_id
			WHERE ug.user_id = ' . (int) $this->user->data['user_id'] . '
				AND ug.user_pending = 0
				AND gf.' . $column . ' = 1';
		$result = $this->db->sql_query_limit($sql, 1);
		$free = (int) $this->db->sql_fetchfield($column);
		$this->db->sql_freeresult($result);
		return $free === 1;
	}

	private function should_create_paypal_payment($package)
	{
		return $package && !empty($this->config['marketplace_paypal_enabled']) && (!isset($this->config['marketplace_gateway_paypal_enabled']) || !empty($this->config['marketplace_gateway_paypal_enabled'])) && $this->get_paypal_business_account() !== '' && (int) $package['package_amount_cents'] > 0;
	}


	private function should_create_pix_payment($package)
	{
		return $package && $this->is_pix_gateway_ready() && (int) $package['package_amount_cents'] > 0;
	}

	private function is_pix_gateway_ready()
	{
		return !empty($this->config['marketplace_gateway_pix_enabled']) && trim((string) (isset($this->config['marketplace_gateway_pix_key']) ? $this->config['marketplace_gateway_pix_key'] : '')) !== '';
	}

	private function get_requested_payment_provider($package)
	{
		if (!$package || (int) $package['package_amount_cents'] <= 0)
		{
			return 'manual';
		}

		$gateway = strtolower($this->request->variable('payment_gateway', ''));
		if ($gateway === 'pix' && $this->should_create_pix_payment($package))
		{
			return 'pix';
		}
		if ($gateway === 'paypal' && $this->should_create_paypal_payment($package))
		{
			return 'paypal';
		}
		if ($this->should_create_paypal_payment($package))
		{
			return 'paypal';
		}
		if ($this->should_create_pix_payment($package))
		{
			return 'pix';
		}
		return 'manual';
	}

	private function generate_payment_reference($ad_id, $type)
	{
		return 'MP-' . (int) $ad_id . '-' . preg_replace('/[^A-Z0-9]/i', '', (string) $type) . '-' . time() . '-' . mt_rand(1000, 9999);
	}


	private function sanitize_paypal_email($email)
	{
		$email = trim((string) $email);
		$email = str_replace(["\r", "\n", "\t"], '', $email);
		if ($email === '')
		{
			return '';
		}

		return filter_var($email, FILTER_VALIDATE_EMAIL) ? substr($email, 0, 255) : '';
	}

	private function normalize_payment_currency_display($currency)
	{
		$currency = trim(str_replace(["\r", "\n", "\t"], ' ', (string) $currency));
		if ($currency === '')
		{
			$currency = isset($this->config['marketplace_currency_default']) ? (string) $this->config['marketplace_currency_default'] : 'R$';
		}

		return function_exists('utf8_substr') ? utf8_substr($currency, 0, 16) : substr($currency, 0, 16);
	}

	private function get_paypal_currency_code($currency = '')
	{
		$code = strtoupper(preg_replace('/[^A-Z]/', '', (string) $currency));
		if (strlen($code) !== 3)
		{
			$code = isset($this->config['marketplace_paypal_currency']) ? strtoupper(preg_replace('/[^A-Z]/', '', (string) $this->config['marketplace_paypal_currency'])) : 'BRL';
		}

		return strlen($code) === 3 ? $code : 'BRL';
	}

	private function get_seller_paypal_account($ad)
	{
		return isset($ad['ad_paypal_email']) ? $this->sanitize_paypal_email($ad['ad_paypal_email']) : '';
	}

	private function get_paypal_business_account()
	{
		if (!empty($this->config['marketplace_paypal_sandbox']))
		{
			return $this->sanitize_paypal_email(isset($this->config['marketplace_paypal_sandbox_business']) ? (string) $this->config['marketplace_paypal_sandbox_business'] : '');
		}

		return $this->sanitize_paypal_email(isset($this->config['marketplace_paypal_business']) ? (string) $this->config['marketplace_paypal_business'] : '');
	}

	private function get_paypal_purchase_business_account($ad)
	{
		// PayPal Sandbox only accepts sandbox merchant accounts as the checkout receiver.
		// Real seller PayPal addresses must not be sent to sandbox, otherwise PayPal returns INVALID_BUSINESS_ERROR.
		if (!empty($this->config['marketplace_paypal_sandbox']))
		{
			return $this->get_paypal_business_account();
		}

		return $this->get_seller_paypal_account($ad);
	}


	private function promotion_uses_pix($promotion_id)
	{
		$sql = 'SELECT payment_provider FROM ' . $this->table_promotions . ' WHERE promotion_id = ' . (int) $promotion_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$provider = (string) $this->db->sql_fetchfield('payment_provider');
		$this->db->sql_freeresult($result);
		return strtolower($provider) === 'pix';
	}

	private function mask_pix_key($value, $type = 'cpf')
	{
		$value = trim((string) $value);
		$type = strtolower((string) $type);
		if ($value === '')
		{
			return '';
		}
		if ($type === 'cpf')
		{
			$digits = preg_replace('/\D+/', '', $value);
			if (strlen($digits) === 11)
			{
				return '***.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-**';
			}
		}
		if ($type === 'cnpj')
		{
			$digits = preg_replace('/\D+/', '', $value);
			if (strlen($digits) === 14)
			{
				return '**.' . substr($digits, 2, 3) . '.' . substr($digits, 5, 3) . '/' . substr($digits, 8, 4) . '-**';
			}
		}
		if (filter_var($value, FILTER_VALIDATE_EMAIL))
		{
			list($local, $domain) = explode('@', $value, 2);
			return substr($local, 0, 2) . '***@' . $domain;
		}
		if (strlen($value) <= 8)
		{
			return substr($value, 0, 2) . '***';
		}
		return substr($value, 0, 4) . '***' . substr($value, -4);
	}

	private function get_pix_key_type_lang($type)
	{
		$type = strtolower((string) $type);
		$map = [
			'cpf' => 'CPF',
			'cnpj' => 'CNPJ',
			'email' => 'E-mail',
			'phone' => $this->language->lang('MARKETPLACE_PHONE'),
			'random' => $this->language->lang('MARKETPLACE_GATEWAY_PIX_RANDOM_KEY'),
		];
		return isset($map[$type]) ? $map[$type] : strtoupper($type);
	}

	private function build_paypal_payment_url($promotion_id)
	{
		$sql = 'SELECT p.*, a.ad_title
			FROM ' . $this->table_promotions . ' p
			LEFT JOIN ' . $this->table_ads . ' a ON a.ad_id = p.ad_id
			WHERE p.promotion_id = ' . (int) $promotion_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$promotion = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$promotion || $promotion['payment_provider'] !== 'paypal' || (int) $promotion['promotion_amount_cents'] <= 0)
		{
			return '';
		}

		$business = $this->get_paypal_business_account();
		if ($business === '')
		{
			return '';
		}

		$amount = number_format(((int) $promotion['promotion_amount_cents']) / 100, 2, '.', '');
		$currency = $this->get_paypal_currency_code(!empty($promotion['promotion_currency']) ? (string) $promotion['promotion_currency'] : '');

		$item = $this->language->lang('MARKETPLACE_PAYPAL_ITEM_NAME', (string) $promotion['promotion_note'], (string) $promotion['ad_title']);
		// PayPal needs absolute URLs (relative return/notify addresses are ignored).
		$return_url = \generate_board_url() . '/app.php/marketplace/ad/' . (int) $promotion['ad_id'];
		$base = !empty($this->config['marketplace_paypal_sandbox']) ? 'https://www.sandbox.paypal.com/cgi-bin/webscr' : 'https://www.paypal.com/cgi-bin/webscr';

		$params = [
			'cmd' => '_xclick',
			'business' => $business,
			'item_name' => $item,
			'amount' => $amount,
			'currency_code' => $currency,
			'custom' => (string) $promotion['payment_reference'],
			'return' => $return_url,
			'cancel_return' => $return_url,
			'notify_url' => \generate_board_url() . '/app.php/marketplace/paypal/ipn',
			'no_shipping' => '1',
			'no_note' => '1',
		];

		return $base . '?' . http_build_query($params, '', '&');
	}


	private function verify_paypal_ipn($raw_post)
	{
		$endpoint = !empty($this->config['marketplace_paypal_sandbox']) ? 'https://ipnpb.sandbox.paypal.com/cgi-bin/webscr' : 'https://ipnpb.paypal.com/cgi-bin/webscr';
		$payload = 'cmd=_notify-validate&' . $raw_post;

		$context = stream_context_create([
			'http' => [
				'method' => 'POST',
				'header' => "Content-Type: application/x-www-form-urlencoded\r\n" .
					"Content-Length: " . strlen($payload) . "\r\n" .
					"Connection: close\r\n",
				'content' => $payload,
				'timeout' => 30,
			],
		]);

		$response = false;
		if (function_exists('curl_init'))
		{
			$ch = curl_init($endpoint);
			curl_setopt_array($ch, [
				CURLOPT_POST => true,
				CURLOPT_POSTFIELDS => $payload,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_SSL_VERIFYPEER => true,
				CURLOPT_SSL_VERIFYHOST => 2,
				CURLOPT_CONNECTTIMEOUT => 10,
				CURLOPT_TIMEOUT => 30,
				CURLOPT_HTTPHEADER => ['Connection: close', 'User-Agent: phpBB-Marketplace-IPN'],
			]);
			$response = curl_exec($ch);
			curl_close($ch);
		}
		else if (ini_get('allow_url_fopen'))
		{
			$response = @file_get_contents($endpoint, false, $context);
		}

		return trim((string) $response) === 'VERIFIED';
	}

	private function process_paypal_ipn(array $ipn_data)
	{
		$payment_status = isset($ipn_data['payment_status']) ? strtolower(preg_replace('/[^A-Za-z _-]/', '', trim((string) $ipn_data['payment_status']))) : '';
		$reference = isset($ipn_data['custom']) ? $this->sanitize_payment_token($ipn_data['custom'], 255) : '';
		$promotion = false;

		if ($reference !== '')
		{
			$sql = 'SELECT p.*, a.ad_title, a.ad_status
				FROM ' . $this->table_promotions . ' p
				LEFT JOIN ' . $this->table_ads . " a ON a.ad_id = p.ad_id
				WHERE p.payment_reference = '" . $this->db->sql_escape($reference) . "'
					AND p.payment_provider = 'paypal'";
			$result = $this->db->sql_query_limit($sql, 1);
			$promotion = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
		}

		// Refunds and chargebacks: undo the promotion instead of reporting a "rejected payment".
		if (in_array($payment_status, ['refunded', 'reversed'], true))
		{
			return $this->handle_paypal_refund($ipn_data, $payment_status, $promotion);
		}
		if ($payment_status === 'canceled_reversal')
		{
			$this->log_payment_ipn($ipn_data, 'verified', 'REVERSAL_CANCELED', $promotion ? (int) $promotion['promotion_id'] : 0, 'paypal');
			$this->add_system_notification(0, 'payment_reversal', $this->language->lang('MARKETPLACE_NOTIFICATION_REVERSAL_CANCELED_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_REVERSAL_CANCELED_MESSAGE', $reference !== '' ? $reference : '-'));
			return 'REVERSAL_CANCELED';
		}

		if ($payment_status !== 'completed')
		{
			$this->log_payment_ipn($ipn_data, 'verified', 'IGNORED_STATUS', $promotion ? (int) $promotion['promotion_id'] : 0, 'paypal');
			// Pending / in-progress payments are not failures: wait for the final IPN instead of telling the user it was rejected.
			if (in_array($payment_status, ['pending', 'in-progress', 'processed', 'created'], true))
			{
				return 'IGNORED_STATUS';
			}
			if ($promotion)
			{
				$this->add_notification((int) $promotion['user_id'], (int) $promotion['ad_id'], 'payment_rejected', $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_REJECTED_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_REJECTED_MESSAGE', $promotion['ad_title'], strtoupper($payment_status)));
			}
			else
			{
				$this->add_system_notification(0, 'payment_invalid', $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_INVALID_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_INVALID_SYSTEM_MESSAGE', $reference !== '' ? $reference : '-'));
			}
			return 'IGNORED_STATUS';
		}

		if ($reference === '')
		{
			$this->log_payment_ipn($ipn_data, 'verified', 'MISSING_REFERENCE', 0, 'paypal');
			$this->add_system_notification(0, 'payment_invalid', $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_INVALID_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_INVALID_SYSTEM_MESSAGE', '-'));
			return 'MISSING_REFERENCE';
		}

		if (!$promotion)
		{
			$this->log_payment_ipn($ipn_data, 'verified', 'PROMOTION_NOT_FOUND', 0, 'paypal');
			$this->add_system_notification(0, 'payment_invalid', $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_INVALID_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_INVALID_SYSTEM_MESSAGE', $reference));
			return 'PROMOTION_NOT_FOUND';
		}

		if ((int) $promotion['promotion_status'] === 1)
		{
			$this->log_payment_ipn($ipn_data, 'verified', 'ALREADY_APPROVED', (int) $promotion['promotion_id'], 'paypal');
			return 'ALREADY_APPROVED';
		}

		if ((int) $promotion['promotion_status'] !== 3)
		{
			$this->log_payment_ipn($ipn_data, 'verified', 'PROMOTION_NOT_AWAITING_PAYMENT', (int) $promotion['promotion_id'], 'paypal');
			$this->add_notification((int) $promotion['user_id'], (int) $promotion['ad_id'], 'payment_invalid', $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_INVALID_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_INVALID_MESSAGE', $promotion['ad_title']));
			return 'PROMOTION_NOT_AWAITING_PAYMENT';
		}

		if (!$this->validate_paypal_promotion_payment($promotion, $ipn_data))
		{
			$this->log_payment_ipn($ipn_data, 'verified', 'PAYMENT_MISMATCH', (int) $promotion['promotion_id'], 'paypal');
			$this->add_notification((int) $promotion['user_id'], (int) $promotion['ad_id'], 'payment_invalid', $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_INVALID_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_INVALID_MESSAGE', $promotion['ad_title']));
			return 'PAYMENT_MISMATCH';
		}

		if ((int) $promotion['ad_status'] !== 1)
		{
			$this->log_payment_ipn($ipn_data, 'verified', 'AD_NOT_ACTIVE', (int) $promotion['promotion_id'], 'paypal');
			$this->add_notification((int) $promotion['user_id'], (int) $promotion['ad_id'], 'payment_invalid', $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_INVALID_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_INVALID_MESSAGE', $promotion['ad_title']));
			return 'AD_NOT_ACTIVE';
		}

		if (!$this->approve_paid_promotion($promotion, isset($ipn_data['txn_id']) ? (string) $ipn_data['txn_id'] : ''))
		{
			$this->log_payment_ipn($ipn_data, 'verified', 'ALREADY_APPROVED', (int) $promotion['promotion_id'], 'paypal');
			return 'ALREADY_APPROVED';
		}
		$this->log_payment_ipn($ipn_data, 'verified', 'OK', (int) $promotion['promotion_id'], 'paypal');
		$this->add_notification((int) $promotion['user_id'], (int) $promotion['ad_id'], 'payment_confirmed', $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_CONFIRMED_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_PAYMENT_CONFIRMED_MESSAGE', $promotion['ad_title']));

		return 'OK';
	}


	/**
	 * PayPal "Refunded" (seller refund) or "Reversed" (chargeback) for a paid promotion.
	 *
	 * Full refund of an approved promotion: the featured/boosted period ends now, the
	 * promotion becomes "refunded" (status 4), the member is told why and, for
	 * chargebacks, the administrators are alerted. Partial refunds only alert the
	 * administrators (the decision is theirs). Repeated IPNs are ignored.
	 *
	 * @param array      $ipn_data
	 * @param string     $payment_status 'refunded' or 'reversed'
	 * @param array|bool $promotion      Promotion found by reference, if any
	 * @return string Result code (logged)
	 */
	private function handle_paypal_refund(array $ipn_data, $payment_status, $promotion)
	{
		$parent_txn = isset($ipn_data['parent_txn_id']) ? substr(preg_replace('/[^A-Z0-9]/i', '', (string) $ipn_data['parent_txn_id']), 0, 64) : '';

		// Refund IPNs normally repeat "custom"; fall back to the original transaction id kept in the promotion note.
		if (!$promotion && $parent_txn !== '')
		{
			$sql = 'SELECT p.*, a.ad_title, a.ad_status
				FROM ' . $this->table_promotions . ' p
				LEFT JOIN ' . $this->table_ads . " a ON a.ad_id = p.ad_id
				WHERE p.payment_provider = 'paypal'
					AND p.promotion_note " . $this->db->sql_like_expression($this->db->get_any_char() . 'TXN: ' . $parent_txn . $this->db->get_any_char());
			$result = $this->db->sql_query_limit($sql, 1);
			$promotion = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
		}

		$code = ($payment_status === 'reversed') ? 'REVERSED' : 'REFUNDED';
		if (!$promotion)
		{
			$this->log_payment_ipn($ipn_data, 'verified', $code . '_UNMATCHED', 0, 'paypal');
			$this->add_system_notification(0, 'payment_refund', $this->language->lang('MARKETPLACE_NOTIFICATION_REFUND_UNMATCHED_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_REFUND_UNMATCHED_MESSAGE', $parent_txn !== '' ? $parent_txn : '-'));
			return $code . '_UNMATCHED';
		}

		$promotion_id = (int) $promotion['promotion_id'];
		if ((int) $promotion['promotion_status'] !== 1)
		{
			// Already refunded, never approved, or rejected: nothing to undo.
			$this->log_payment_ipn($ipn_data, 'verified', $code . '_IGNORED', $promotion_id, 'paypal');
			return $code . '_IGNORED';
		}

		$refunded = isset($ipn_data['mc_gross']) ? (int) round(abs((float) str_replace(',', '.', (string) $ipn_data['mc_gross'])) * 100) : 0;
		$paid = (int) $promotion['promotion_amount_cents'];
		if ($paid > 0 && $refunded > 0 && $refunded < $paid)
		{
			$this->log_payment_ipn($ipn_data, 'verified', $code . '_PARTIAL', $promotion_id, 'paypal');
			$this->add_system_notification(0, 'payment_refund', $this->language->lang('MARKETPLACE_NOTIFICATION_REFUND_PARTIAL_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_REFUND_PARTIAL_MESSAGE', $promotion['ad_title'], $this->format_price_amount($refunded), $this->format_price_amount($paid)));
			return $code . '_PARTIAL';
		}

		$now = time();
		$column = ($promotion['promotion_type'] === 'boosted') ? 'ad_boosted_until' : (($promotion['promotion_type'] === 'featured') ? 'ad_featured_until' : '');
		if ($column !== '' && $this->column_exists($this->table_ads, $column))
		{
			// End the paid period now (only if it is still running).
			$this->db->sql_query('UPDATE ' . $this->table_ads . '
				SET ' . $column . ' = ' . $now . ', ad_updated = ' . $now . '
				WHERE ad_id = ' . (int) $promotion['ad_id'] . '
					AND ' . $column . ' > ' . $now);
		}

		$note = trim((string) $promotion['promotion_note'] . ' | PayPal ' . strtolower($code) . ($parent_txn !== '' ? ' (TXN ' . $parent_txn . ')' : ''));
		$this->db->sql_query('UPDATE ' . $this->table_promotions . ' SET ' . $this->db->sql_build_array('UPDATE', [
			'promotion_status'     => 4,
			'promotion_decided'    => $now,
			'promotion_decided_by' => 0,
			'promotion_note'       => $note,
		]) . ' WHERE promotion_id = ' . $promotion_id . ' AND promotion_status = 1');

		$this->log_payment_ipn($ipn_data, 'verified', $code, $promotion_id, 'paypal');
		$this->add_notification((int) $promotion['user_id'], (int) $promotion['ad_id'], 'promotion_refunded',
			$this->language->lang('MARKETPLACE_NOTIFICATION_PROMOTION_REFUNDED_TITLE'),
			$this->language->lang($code === 'REVERSED' ? 'MARKETPLACE_NOTIFICATION_PROMOTION_REVERSED_MESSAGE' : 'MARKETPLACE_NOTIFICATION_PROMOTION_REFUNDED_MESSAGE', $promotion['ad_title']));
		if ($code === 'REVERSED')
		{
			$this->add_system_notification(0, 'payment_reversal', $this->language->lang('MARKETPLACE_NOTIFICATION_REVERSAL_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_REVERSAL_MESSAGE', $promotion['ad_title'], $parent_txn !== '' ? $parent_txn : '-'));
		}

		return $code;
	}

	private function log_payment_ipn(array $ipn_data, $verification_status, $validation_status, $promotion_id = 0, $provider = 'paypal')
	{
		// Every value below may come from an unauthenticated request, so keep only safe characters.
		$reference = isset($ipn_data['custom']) ? $this->sanitize_payment_token($ipn_data['custom'], 255) : '';
		$transaction_id = isset($ipn_data['txn_id']) ? substr(preg_replace('/[^A-Z0-9._-]/i', '', (string) $ipn_data['txn_id']), 0, 255) : '';
		$payment_status = isset($ipn_data['payment_status']) ? substr(preg_replace('/[^A-Za-z _-]/', '', (string) $ipn_data['payment_status']), 0, 50) : '';
		$currency = isset($ipn_data['mc_currency']) ? strtoupper(substr(preg_replace('/[^A-Z]/', '', (string) $ipn_data['mc_currency']), 0, 10)) : '';
		$gross = isset($ipn_data['mc_gross']) ? (float) str_replace(',', '.', (string) $ipn_data['mc_gross']) : 0.0;
		$receiver = isset($ipn_data['receiver_email']) ? $this->sanitize_paypal_email($ipn_data['receiver_email']) : '';
		if ($receiver === '' && isset($ipn_data['business']))
		{
			$receiver = $this->sanitize_paypal_email($ipn_data['business']);
		}

		$sql_ary = [
			'promotion_id' => (int) $promotion_id,
			'payment_provider' => substr((string) $provider, 0, 50),
			'payment_reference' => $reference,
			'payment_transaction_id' => $transaction_id,
			'payment_status' => $payment_status,
			'payment_verification_status' => substr((string) $verification_status, 0, 50),
			'payment_validation_status' => substr((string) $validation_status, 0, 100),
			'payment_amount_cents' => (int) round($gross * 100),
			'payment_currency' => $currency,
			'payment_receiver' => $receiver,
			// Unverified bodies are not stored: they are attacker-controlled and only fill the table.
			'payment_raw' => ($verification_status === 'verified') ? (string) json_encode($ipn_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : '',
			'payment_created' => time(),
		];
		$sql_ary['payment_receiver'] = \utf8_htmlspecialchars($sql_ary['payment_receiver']);

		$this->db->sql_query('INSERT INTO ' . $this->table_payment_logs . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
	}

	/**
	 * Reduce a payment reference / token to characters that are safe to store and display.
	 */
	private function sanitize_payment_token($value, $max_length = 255)
	{
		return substr(preg_replace('/[^A-Za-z0-9._:-]/', '', trim((string) $value)), 0, (int) $max_length);
	}

	/**
	 * Limit how many unverified IPN hits are logged, so the public endpoint cannot flood the table.
	 */
	private function can_log_unverified_ipn()
	{
		$sql = 'SELECT COUNT(payment_log_id) AS total
			FROM ' . $this->table_payment_logs . "
			WHERE payment_verification_status = 'invalid'
				AND payment_created > " . (time() - 3600);
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		return $total < 50;
	}


	private function log_manual_payment_request($provider, $reference, $promotion_id, $amount_cents, $currency)
	{
		if (empty($this->table_payment_logs) || trim((string) $reference) === '')
		{
			return;
		}
		$sql_ary = [
			'promotion_id' => (int) $promotion_id,
			'payment_provider' => substr((string) $provider, 0, 50),
			'payment_reference' => substr((string) $reference, 0, 255),
			'payment_transaction_id' => '',
			'payment_status' => 'pending',
			'payment_verification_status' => 'manual',
			'payment_validation_status' => 'PENDING_MANUAL_CONFIRMATION',
			'payment_amount_cents' => (int) $amount_cents,
			'payment_currency' => substr((string) $currency, 0, 10),
			'payment_receiver' => substr((string) (isset($this->config['marketplace_gateway_pix_key']) ? $this->config['marketplace_gateway_pix_key'] : ''), 0, 255),
			'payment_raw' => json_encode(['provider' => (string) $provider, 'reference' => (string) $reference, 'created_by' => (int) $this->user->data['user_id']]),
			'payment_created' => time(),
		];
		$this->db->sql_query('INSERT INTO ' . $this->table_payment_logs . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
	}

	private function validate_paypal_promotion_payment(array $promotion, array $ipn_data)
	{
		$receiver_email = isset($ipn_data['receiver_email']) ? $this->sanitize_paypal_email($ipn_data['receiver_email']) : '';
		$business = isset($ipn_data['business']) ? $this->sanitize_paypal_email($ipn_data['business']) : '';
		$expected_business = $this->sanitize_paypal_email($this->get_paypal_business_account());

		if ($expected_business === '' || ($receiver_email !== $expected_business && $business !== $expected_business))
		{
			return false;
		}

		$gross = isset($ipn_data['mc_gross']) ? (float) str_replace(',', '.', (string) $ipn_data['mc_gross']) : 0.0;
		$expected_gross = ((int) $promotion['promotion_amount_cents']) / 100;
		if (abs($gross - $expected_gross) > 0.009)
		{
			return false;
		}

		$currency = isset($ipn_data['mc_currency']) ? strtoupper(preg_replace('/[^A-Z]/', '', (string) $ipn_data['mc_currency'])) : '';
		$expected_currency = !empty($promotion['promotion_currency']) ? strtoupper(preg_replace('/[^A-Z]/', '', (string) $promotion['promotion_currency'])) : (isset($this->config['marketplace_paypal_currency']) ? strtoupper(preg_replace('/[^A-Z]/', '', (string) $this->config['marketplace_paypal_currency'])) : 'BRL');

		return $currency !== '' && $currency === $expected_currency;
	}

	/**
	 * Activate a promotion paid through PayPal.
	 *
	 * The promotion moves from "awaiting payment" (3) to "approved" (1) with a conditional
	 * update, so when PayPal delivers the same IPN twice at the same time only one request
	 * wins: the paid period is applied once and only the winner notifies the member
	 * (one "payment confirmed" notification, sent by process_paypal_ipn()).
	 *
	 * @param array  $promotion      Promotion row (with ad_title)
	 * @param string $transaction_id PayPal txn_id
	 * @return bool True when this request activated the promotion
	 */
	private function approve_paid_promotion(array $promotion, $transaction_id = '')
	{
		$now = time();
		$days = max(1, (int) $promotion['promotion_days']);

		if ($promotion['promotion_type'] === 'featured')
		{
			$sql_ary = [
				'ad_featured_until' => $now + ($days * 86400),
				'ad_featured_by' => 0,
				'ad_updated' => $now,
			];
		}
		else if ($promotion['promotion_type'] === 'boosted')
		{
			$sql_ary = [
				'ad_boosted_until' => $now + ($days * 86400),
				'ad_boosted_by' => 0,
				'ad_updated' => $now,
			];
		}
		else
		{
			return false;
		}

		$transaction_id = substr(preg_replace('/[^A-Z0-9]/i', '', (string) $transaction_id), 0, 64);
		$promotion_note = (string) $promotion['promotion_note'];
		if ($transaction_id !== '' && strpos($promotion_note, $transaction_id) === false)
		{
			$promotion_note = trim($promotion_note . ' | PayPal TXN: ' . $transaction_id);
		}

		$update_ary = [
			'promotion_status' => 1,
			'promotion_decided' => $now,
			'promotion_decided_by' => 0,
			'promotion_note' => $promotion_note,
		];

		$this->db->sql_transaction('begin');
		try
		{
			$this->db->sql_query('UPDATE ' . $this->table_promotions . ' SET ' . $this->db->sql_build_array('UPDATE', $update_ary) . '
				WHERE promotion_id = ' . (int) $promotion['promotion_id'] . '
					AND promotion_status = 3');
			if ((int) $this->db->sql_affectedrows() !== 1)
			{
				// Another request (a repeated IPN) already handled this payment.
				$this->db->sql_transaction('rollback');
				return false;
			}

			$sql_ary = $this->filter_existing_ad_columns($sql_ary);
			$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . ' WHERE ad_id = ' . (int) $promotion['ad_id']);
			$this->db->sql_transaction('commit');
		}
		catch (\Throwable $e)
		{
			$this->db->sql_transaction('rollback');
			throw $e;
		}

		// The caller sends the single "payment confirmed" notification.
		return true;
	}


	private function can_buy_ad($ad)
	{
		if ((int) $this->user->data['user_id'] === ANONYMOUS || (int) $ad['user_id'] === (int) $this->user->data['user_id'])
		{
			return false;
		}

		if ((int) $ad['ad_status'] !== 1 || ($this->quantity_support_enabled() && isset($ad['ad_quantity']) && (int) $ad['ad_quantity'] <= 0))
		{
			return false;
		}

		// A reserved item is being negotiated: no new purchases until the seller releases it.
		if (!empty($ad['ad_reserved']))
		{
			return false;
		}

		return !$this->has_pending_purchase((int) $ad['ad_id'], (int) $this->user->data['user_id']) && $this->has_available_purchase_slot($ad);
	}


	private function get_promotion_type_lang($type)
	{
		switch ((string) $type)
		{
			case 'featured':
				return $this->language->lang('MARKETPLACE_FEATURED');
			case 'boosted':
				return $this->language->lang('MARKETPLACE_BOOSTED');
			case 'renewal':
				return $this->language->lang('MARKETPLACE_RENEW_AD');
			case 'boost_bundle':
				return $this->language->lang('MARKETPLACE_PACKAGE_TYPE_BOOST_BUNDLE');
			case 'ad_quota':
				return $this->language->lang('MARKETPLACE_PACKAGE_TYPE_AD_QUOTA');
			case 'seller_plan':
				return $this->language->lang('MARKETPLACE_PACKAGE_TYPE_SELLER_PLAN');
		}
		return (string) $type;
	}

	/**
	 * The member's accepted offer on this ad, when it can be paid now through a purchase.
	 * Unlike can_buy_ad(), a reservation does not block it: the ad is reserved for this buyer.
	 *
	 * @return array|false
	 */
	private function get_offer_for_purchase($ad)
	{
		$user_id = (int) $this->user->data['user_id'];
		if ($user_id === ANONYMOUS || (int) $ad['user_id'] === $user_id || (int) $ad['ad_status'] !== 1)
		{
			return false;
		}
		if ($this->quantity_support_enabled() && isset($ad['ad_quantity']) && (int) $ad['ad_quantity'] <= 0)
		{
			return false;
		}

		$offer = $this->get_offers_service()->get_payable_offer((int) $ad['ad_id'], $user_id);
		if (!$offer || $this->has_pending_purchase((int) $ad['ad_id'], $user_id) || !$this->has_available_purchase_slot($ad))
		{
			return false;
		}

		return $offer;
	}

	private function can_pay_offer_with_paypal($ad)
	{
		return $this->paypal_purchase_enabled() && $this->get_paypal_purchase_business_account($ad) !== '' && (bool) $this->get_offer_for_purchase($ad);
	}

	private function can_pay_offer_with_pix($ad)
	{
		return !empty($this->config['marketplace_direct_purchase_enabled']) && $this->is_pix_gateway_ready() && (bool) $this->get_offer_for_purchase($ad);
	}

	private function can_buy_ad_with_paypal($ad)
	{
		if (!$this->paypal_purchase_enabled() || $this->get_paypal_purchase_business_account($ad) === '')
		{
			return false;
		}

		if (!$this->can_buy_ad($ad))
		{
			return false;
		}

		$price_type = isset($ad['ad_price_type']) ? (int) $ad['ad_price_type'] : 2;
		$amount = isset($ad['ad_price_cents']) ? (int) $ad['ad_price_cents'] : $this->parse_price_amount(isset($ad['ad_price']) ? $ad['ad_price'] : '');

		return $amount > 0 && in_array($price_type, [1, 2], true);
	}


	private function has_available_purchase_slot($ad)
	{
		$quantity = $this->quantity_support_enabled() ? (isset($ad['ad_quantity']) ? max(0, (int) $ad['ad_quantity']) : 1) : 1;
		if ($quantity <= 0)
		{
			return false;
		}

		$sql = 'SELECT COUNT(*) AS total
			FROM ' . $this->table_purchases . '
			WHERE ad_id = ' . (int) $ad['ad_id'] . '
				AND purchase_status IN (0, 3)';
		$result = $this->db->sql_query($sql);
		$reserved = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		return $reserved < $quantity;
	}

	/**
	 * Is this (just inserted) open purchase among the first N open purchases, N = stock?
	 */
	private function purchase_fits_stock($ad, $purchase_id)
	{
		$quantity = $this->quantity_support_enabled() ? (isset($ad['ad_quantity']) ? max(0, (int) $ad['ad_quantity']) : 1) : 1;
		$sql = 'SELECT COUNT(purchase_id) AS ahead
			FROM ' . $this->table_purchases . '
			WHERE ad_id = ' . (int) $ad['ad_id'] . '
				AND purchase_status IN (0, 3)
				AND purchase_id <= ' . (int) $purchase_id;
		$result = $this->db->sql_query($sql);
		$position = (int) $this->db->sql_fetchfield('ahead');
		$this->db->sql_freeresult($result);

		return $position <= $quantity;
	}

	private function has_pending_purchase($ad_id, $buyer_user_id)
	{
		$sql = 'SELECT purchase_id
			FROM ' . $this->table_purchases . '
			WHERE ad_id = ' . (int) $ad_id . '
				AND buyer_user_id = ' . (int) $buyer_user_id . '
				AND purchase_status IN (0, 3)';
		$result = $this->db->sql_query_limit($sql, 1);
		$purchase_id = (int) $this->db->sql_fetchfield('purchase_id');
		$this->db->sql_freeresult($result);

		return $purchase_id > 0;
	}

	private function create_purchase_request($ad, $status = 0, $provider = 'manual', $offer = null)
	{
		$this->db->sql_transaction('begin');
		try
		{
			$fresh = \mundophpbb\marketplace\service\purchase_integrity::lock_ad($this->db, $this->table_ads, $ad['ad_id']);
			if (!$fresh || (int) $fresh['ad_status'] !== 1 || (int) $fresh['user_id'] !== (int) $ad['user_id'] || (int) $fresh['ad_quantity'] <= 0
				|| (!empty($fresh['ad_expires']) && (int) $fresh['ad_expires'] < time())
				|| $this->has_pending_purchase((int) $fresh['ad_id'], (int) $this->user->data['user_id']) || !$this->has_available_purchase_slot($fresh)
				|| (!$offer && (!empty($fresh['ad_reserved']) || (int) $fresh['ad_price_cents'] !== (int) $ad['ad_price_cents'] || (string) $fresh['ad_currency'] !== (string) $ad['ad_currency'])))
			{
				$this->db->sql_transaction('rollback');
				return 0;
			}
			$ad = $fresh;
			if ($offer)
			{
				$current = $this->get_offers_service()->get_payable_offer((int) $ad['ad_id'], (int) $this->user->data['user_id']);
				if (!$current || (int) $current['offer_id'] !== (int) $offer['offer_id'] || (int) $current['final_amount_cents'] !== (int) $offer['final_amount_cents'])
				{
					$this->db->sql_transaction('rollback');
					return 0;
				}
				$offer = $current;
			}

			$amount = isset($ad['ad_price_cents']) ? (int) $ad['ad_price_cents'] : $this->parse_price_amount(isset($ad['ad_price']) ? $ad['ad_price'] : '');
			if ($offer)
			{
				// Paying an accepted offer: the agreed price, not the asking price.
				$amount = (int) $offer['final_amount_cents'];
			}
			$currency = $this->normalize_payment_currency_display(!empty($ad['ad_currency']) ? (string) $ad['ad_currency'] : '');

			$sql_ary = [
				'ad_id' => (int) $ad['ad_id'],
				'buyer_user_id' => (int) $this->user->data['user_id'],
				'seller_user_id' => (int) $ad['user_id'],
				'purchase_status' => (int) $status,
				'purchase_amount_cents' => max(0, $amount),
				'purchase_currency' => $currency,
				'payment_provider' => (string) $provider,
				'payment_reference' => in_array((string) $provider, ['paypal', 'pix'], true) ? $this->generate_payment_reference((int) $ad['ad_id'], 'buy') : '',
				'purchase_created' => time(),
				'purchase_decided' => 0,
				'purchase_decided_by' => 0,
				'purchase_note' => '',
			];
			$this->db->sql_query('INSERT INTO ' . $this->table_purchases . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
			$purchase_id = (int) $this->db->sql_nextid();

			// Check the allocated slot against the freshly locked stock.
			if (!$this->purchase_fits_stock($ad, $purchase_id))
			{
				$this->db->sql_transaction('rollback');
				return 0;
			}

			// An accepted offer pays a single purchase (a double click or a second tab loses here).
			if ($offer && !$this->get_offers_service()->attach_purchase((int) $offer['offer_id'], $purchase_id))
			{
				$this->db->sql_transaction('rollback');
				return 0;
			}

			$this->db->sql_transaction('commit');
		}
		catch (\Throwable $e)
		{
			$this->db->sql_transaction('rollback');
			throw $e;
		}

		if ((string) $provider === 'pix')
		{
			$this->log_manual_payment_request('pix', (string) $sql_ary['payment_reference'], 0, (int) $sql_ary['purchase_amount_cents'], (string) $sql_ary['purchase_currency']);
		}

		$message_key = 'MARKETPLACE_NOTIFICATION_PURCHASE_PENDING_SELLER_MANUAL_MESSAGE';
		if ((string) $provider === 'paypal')
		{
			$message_key = 'MARKETPLACE_NOTIFICATION_PURCHASE_PENDING_SELLER_PAYPAL_MESSAGE';
		}
		else if ((string) $provider === 'pix')
		{
			$message_key = 'MARKETPLACE_NOTIFICATION_PURCHASE_PENDING_SELLER_PIX_MESSAGE';
		}
		$this->add_notification((int) $ad['user_id'], (int) $ad['ad_id'], 'purchase_pending_seller', $this->language->lang('MARKETPLACE_NOTIFICATION_PURCHASE_PENDING_SELLER_TITLE'), $this->language->lang($message_key, $ad['ad_title']));

		return $purchase_id;
	}


	private function can_buy_ad_with_pix($ad)
	{
		if (empty($this->config['marketplace_direct_purchase_enabled']) || !$this->is_pix_gateway_ready())
		{
			return false;
		}
		return $this->can_buy_ad($ad);
	}

	private function build_paypal_purchase_url($purchase_id)
	{
		$sql = 'SELECT p.*, a.ad_title, a.ad_paypal_email
			FROM ' . $this->table_purchases . ' p
			LEFT JOIN ' . $this->table_ads . ' a ON a.ad_id = p.ad_id
			WHERE p.purchase_id = ' . (int) $purchase_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$purchase = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$purchase || $purchase['payment_provider'] !== 'paypal' || (int) $purchase['purchase_amount_cents'] <= 0)
		{
			return '';
		}

		$business = $this->get_paypal_purchase_business_account($purchase);
		if ($business === '')
		{
			return '';
		}

		$amount = number_format(((int) $purchase['purchase_amount_cents']) / 100, 2, '.', '');
		$currency = $this->get_paypal_currency_code(!empty($purchase['purchase_currency']) ? (string) $purchase['purchase_currency'] : '');

		$item = $this->language->lang('MARKETPLACE_PAYPAL_PURCHASE_ITEM_NAME', (string) $purchase['ad_title']);
		$return_url = \generate_board_url() . '/app.php/marketplace/ad/' . (int) $purchase['ad_id'];
		$base = !empty($this->config['marketplace_paypal_sandbox']) ? 'https://www.sandbox.paypal.com/cgi-bin/webscr' : 'https://www.paypal.com/cgi-bin/webscr';

		$params = [
			'cmd' => '_xclick',
			'business' => $business,
			'item_name' => $item,
			'amount' => $amount,
			'currency_code' => $currency,
			'custom' => (string) $purchase['payment_reference'],
			'return' => $return_url,
			'cancel_return' => $return_url,
			'no_shipping' => '1',
			'no_note' => '1',
		];

		return $base . '?' . http_build_query($params, '', '&');
	}

	private function can_report_ad($ad)
	{
		if (empty($this->config['marketplace_allow_reports']) || (int) $this->user->data['user_id'] === ANONYMOUS || !$this->auth->acl_get('u_marketplace_report'))
		{
			return false;
		}

		if ((int) $ad['user_id'] === (int) $this->user->data['user_id'])
		{
			return false;
		}

		return $this->is_publicly_visible_ad($ad) && !$this->has_open_report((int) $ad['ad_id'], (int) $this->user->data['user_id']);
	}

	private function create_report($ad, $reason, $report_type = 'ad')
	{
		$reason = trim((string) $reason);
		if ($this->has_open_report((int) $ad['ad_id'], (int) $this->user->data['user_id']))
		{
			\trigger_error($this->language->lang('MARKETPLACE_REPORT_ALREADY_OPEN'));
		}

		if ($reason === '')
		{
			\trigger_error($this->language->lang('MARKETPLACE_REPORT_REASON_REQUIRED'));
		}

		$report_type = in_array($report_type, ['ad', 'seller', 'buyer'], true) ? $report_type : 'ad';
		$sql_ary = [
			'ad_id'          => (int) $ad['ad_id'],
			'reporter_id'    => (int) $this->user->data['user_id'],
			'report_reason'  => $reason,
			'report_type'    => $report_type,
			'target_user_id' => ($report_type === 'seller') ? (int) $ad['user_id'] : 0,
			'report_status'  => 0,
			'report_created' => time(),
			'report_note'    => '',
		];
		$this->db->sql_query('INSERT INTO ' . $this->table_reports . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
		$this->add_system_notification((int) $ad['ad_id'], 'report_received', $this->language->lang('MARKETPLACE_NOTIFICATION_REPORT_RECEIVED_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_REPORT_RECEIVED_MESSAGE', $ad['ad_title']));
	}


	private function has_open_report($ad_id, $reporter_id)
	{
		$sql = 'SELECT report_id FROM ' . $this->table_reports . '
			WHERE ad_id = ' . (int) $ad_id . '
				AND reporter_id = ' . (int) $reporter_id . '
				AND report_status = 0';
		$result = $this->db->sql_query_limit($sql, 1);
		$report_id = (int) $this->db->sql_fetchfield('report_id');
		$this->db->sql_freeresult($result);

		return $report_id > 0;
	}


	private function has_follows_table()
	{
		return isset($this->config['marketplace_version']) && version_compare((string) $this->config['marketplace_version'], '1.4.12', '>=');
	}

	private function can_follow_seller($ad)
	{
		if ((isset($this->config['marketplace_allow_follows']) && empty($this->config['marketplace_allow_follows'])) || !$this->has_follows_table())
		{
			return false;
		}

		$user_id = (int) $this->user->data['user_id'];
		$seller_id = isset($ad['user_id']) ? (int) $ad['user_id'] : 0;
		return $user_id !== ANONYMOUS && $seller_id > 0 && $seller_id !== $user_id && (int) $ad['ad_status'] === 1;
	}

	private function is_following_seller($seller_id)
	{
		$user_id = (int) $this->user->data['user_id'];
		$seller_id = (int) $seller_id;
		if ($user_id === ANONYMOUS || $seller_id <= 0 || !$this->has_follows_table())
		{
			return false;
		}

		$sql = 'SELECT follow_id FROM ' . $this->table_follows . '
			WHERE follower_user_id = ' . $user_id . '
				AND followed_user_id = ' . $seller_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$follow_id = (int) $this->db->sql_fetchfield('follow_id');
		$this->db->sql_freeresult($result);

		return $follow_id > 0;
	}

	private function follow_seller($seller_id)
	{
		$user_id = (int) $this->user->data['user_id'];
		$seller_id = (int) $seller_id;
		if ($user_id === ANONYMOUS || $seller_id <= 0 || $seller_id === $user_id || !$this->has_follows_table() || $this->is_following_seller($seller_id))
		{
			return;
		}

		$sql_ary = [
			'follower_user_id' => $user_id,
			'followed_user_id' => $seller_id,
			'follow_created'   => time(),
		];
		$this->db->sql_query('INSERT INTO ' . $this->table_follows . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
	}

	private function unfollow_seller($seller_id)
	{
		$user_id = (int) $this->user->data['user_id'];
		$seller_id = (int) $seller_id;
		if ($user_id === ANONYMOUS || $seller_id <= 0 || !$this->has_follows_table())
		{
			return;
		}

		$this->db->sql_query('DELETE FROM ' . $this->table_follows . '
			WHERE follower_user_id = ' . $user_id . '
				AND followed_user_id = ' . $seller_id);
	}

	private function notify_followers_new_ad($ad_id, $seller_id, $ad_title)
	{
		if ((isset($this->config['marketplace_allow_follows']) && empty($this->config['marketplace_allow_follows'])) || !$this->has_follows_table())
		{
			return;
		}

		$seller_id = (int) $seller_id;
		$sql = 'SELECT follower_user_id FROM ' . $this->table_follows . '
			WHERE followed_user_id = ' . $seller_id;
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$follower_id = (int) $row['follower_user_id'];
			if ($follower_id > 0 && $follower_id !== $seller_id)
			{
				$this->add_notification($follower_id, (int) $ad_id, 'seller_new_ad', $this->language->lang('MARKETPLACE_NOTIFICATION_FOLLOW_NEW_AD_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_FOLLOW_NEW_AD_MESSAGE', $ad_title));
			}
		}
		$this->db->sql_freeresult($result);
	}


	private function db_tools_table_exists($table)
	{
		if (empty($table))
		{
			return false;
		}
		if ($this->schema)
		{
			return $this->schema->table_exists($table);
		}
		if (!isset($this->column_exists_cache['table:' . $table]))
		{
			$this->db->sql_return_on_error(true);
			$result = $this->db->sql_query_limit('SELECT 1 FROM ' . $table, 1);
			$this->db->sql_return_on_error(false);
			$this->column_exists_cache['table:' . $table] = (bool) $result;
			if ($result)
			{
				$this->db->sql_freeresult($result);
			}
		}

		return $this->column_exists_cache['table:' . $table];
	}

	private function is_favorite_ad($ad_id)
	{
		if (array_key_exists((int) $ad_id, $this->favorite_cache))
		{
			return $this->favorite_cache[(int) $ad_id];
		}
		if ((int) $this->user->data['user_id'] === ANONYMOUS || !$this->db_tools_table_exists($this->table_favorites))
		{
			return false;
		}
		$sql = 'SELECT 1 FROM ' . $this->table_favorites . ' WHERE user_id = ' . (int) $this->user->data['user_id'] . ' AND ad_id = ' . (int) $ad_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$exists = (bool) $this->db->sql_fetchfield(0);
		$this->db->sql_freeresult($result);
		return $exists;
	}

	private function toggle_user_ad_collection($ad_id, $action)
	{
		$this->language->add_lang('common', 'mundophpbb/marketplace');
		if ((int) $this->user->data['user_id'] === ANONYMOUS)
		{
			\login_box('', $this->language->lang('LOGIN_REQUIRED'));
		}
		if (!\check_link_hash($this->request->variable('hash', ''), 'mp_collection'))
		{
			\trigger_error($this->language->lang('FORM_INVALID'), E_USER_WARNING);
		}
		$redirect = $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => $ad_id]);
		$sql = 'SELECT ad_id FROM ' . $this->table_ads . ' WHERE ad_id = ' . $ad_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$exists = (bool) $this->db->sql_fetchfield('ad_id');
		$this->db->sql_freeresult($result);
		if (!$exists)
		{
			\trigger_error($this->language->lang('MARKETPLACE_AD_NOT_FOUND'));
		}

		$table = ($action === 'favorite') ? $this->table_favorites : $this->table_compare;
		if (!$this->db_tools_table_exists($table))
		{
			\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
		}

		$user_id = (int) $this->user->data['user_id'];
		$sql = 'SELECT 1 FROM ' . $table . ' WHERE user_id = ' . $user_id . ' AND ad_id = ' . $ad_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$has = (bool) $this->db->sql_fetchfield(0);
		$this->db->sql_freeresult($result);

		if ($action === 'favorite')
		{
			if ($has)
			{
				$this->db->sql_query('DELETE FROM ' . $table . ' WHERE user_id = ' . $user_id . ' AND ad_id = ' . $ad_id);
				$message = 'MARKETPLACE_FAVORITE_REMOVED';
			}
			else
			{
				$this->safe_insert_user_ad_collection($table, [
					'user_id'       => $user_id,
					'ad_id'         => $ad_id,
					'favorite_time' => time(),
				]);
				$message = 'MARKETPLACE_FAVORITE_ADDED';
			}
		}
		else if ($action === 'compare_remove')
		{
			$this->db->sql_query('DELETE FROM ' . $table . ' WHERE user_id = ' . $user_id . ' AND ad_id = ' . $ad_id);
			$redirect = $this->helper->route('mundophpbb_marketplace_compare');
			$message = 'MARKETPLACE_COMPARE_REMOVED';
		}
		else
		{
			if (!$has)
			{
				$sql = 'SELECT COUNT(*) AS total FROM ' . $table . ' WHERE user_id = ' . $user_id;
				$result = $this->db->sql_query($sql);
				$total = (int) $this->db->sql_fetchfield('total');
				$this->db->sql_freeresult($result);
				if ($total >= 4)
				{
					\trigger_error($this->language->lang('MARKETPLACE_COMPARE_LIMIT'));
				}
				$this->safe_insert_user_ad_collection($table, [
					'user_id'      => $user_id,
					'ad_id'        => $ad_id,
					'compare_time' => time(),
				]);
			}
			$redirect = $this->helper->route('mundophpbb_marketplace_compare');
			$message = 'MARKETPLACE_COMPARE_ADDED';
		}
		\meta_refresh(1, $redirect);
		\trigger_error($this->language->lang($message) . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
	}


	private function safe_insert_user_ad_collection($table, array $sql_ary)
	{
		// Favoritos e comparacao possuem indice unico user_id + ad_id.
		// Cliques duplos ou requisicoes simultaneas podem passar pela checagem previa
		// e tentar inserir a mesma combinacao. Neste caso, ignoramos a duplicidade
		// em vez de deixar o DBAL gerar erro SQL fatal para o usuario.
		$this->db->sql_return_on_error(true);
		$result = $this->db->sql_query('INSERT INTO ' . $table . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
		$this->db->sql_return_on_error(false);

		return $result !== false;
	}

	/**
	 * Close the open purchases of an ad that is no longer available (sold, out of stock
	 * or deleted) and notify the buyers. The seller is notified only when someone else
	 * made the change.
	 *
	 * @param array $ad Ad row (ad_id, ad_title, user_id)
	 * @return int Number of purchases closed
	 */
	private function close_purchases_for_unavailable_ad(array $ad)
	{
		if (empty($this->table_purchases) || !$this->db_tools_table_exists($this->table_purchases))
		{
			return 0;
		}

		$actor = (int) $this->user->data['user_id'];
		$closed = \mundophpbb\marketplace\service\purchase_integrity::close_open_for_ad($this->db, $this->table_purchases, (int) $ad['ad_id'], $actor);
		$seller_id = (int) $ad['user_id'] !== $actor ? (int) $ad['user_id'] : 0;
		$this->notify_closed_purchases($closed, (int) $ad['ad_id'], (string) $ad['ad_title'], $seller_id);

		return count($closed);
	}

	/**
	 * Tell buyers that their open purchase was closed because the item is no longer
	 * available and, when someone else closed them, tell the seller too.
	 *
	 * @param array[] $closed    Rows returned by purchase_integrity::close_open_for_ad()
	 * @param int     $ad_id
	 * @param string  $ad_title  Stored (escaped) ad title
	 * @param int     $seller_id Seller to inform; 0 skips the seller notice
	 * @return void
	 */
	private function notify_closed_purchases(array $closed, $ad_id, $ad_title, $seller_id = 0)
	{
		if (empty($closed))
		{
			return;
		}

		foreach ($closed as $row)
		{
			$this->add_notification((int) $row['buyer_user_id'], (int) $ad_id, 'purchase_closed', $this->language->lang('MARKETPLACE_NOTIFICATION_PURCHASE_CLOSED_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_PURCHASE_CLOSED_MESSAGE', $ad_title));
		}

		if ((int) $seller_id > 0)
		{
			$this->add_notification((int) $seller_id, (int) $ad_id, 'sale_closed', $this->language->lang('MARKETPLACE_NOTIFICATION_PURCHASES_CLOSED_SELLER_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_PURCHASES_CLOSED_SELLER_MESSAGE', $ad_title, count($closed)));
		}
	}

	private function add_notification($user_id, $ad_id, $type, $title, $message)
	{
		$user_id = (int) $user_id;
		if ($user_id <= 0 || $user_id === ANONYMOUS)
		{
			return;
		}

		$sql_ary = [
			'user_id'              => $user_id,
			'ad_id'                => (int) $ad_id,
			'notification_type'    => substr((string) $type, 0, 50),
			'notification_title'   => substr((string) $title, 0, 255),
			'notification_message' => (string) $message,
			'notification_read'    => 0,
			'notification_time'    => time(),
		];
		$this->db->sql_query('INSERT INTO ' . $this->table_notifications . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
		if ($this->notifier)
		{
			$this->notifier->send((int) $user_id, (int) $ad_id, $type, $title, $message, (int) $this->db->sql_nextid());
		}
	}


	private function add_system_notification($ad_id, $type, $title, $message)
	{
		$sql_ary = [
			'user_id'              => 0,
			'ad_id'                => (int) $ad_id,
			'notification_type'    => substr((string) $type, 0, 50),
			'notification_title'   => substr((string) $title, 0, 255),
			'notification_message' => (string) $message,
			'notification_read'    => 0,
			'notification_time'    => time(),
		];

		$this->db->sql_query('INSERT INTO ' . $this->table_notifications . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
	}

	private function notify_admins_pending_ad($ad_id, $ad_title, $seller_id)
	{
		$ad_id = (int) $ad_id;
		$ad_title = (string) $ad_title;
		$seller_id = (int) $seller_id;

		$this->add_system_notification($ad_id, 'ad_pending', $this->language->lang('MARKETPLACE_NOTIFICATION_AD_PENDING_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_AD_PENDING_MESSAGE', $ad_title));

		if (empty($this->config['marketplace_notify_admin_pending_email']) || empty($this->config['email_enable']))
		{
			return;
		}

		$recipients = $this->get_pending_ad_admin_recipients();
		if (empty($recipients))
		{
			return;
		}

		$seller_name = isset($this->user->data['username']) ? (string) $this->user->data['username'] : '';
		if ($seller_id !== (int) $this->user->data['user_id'] || $seller_name === '')
		{
			$sql = 'SELECT username FROM ' . USERS_TABLE . ' WHERE user_id = ' . $seller_id;
			$result = $this->db->sql_query_limit($sql, 1);
			$seller_name = (string) $this->db->sql_fetchfield('username');
			$this->db->sql_freeresult($result);
		}

		// Absolute, plain-ampersand URL: e-mail clients cannot follow relative links.
		$ad_url = \generate_board_url() . '/app.php/marketplace/ad/' . (int) $ad_id;
		foreach ($recipients as $recipient)
		{
			$this->send_marketplace_email($recipient['user_email'], $recipient['username'], '@mundophpbb_marketplace/marketplace_pending_ad', [
				'SITENAME' => isset($this->config['sitename']) ? (string) $this->config['sitename'] : '',
				'AD_TITLE' => $ad_title,
				'AD_URL' => $ad_url,
				'SELLER_NAME' => $seller_name,
				'SELLER_ID' => $seller_id,
			], isset($recipient['user_lang']) ? (string) $recipient['user_lang'] : '');
		}
	}

	private function get_pending_ad_admin_recipients()
	{
		$user_ignore = defined('USER_IGNORE') ? (int) USER_IGNORE : 2;
		$user_founder = defined('USER_FOUNDER') ? (int) USER_FOUNDER : 3;
		$sql = 'SELECT DISTINCT u.user_id, u.username, u.user_email, u.user_lang
			FROM ' . USERS_TABLE . ' u
			LEFT JOIN ' . USER_GROUP_TABLE . ' ug ON ug.user_id = u.user_id AND ug.user_pending = 0
			LEFT JOIN ' . GROUPS_TABLE . " g ON g.group_id = ug.group_id
			WHERE u.user_email <> ''
				AND u.user_type <> " . $user_ignore . "
				AND (g.group_name = 'ADMINISTRATORS' OR u.user_type = " . $user_founder . ')';
		$result = $this->db->sql_query($sql);
		$recipients = [];
		$seen = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$email = trim((string) $row['user_email']);
			if ($email === '' || isset($seen[$email]) || !filter_var($email, FILTER_VALIDATE_EMAIL))
			{
				continue;
			}
			$seen[$email] = true;
			$recipients[] = $row;
		}
		$this->db->sql_freeresult($result);

		return $recipients;
	}

	private function send_marketplace_email($to, $to_name, $template_name, array $vars, $user_lang = '')
	{
		$to = trim((string) $to);
		if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL))
		{
			return;
		}

		if (!class_exists('messenger'))
		{
			include_once($this->root_path . 'includes/functions_messenger.' . $this->php_ext);
		}

		$messenger = new \messenger(false);
		$messenger->template($template_name, $user_lang !== '' ? $user_lang : (isset($this->config['default_lang']) ? (string) $this->config['default_lang'] : ''));
		$messenger->to($to, html_entity_decode((string) $to_name, ENT_QUOTES, 'UTF-8'));
		$messenger->from(isset($this->config['board_email']) ? (string) $this->config['board_email'] : '');
		$messenger->replyto(!empty($this->config['board_contact']) ? (string) $this->config['board_contact'] : (isset($this->config['board_email']) ? (string) $this->config['board_email'] : ''));
		$messenger->assign_vars($vars);
		$messenger->send(NOTIFY_EMAIL);
	}


	private function has_messages_table()
	{
		return !empty($this->table_messages) && $this->db_tools_table_exists($this->table_messages) && $this->db_tools_table_exists($this->table_conversations);
	}

	private function marketplace_contact_is_blocked($blocker_user_id, $blocked_user_id, $ad_id = 0)
	{
		if (!$this->db_tools_table_exists($this->table_message_blocks))
		{
			return false;
		}

		$where = 'blocker_user_id = ' . (int) $blocker_user_id . ' AND blocked_user_id = ' . (int) $blocked_user_id;
		$where .= ' AND (ad_id = 0 OR ad_id = ' . (int) $ad_id . ')';
		$sql = 'SELECT block_id FROM ' . $this->table_message_blocks . ' WHERE ' . $where;
		$result = $this->db->sql_query_limit($sql, 1);
		$blocked = (bool) $this->db->sql_fetchfield('block_id');
		$this->db->sql_freeresult($result);

		return $blocked;
	}

	private function can_send_marketplace_message($ad)
	{
		$user_id = (int) $this->user->data['user_id'];
		if (!$this->has_messages_table() || $user_id === ANONYMOUS || (int) $ad['ad_status'] !== 1 || (int) $ad['user_id'] === $user_id)
		{
			return false;
		}

		if ($this->marketplace_contact_is_blocked((int) $ad['user_id'], $user_id, (int) $ad['ad_id']) || $this->marketplace_contact_is_blocked($user_id, (int) $ad['user_id'], (int) $ad['ad_id']))
		{
			return false;
		}

		return true;
	}

	private function get_or_create_marketplace_conversation($ad)
	{
		$buyer_id = (int) $this->user->data['user_id'];
		$seller_id = (int) $ad['user_id'];
		$ad_id = (int) $ad['ad_id'];

		$sql = 'SELECT conversation_id FROM ' . $this->table_conversations . '
			WHERE ad_id = ' . $ad_id . '
				AND buyer_user_id = ' . $buyer_id . '
				AND seller_user_id = ' . $seller_id;
		$result = $this->db->sql_query_limit($sql, 1);
		$conversation_id = (int) $this->db->sql_fetchfield('conversation_id');
		$this->db->sql_freeresult($result);

		if ($conversation_id > 0)
		{
			return $conversation_id;
		}

		$now = time();
		$this->db->sql_query('INSERT INTO ' . $this->table_conversations . ' ' . $this->db->sql_build_array('INSERT', [
			'ad_id' => $ad_id,
			'buyer_user_id' => $buyer_id,
			'seller_user_id' => $seller_id,
			'conversation_status' => 0,
			'conversation_created' => $now,
			'conversation_updated' => $now,
			'last_message_time' => 0,
		]));

		return (int) $this->db->sql_nextid();
	}

	private function check_message_antispam($user_id)
	{
		$honeypot = $this->request->variable('mp_contact_homepage', '', true);
		if ($honeypot !== '')
		{
			\trigger_error($this->language->lang('MARKETPLACE_MESSAGE_SPAM_DETECTED'));
		}

		$form_time = $this->request->variable('mp_contact_time', 0);
		if ($form_time <= 0 || time() - (int) $form_time < 2)
		{
			\trigger_error($this->language->lang('MARKETPLACE_MESSAGE_SPAM_DETECTED'));
		}

		$limit = isset($this->config['marketplace_message_limit_per_hour']) ? (int) $this->config['marketplace_message_limit_per_hour'] : 10;
		$limit = max(1, $limit);
		$since = time() - 3600;
		$sql = 'SELECT COUNT(*) AS total FROM ' . $this->table_messages . '
			WHERE sender_user_id = ' . (int) $user_id . '
				AND message_time >= ' . $since;
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);
		if ($total >= $limit)
		{
			\trigger_error($this->language->lang('MARKETPLACE_MESSAGE_LIMIT_REACHED'));
		}
	}

	private function send_marketplace_message_from_ad($ad)
	{
		if (!$this->can_send_marketplace_message($ad))
		{
			\trigger_error($this->language->lang('MARKETPLACE_CONTACT_UNAVAILABLE'));
		}

		$user_id = (int) $this->user->data['user_id'];
		$this->check_message_antispam($user_id);

		$message = trim($this->request->variable('message_text', '', true));
		if ($message === '')
		{
			\trigger_error($this->language->lang('MARKETPLACE_MESSAGE_EMPTY'));
		}
		$message = truncate_string($message, 4000, 4000, false, '');

		$conversation_id = $this->get_or_create_marketplace_conversation($ad);
		$now = time();
		$sql_ary = [
			'conversation_id' => $conversation_id,
			'ad_id' => (int) $ad['ad_id'],
			'sender_user_id' => $user_id,
			'recipient_user_id' => (int) $ad['user_id'],
			'message_text' => $message,
			'message_ip' => (string) $this->user->ip,
			'message_time' => $now,
			'message_read' => 0,
			'message_reported' => 0,
		];
		$this->db->sql_query('INSERT INTO ' . $this->table_messages . ' ' . $this->db->sql_build_array('INSERT', $sql_ary));
		$this->db->sql_query('UPDATE ' . $this->table_conversations . ' SET conversation_updated = ' . $now . ', last_message_time = ' . $now . ' WHERE conversation_id = ' . $conversation_id);

		if ($this->column_exists($this->table_ads, 'ad_contact_count'))
		{
			$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ad_contact_count = ad_contact_count + 1 WHERE ad_id = ' . (int) $ad['ad_id']);
		}

		$this->add_notification((int) $ad['user_id'], (int) $ad['ad_id'], 'message_received', $this->language->lang('MARKETPLACE_NOTIFICATION_MESSAGE_RECEIVED_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_MESSAGE_RECEIVED_MESSAGE', $ad['ad_title']));
	}

	private function handle_quick_action($action, &$ad)
	{
		if (!$this->request->is_set_post('submit_action') || !\check_form_key('mundophpbb_marketplace_action'))
		{
			\trigger_error($this->language->lang('FORM_INVALID'));
		}

		$ad_id = (int) $ad['ad_id'];
		$now = time();
		$redirect = $this->helper->route('mundophpbb_marketplace_view', ['ad_id' => $ad_id]);

		switch ($action)
		{
			case 'make_offer':
				$offers = $this->get_offers_service();
				if (!$this->can_interact_with_ad($ad) || !empty($ad['ad_reserved']))
				{
					\trigger_error($this->language->lang('MARKETPLACE_OFFER_NOT_ALLOWED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
				}
				$offer_message = $this->request->variable('offer_message', '', true);
				if ($offer_message !== '' && $this->find_forbidden_terms($offer_message))
				{
					\trigger_error($this->language->lang('MARKETPLACE_FORBIDDEN_TERMS_FOUND', implode(', ', $this->find_forbidden_terms($offer_message))) . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
				}
				$amount = $this->parse_price_amount($this->request->variable('offer_amount', '', true));
				$response = $offers->make($ad, (int) $this->user->data['user_id'], $amount, $offer_message, $now);
				if (isset($response['error']))
				{
					\trigger_error($this->service_error_message($response, $ad) . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
				}
				$this->add_notification((int) $ad['user_id'], $ad_id, 'offer_new', $this->language->lang('MARKETPLACE_NOTIFICATION_OFFER_NEW_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_OFFER_NEW_MESSAGE', $this->user->data['username'], $this->format_offer_amount($amount, $ad), $ad['ad_title']));
				\meta_refresh(3, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_OFFER_SENT', $this->format_offer_amount($amount, $ad), $offers->expire_days()) . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'ask_question':
				$questions = $this->get_questions_service();
				if (!$questions->available() || !$this->can_interact_with_ad($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_QUESTION_NOT_ALLOWED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
				}
				$question_text = $this->request->variable('question_text', '', true);
				if ($this->find_forbidden_terms($question_text))
				{
					\trigger_error($this->language->lang('MARKETPLACE_FORBIDDEN_TERMS_FOUND', implode(', ', $this->find_forbidden_terms($question_text))) . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
				}
				$response = $questions->ask($ad, (int) $this->user->data['user_id'], $question_text, $now);
				if (isset($response['error']))
				{
					\trigger_error($this->service_error_message($response, $ad) . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
				}
				$this->add_notification((int) $ad['user_id'], $ad_id, 'question_new', $this->language->lang('MARKETPLACE_NOTIFICATION_QUESTION_NEW_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_QUESTION_NEW_MESSAGE', $this->user->data['username'], $ad['ad_title'], $response['question']['question_text']));
				\meta_refresh(3, $redirect . '#mp-questions');
				\trigger_error($this->language->lang('MARKETPLACE_QUESTION_SENT') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '#mp-questions">', '</a>'));
			break;

			case 'answer_question':
			case 'delete_question':
				$questions = $this->get_questions_service();
				$question = $questions->available() ? $questions->get($this->request->variable('question_id', 0)) : false;
				if (!$question || (int) $question['ad_id'] !== $ad_id)
				{
					\trigger_error($this->language->lang('MARKETPLACE_QUESTION_NOT_ALLOWED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
				}
				$is_mod_actor = $this->auth->acl_get('m_marketplace_edit');
				if ($action === 'answer_question')
				{
					$response = $questions->answer((int) $question['question_id'], (int) $this->user->data['user_id'], $this->request->variable('answer_text', '', true), $is_mod_actor, $now);
				}
				else
				{
					$response = $questions->delete((int) $question['question_id'], (int) $this->user->data['user_id'], $is_mod_actor);
				}
				if (isset($response['error']))
				{
					\trigger_error($this->service_error_message($response, $ad) . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
				}
				if ($action === 'answer_question' && !empty($response['first_answer']) && (int) $question['asker_id'] !== (int) $this->user->data['user_id'])
				{
					$this->add_notification((int) $question['asker_id'], $ad_id, 'question_answered', $this->language->lang('MARKETPLACE_NOTIFICATION_QUESTION_ANSWERED_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_QUESTION_ANSWERED_MESSAGE', $ad['ad_title']));
				}
				\meta_refresh(2, $redirect . '#mp-questions');
				\trigger_error($this->language->lang($action === 'answer_question' ? 'MARKETPLACE_ANSWER_SAVED' : 'MARKETPLACE_QUESTION_DELETED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '#mp-questions">', '</a>'));
			break;

			case 'follow_seller':
				if (!$this->can_follow_seller($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$this->follow_seller((int) $ad['user_id']);
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_SELLER_FOLLOWED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'unfollow_seller':
				if ((int) $this->user->data['user_id'] === ANONYMOUS)
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$this->unfollow_seller((int) $ad['user_id']);
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_SELLER_UNFOLLOWED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'approve':
				if (!$this->can_approve_ad($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$sql_ary = [
					'ad_status'     => 1,
					'ad_expires'      => $this->calculate_expiration_time($now, (int) $ad['cat_id']),
					'ad_updated'      => $now,
					'ad_expired_at'   => 0,
					'ad_approved_at'  => $now,
					'ad_approved_by'  => (int) $this->user->data['user_id'],
					'ad_hidden_at'    => 0,
					'ad_hidden_by'    => 0,
					'ad_hidden_reason'=> '',
				];
				$sql_ary = $this->filter_existing_ad_columns($sql_ary);
				$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . ' WHERE ad_id = ' . $ad_id);
				$this->add_notification((int) $ad['user_id'], $ad_id, 'approved', $this->language->lang('MARKETPLACE_NOTIFICATION_APPROVED_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_APPROVED_MESSAGE', $ad['ad_title']));
				$this->notify_followers_new_ad($ad_id, (int) $ad['user_id'], $ad['ad_title']);
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_AD_APPROVED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'pause':
				if (!$this->can_pause_ad($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$this->get_ad_pause()->pause('ad_id = ' . $ad_id, $now);
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_AD_PAUSED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'resume':
				if (!$this->can_resume_ad($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$this->get_ad_pause()->resume('ad_id = ' . $ad_id, $now);
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_AD_RESUMED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'reserve':
			case 'unreserve':
				if (!$this->can_toggle_reserved($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$reserve = ($action === 'reserve');
				$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', [
					'ad_reserved'    => $reserve ? 1 : 0,
					'ad_reserved_at' => $reserve ? $now : 0,
					'ad_updated'     => $now,
				]) . ' WHERE ad_id = ' . $ad_id);
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang($reserve ? 'MARKETPLACE_AD_RESERVED' : 'MARKETPLACE_AD_UNRESERVED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'mark_sold':
				if (!$this->can_mark_sold($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$sql_ary = [
					'ad_status'  => 2,
					'ad_sold_at' => $now,
					'ad_quantity'=> 0,
					'ad_updated' => $now,
					'ad_reserved' => 0,
				];
				$sql_ary = $this->filter_existing_ad_columns($sql_ary);
				$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . ' WHERE ad_id = ' . $ad_id);
				$this->close_purchases_for_unavailable_ad($ad);
				if ((int) $ad['user_id'] !== (int) $this->user->data['user_id'])
				{
					$this->add_notification((int) $ad['user_id'], $ad_id, 'sold', $this->language->lang('MARKETPLACE_NOTIFICATION_SOLD_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_SOLD_MESSAGE', $ad['ad_title']));
				}
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_AD_MARKED_SOLD') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'stock_increase':
			case 'stock_decrease':
			case 'stock_out':
				if (!$this->can_manage_stock($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$quantity = isset($ad['ad_quantity']) ? max(0, (int) $ad['ad_quantity']) : 1;
				if ($action === 'stock_increase')
				{
					$quantity++;
				}
				else if ($action === 'stock_decrease')
				{
					$quantity = max(0, $quantity - 1);
				}
				else
				{
					$quantity = 0;
				}

				$sql_ary = [
					'ad_quantity' => $quantity,
					'ad_updated'  => $now,
				];
				if ($quantity <= 0)
				{
					$sql_ary['ad_status'] = 2;
					$sql_ary['ad_sold_at'] = $now;
				}
				else if ((int) $ad['ad_status'] === 2)
				{
					$sql_ary['ad_status'] = 1;
					$sql_ary['ad_sold_at'] = 0;
					if (empty($ad['ad_expires']))
					{
						$sql_ary['ad_expires'] = $this->calculate_expiration_time($now, (int) $ad['cat_id']);
					}
				}
				$sql_ary = $this->filter_existing_ad_columns($sql_ary);
				$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . ' WHERE ad_id = ' . $ad_id);
				if ($quantity <= 0)
				{
					$this->close_purchases_for_unavailable_ad($ad);
				}
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_STOCK_UPDATED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'renew':
				if (!$this->can_renew_ad($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$is_expired = ((int) $ad['ad_status'] === 3);
				$new_status = ($is_expired && $this->config['marketplace_require_approval'] && !$this->auth->acl_get('m_marketplace_edit')) ? 0 : 1;
				$sql_ary = [
					'ad_status'       => $new_status,
					'ad_expires'      => ($new_status === 1) ? $this->calculate_expiration_time($now, (int) $ad['cat_id']) : 0,
					'ad_updated'      => $now,
					'ad_last_renewed' => $now,
					'ad_sold_at'      => 0,
					'ad_expired_at'   => 0,
				];
				$sql_ary = $this->filter_existing_ad_columns($sql_ary);
				$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . ' WHERE ad_id = ' . $ad_id);
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang($new_status === 0 ? 'MARKETPLACE_AD_RENEWED_PENDING' : 'MARKETPLACE_AD_RENEWED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;


			case 'bump':
				if (!$this->can_bump_ad($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$sql_ary = [
					'ad_last_bumped' => $now,
					'ad_updated'     => $now,
				];
				$sql_ary = $this->filter_existing_ad_columns($sql_ary);
				$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . ' WHERE ad_id = ' . $ad_id);
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_AD_BUMPED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'feature':
				if (isset($this->config['marketplace_allow_featured']) && empty($this->config['marketplace_allow_featured']))
				{
					\trigger_error($this->language->lang('MARKETPLACE_FEATURED_DISABLED'));
				}

				if (!$this->can_feature_ad($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$days = max(1, $this->request->variable('featured_days', (int) $this->config['marketplace_featured_days']));
				$sql_ary = [
					'ad_featured_until' => $now + ($days * 86400),
					'ad_featured_by'    => (int) $this->user->data['user_id'],
					'ad_updated'        => $now,
				];
				$sql_ary = $this->filter_existing_ad_columns($sql_ary);
				$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . ' WHERE ad_id = ' . $ad_id);
				$this->add_notification((int) $ad['user_id'], $ad_id, 'featured', $this->language->lang('MARKETPLACE_NOTIFICATION_FEATURED_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_FEATURED_MESSAGE', $ad['ad_title']));
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_AD_FEATURED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'boost':
				if (isset($this->config['marketplace_allow_boosted']) && empty($this->config['marketplace_allow_boosted']))
				{
					\trigger_error($this->language->lang('MARKETPLACE_BOOSTED_DISABLED'));
				}

				if (!$this->can_boost_ad($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$days = max(1, $this->request->variable('boosted_days', (int) $this->config['marketplace_boosted_days']));
				$sql_ary = [
					'ad_boosted_until' => $now + ($days * 86400),
					'ad_boosted_by'    => (int) $this->user->data['user_id'],
					'ad_updated'       => $now,
				];
				$sql_ary = $this->filter_existing_ad_columns($sql_ary);
				$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . ' WHERE ad_id = ' . $ad_id);
				$this->add_notification((int) $ad['user_id'], $ad_id, 'boosted', $this->language->lang('MARKETPLACE_NOTIFICATION_BOOSTED_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_BOOSTED_MESSAGE', $ad['ad_title']));
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_AD_BOOSTED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'unboost':
				if (!$this->can_unboost_ad($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$sql_ary = [
					'ad_boosted_until' => 0,
					'ad_boosted_by'    => 0,
					'ad_updated'       => $now,
				];
				$sql_ary = $this->filter_existing_ad_columns($sql_ary);
				$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . ' WHERE ad_id = ' . $ad_id);
				$this->add_notification((int) $ad['user_id'], $ad_id, 'unboosted', $this->language->lang('MARKETPLACE_NOTIFICATION_UNBOOSTED_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_UNBOOSTED_MESSAGE', $ad['ad_title']));
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_AD_UNBOOSTED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'unfeature':
				if (!$this->can_unfeature_ad($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$sql_ary = [
					'ad_featured_until' => 0,
					'ad_featured_by'    => 0,
					'ad_updated'        => $now,
				];
				$sql_ary = $this->filter_existing_ad_columns($sql_ary);
				$this->db->sql_query('UPDATE ' . $this->table_ads . ' SET ' . $this->db->sql_build_array('UPDATE', $sql_ary) . ' WHERE ad_id = ' . $ad_id);
				$this->add_notification((int) $ad['user_id'], $ad_id, 'unfeatured', $this->language->lang('MARKETPLACE_NOTIFICATION_UNFEATURED_TITLE'), $this->language->lang('MARKETPLACE_NOTIFICATION_UNFEATURED_MESSAGE', $ad['ad_title']));
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_AD_UNFEATURED') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;


			case 'request_featured':
				if (!$this->can_request_promotion($ad, 'featured'))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$package = $this->get_requested_promotion_package('featured');
				$days = $package ? (int) $package['package_days'] : max(1, $this->request->variable('featured_days', isset($this->config['marketplace_featured_days']) ? (int) $this->config['marketplace_featured_days'] : 14));
				$promotion_id = $this->create_promotion_request($ad, 'featured', $days, $package);
				$paypal_url = $this->build_paypal_payment_url($promotion_id);
				if ($paypal_url)
				{
					// External PayPal redirects must bypass phpBB's local redirect check.
					\redirect($paypal_url, false, true);
				}
				if ($this->promotion_uses_pix($promotion_id))
				{
					\redirect($this->helper->route('mundophpbb_marketplace_payment', ['context' => 'promotion', 'id' => $promotion_id]));
				}

				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_PROMOTION_REQUEST_SENT') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'request_boosted':
				if (!$this->can_request_promotion($ad, 'boosted'))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$package = $this->get_requested_promotion_package('boosted');
				$days = $package ? (int) $package['package_days'] : max(1, $this->request->variable('boosted_days', isset($this->config['marketplace_boosted_days']) ? (int) $this->config['marketplace_boosted_days'] : 7));
				$promotion_id = $this->create_promotion_request($ad, 'boosted', $days, $package);
				$paypal_url = $this->build_paypal_payment_url($promotion_id);
				if ($paypal_url)
				{
					// External PayPal redirects must bypass phpBB's local redirect check.
					\redirect($paypal_url, false, true);
				}
				if ($this->promotion_uses_pix($promotion_id))
				{
					\redirect($this->helper->route('mundophpbb_marketplace_payment', ['context' => 'promotion', 'id' => $promotion_id]));
				}

				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_PROMOTION_REQUEST_SENT') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;


			case 'send_message':
				if ((int) $this->user->data['user_id'] === ANONYMOUS || (int) $ad['ad_status'] !== 1 || (int) $ad['user_id'] === (int) $this->user->data['user_id'])
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$this->send_marketplace_message_from_ad($ad);
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_MESSAGE_SENT') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'buy':
				$offer = $this->request->variable('use_offer', 0) ? $this->get_offer_for_purchase($ad) : null;
				if ($offer === false || (!$offer && !$this->can_buy_ad($ad)))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				if (!$this->create_purchase_request($ad, 0, 'manual', $offer))
				{
					\trigger_error($this->language->lang('MARKETPLACE_PURCHASE_SOLD_OUT') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
				}
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_PURCHASE_REQUEST_SENT') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			case 'buy_paypal':
				$offer = $this->request->variable('use_offer', 0) ? $this->get_offer_for_purchase($ad) : null;
				if ($offer ? !$this->can_pay_offer_with_paypal($ad) : ($offer === false || !$this->can_buy_ad_with_paypal($ad)))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$purchase_id = $this->create_purchase_request($ad, 3, 'paypal', $offer);
				if (!$purchase_id)
				{
					\trigger_error($this->language->lang('MARKETPLACE_PURCHASE_SOLD_OUT') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
				}
				$paypal_url = $this->build_paypal_purchase_url($purchase_id);
				if (!$paypal_url)
				{
					\trigger_error($this->language->lang('MARKETPLACE_PAYPAL_NOT_CONFIGURED'));
				}

				// External PayPal redirects must bypass phpBB's local redirect check.
				\redirect($paypal_url, false, true);
			break;

			case 'buy_pix':
				$offer = $this->request->variable('use_offer', 0) ? $this->get_offer_for_purchase($ad) : null;
				if ($offer ? !$this->can_pay_offer_with_pix($ad) : ($offer === false || !$this->can_buy_ad_with_pix($ad)))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}
				$purchase_id = $this->create_purchase_request($ad, 3, 'pix', $offer);
				if (!$purchase_id)
				{
					\trigger_error($this->language->lang('MARKETPLACE_PURCHASE_SOLD_OUT') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
				}
				\redirect($this->helper->route('mundophpbb_marketplace_payment', ['context' => 'purchase', 'id' => $purchase_id]));
			break;

			case 'report':
				if (!$this->can_report_ad($ad))
				{
					\trigger_error($this->language->lang('MARKETPLACE_NO_PERMISSION'));
				}

				$reason = $this->request->variable('report_reason', '', true);
				$report_type = $this->request->variable('report_type', 'ad');
				$this->create_report($ad, $reason, $report_type);
				\meta_refresh(2, $redirect);
				\trigger_error($this->language->lang('MARKETPLACE_REPORT_SENT') . '<br /><br />' . $this->language->lang('RETURN_PAGE', '<a href="' . $redirect . '">', '</a>'));
			break;

			default:
				\trigger_error($this->language->lang('MARKETPLACE_ACTION_NOT_ALLOWED'));
			break;
		}
	}
}
