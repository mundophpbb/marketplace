<?php
/**
 *
 * Marketplace UCP language (English)
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	'UCP_MARKETPLACE_TITLE'   => 'Marketplace',
	'UCP_MARKETPLACE_OVERVIEW' => 'Marketplace summary',
	'UCP_MARKETPLACE_ADS' => 'My ads',
	'UCP_MARKETPLACE_PROMOTIONS' => 'My promotions',
	'UCP_MARKETPLACE_FAVORITES' => 'Favorites',
	'UCP_MARKETPLACE_PAYMENTS' => 'Payment history',
	'UCP_MARKETPLACE_NOTIFICATIONS' => 'Marketplace notifications',

	// Marketplace sales/orders v1.4.19
	'UCP_MARKETPLACE_PURCHASES' => 'Purchase history',
	'UCP_MARKETPLACE_SALES' => 'Sales history',
	'UCP_MARKETPLACE_CONVERSATIONS' => 'Marketplace conversations',
	'UCP_MARKETPLACE_SEARCHES' => 'Saved searches',
	'UCP_MARKETPLACE_OFFERS' => 'Offers',
	'MP_NEG_TITLE' => 'Negotiation center',
	'MP_NEG_EXPLAIN' => 'Recent activity (up to 30 entries from bounded recent records). Offer and order states are current, not a complete audit trail.',
	'MP_NEG_EMPTY' => 'No recent negotiation activity.',
	'MP_NEG_OFFER' => 'Offer last updated',
	'MP_NEG_ORDER' => 'Order created (current status)',
	'MP_NEG_SHIPMENT' => 'Shipment recorded',
	'MP_NEG_RECEIPT' => 'Receipt confirmed',
	'MP_NEG_MESSAGE' => 'Latest conversation activity',
	'MP_PERF_TITLE' => 'Seller performance',
	'MP_PERF_EXPLAIN' => 'Cumulative counters for your remaining listings and recorded sales orders.',
	'MP_PERF_VIEWS' => 'Views',
	'MP_PERF_CONTACTS' => 'Contact actions',
	'MP_PERF_FAVORITES' => 'Current favorites',
	'MP_PERF_APPROVED' => 'Approved orders',
	'MP_PERF_COMPLETED' => 'Completed orders',
	'MP_PERF_CONTACT_RATE' => 'Contacts per 100 views',
	'MP_PERF_NOTE' => 'Contact actions can repeat; this ratio is not a unique visitor or sales conversion rate. Deleted listings are excluded from listing counters. Orders are counted separately.',
	'MP_PERF_TOP' => 'Most viewed listings (up to five)',
	'MP_PERF_ROW' => '%1$d views · %2$d contact actions',
	'MP_PERF_EMPTY' => 'No listings with recorded views.',
	'MP_PERF_RATIO' => '%s',
]);
