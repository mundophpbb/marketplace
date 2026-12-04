<?php
namespace mundophpbb\marketplace\service;

/** Localized default help center content. */
class help_defaults
{
	public static function get($lang)
	{
		$locale = strpos(strtolower((string) $lang), 'pt') === 0 ? 'pt_br' : 'en';
		return require __DIR__ . '/../language/' . $locale . '/help_articles.php';
	}

	/** New articles can be imported without replacing existing content. */
	public static function additions($lang)
	{
		$slugs = ['price-history', 'delivery-tracking', 'seller-storefront', 'negotiation-center', 'seller-performance', 'trust-indicators', 'bulk-actions', 'reuse-listing'];
		return array_values(array_filter(self::get($lang), function ($article) use ($slugs)
		{
			return in_array($article[1], $slugs, true);
		}));
	}
}
