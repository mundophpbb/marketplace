<?php
namespace mundophpbb\marketplace\service;

/** Localized default help center content. */
class help_defaults
{
	/**
	 * Languages that ship default articles (folders with help_articles.php).
	 *
	 * @return string[] e.g. ['en', 'pt_br']
	 */
	public static function locales()
	{
		$locales = [];
		foreach (glob(__DIR__ . '/../language/*/help_articles.php') ?: [] as $file)
		{
			$locales[] = basename(dirname($file));
		}
		sort($locales);
		return $locales;
	}

	/**
	 * Map a phpBB language name (en, pt_br, pt, en_us...) to a bundled locale.
	 *
	 * @param string $lang
	 * @return string
	 */
	public static function locale_for($lang)
	{
		$lang = strtolower(trim((string) $lang));
		if ($lang !== '' && preg_match('/^[a-z0-9_-]+$/', $lang) && in_array($lang, self::locales(), true))
		{
			return $lang;
		}
		return strpos($lang, 'pt') === 0 ? 'pt_br' : 'en';
	}

	public static function get($lang)
	{
		return require __DIR__ . '/../language/' . self::locale_for($lang) . '/help_articles.php';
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
