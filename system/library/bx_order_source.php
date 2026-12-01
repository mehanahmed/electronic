<?php
// Where an order came from (Facebook, TikTok, Google, ...), worked out from what the browser brings:
// ad click ids (fbclid, ttclid, gclid), utm_source, the referring site, or the in-app browser of a social app.
// Used by the storefront (catalog/controller/startup/bx_source.php remembers it per visitor, the order model saves it)
// and by the admin order list (older orders: guessed from their saved user agent).
class BxOrderSource {
	// code => label; every code has an icon at admin/view/image/order-source/<code>.svg
	public static $labels = array(
		'facebook'  => 'Facebook',
		'instagram' => 'Instagram',
		'messenger' => 'Messenger',
		'tiktok'    => 'TikTok',
		'google'    => 'Google',
		'youtube'   => 'YouTube',
		'whatsapp'  => 'WhatsApp',
		'linkedin'  => 'LinkedIn',
		'snapchat'  => 'Snapchat',
		'pinterest' => 'Pinterest',
		'admin'     => 'Added in admin',
		'website'   => 'Website (direct)',
		'other'     => 'Other site'
	);

	// array('source' => code, 'detail' => campaign / site) for a visit that says where it came from, else null.
	// $get: the query parameters; $referer: the Referer header; $own_host: this shop's host, never a source.
	public static function fromVisit(array $get, $referer, $own_host, $user_agent = '') {
		$param = function ($key) use ($get) {
			return isset($get[$key]) && is_string($get[$key]) ? trim(html_entity_decode($get[$key], ENT_QUOTES, 'UTF-8')) : '';
		};

		$campaign = utf8_substr($param('utm_campaign'), 0, 100);
		$utm = strtolower($param('utm_source'));

		if ($utm !== '') {
			$map = array(
				'instagram' => '/^(ig|insta|instagram)/',
				'messenger' => '/messenger/',
				'facebook'  => '/^(fb|facebook|meta)/',
				'tiktok'    => '/^(tt|tiktok)/',
				'youtube'   => '/^(yt|youtube)/',
				'google'    => '/^(google|adwords|gads)/',
				'whatsapp'  => '/^(wa|whatsapp)/',
				'linkedin'  => '/^(li$|lnkd|linkedin)/',
				'snapchat'  => '/^(sc$|snap)/',
				'pinterest' => '/^(pin$|pinterest)/'
			);

			foreach ($map as $code => $pattern) {
				if (preg_match($pattern, $utm)) {
					return array('source' => $code, 'detail' => $campaign);
				}
			}

			return array('source' => 'other', 'detail' => utf8_substr($utm . ($campaign !== '' ? ' · ' . $campaign : ''), 0, 100));
		}

		if ($param('fbclid') !== '') {
			$app = self::fromUserAgent($user_agent);

			return array('source' => in_array($app, array('instagram', 'messenger')) ? $app : 'facebook', 'detail' => $campaign !== '' ? $campaign : 'Ad / post link');
		}

		if ($param('ttclid') !== '') {
			return array('source' => 'tiktok', 'detail' => $campaign !== '' ? $campaign : 'Ad');
		}

		if ($param('gclid') !== '' || $param('gbraid') !== '' || $param('wbraid') !== '') {
			return array('source' => 'google', 'detail' => $campaign !== '' ? $campaign : 'Google Ads');
		}

		// LinkedIn, Snapchat and Pinterest ad click ids
		foreach (array('li_fat_id' => 'linkedin', 'ScCid' => 'snapchat', 'sccid' => 'snapchat', 'epik' => 'pinterest') as $key => $code) {
			if ($param($key) !== '') {
				return array('source' => $code, 'detail' => $campaign !== '' ? $campaign : 'Ad');
			}
		}

		$host = strtolower((string)parse_url((string)$referer, PHP_URL_HOST));
		$host = preg_replace('/^www\./', '', $host);

		// own host from HTTP_HOST may carry a port ("shop.com:8080"); the referrer's host never does
		if ($host === '' || $host === preg_replace(array('/^www\./', '/:\d+$/'), '', strtolower((string)$own_host))) {
			return null;
		}

		$sites = array(
			'messenger' => '/(^|\.)messenger\.com$|^lm\.facebook\.com$/',
			'facebook'  => '/(^|\.)(facebook\.com|fb\.com|fb\.me)$/',
			'instagram' => '/(^|\.)instagram\.com$/',
			'tiktok'    => '/(^|\.)tiktok\.com$/',
			'youtube'   => '/(^|\.)(youtube\.com|youtu\.be)$/',
			'google'    => '/(^|\.)google\.(com|[a-z]{2}|co\.[a-z]{2}|com\.[a-z]{2})$/', // google.com, .com.bd, .co.uk; not google.evil.com
			'whatsapp'  => '/(^|\.)(whatsapp\.com|wa\.me)$/',
			'linkedin'  => '/(^|\.)(linkedin\.com|lnkd\.in)$/',
			'snapchat'  => '/(^|\.)snapchat\.com$/',
			'pinterest' => '/(^|\.)(pinterest\.(com|[a-z]{2}|co\.[a-z]{2}|com\.[a-z]{2})|pin\.it)$/'
		);

		foreach ($sites as $code => $pattern) {
			if (preg_match($pattern, $host)) {
				return array('source' => $code, 'detail' => $code == 'google' ? 'Search' : '');
			}
		}

		return array('source' => 'other', 'detail' => utf8_substr($host, 0, 100));
	}

	// the social app whose built-in browser this is, or '' (a normal browser)
	public static function fromUserAgent($user_agent) {
		$ua = (string)$user_agent;

		if (preg_match('/MessengerForiOS|Orca-Android|MessengerLite/i', $ua)) {
			return 'messenger';
		}

		if (stripos($ua, 'Instagram') !== false) {
			return 'instagram';
		}

		if (preg_match('/FBAN|FBAV|FB_IAB|FBIOS/', $ua)) {
			return 'facebook';
		}

		if (preg_match('/musical_ly|BytedanceWebview|TikTok|trill_/i', $ua)) {
			return 'tiktok';
		}

		if (stripos($ua, 'WhatsApp') !== false) {
			return 'whatsapp';
		}

		if (stripos($ua, 'LinkedInApp') !== false) {
			return 'linkedin';
		}

		if (stripos($ua, 'Snapchat') !== false) {
			return 'snapchat';
		}

		if (stripos($ua, 'Pinterest') !== false) {
			return 'pinterest';
		}

		return '';
	}
}
