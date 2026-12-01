<?php
// Storefront footer lists edited in admin Settings > Footer: contacts, quick links, shops, social links.
// Used by admin/controller/setting/setting.php and catalog/controller/common/footer.php.
class FooterSettings {
	const CONTACT_TYPES = array('phone' => 'Phone', 'whatsapp' => 'WhatsApp', 'email' => 'Email');
	const NETWORKS = array('facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'whatsapp' => 'WhatsApp', 'messenger' => 'Messenger', 'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn');

	// Saved lists, or the older single footer fields when the lists were never saved.
	public static function get($config) {
		if ($config->get('config_footer_v2')) {
			$footer = array();

			foreach (array('contacts', 'links', 'shops', 'socials') as $key) {
				$footer['config_footer_' . $key] = (array)$config->get('config_footer_' . $key);
			}

			return $footer;
		}

		$contacts = array();

		foreach (preg_split('/\r?\n/', (string)$config->get('config_footer_phones')) as $line) {
			if (trim($line) !== '') {
				$contacts[] = array('type' => 'phone', 'label' => '', 'value' => trim($line));
			}
		}

		$whatsapp = (string)$config->get('config_footer_whatsapp');

		if ($whatsapp !== '') {
			$contacts[] = array('type' => 'whatsapp', 'label' => 'WhatsApp Chat', 'value' => $whatsapp);
		}

		$links = array();

		foreach (array(
			'Track Order'          => 'index.php?route=information/track',
			'About Us'             => 'index.php?route=information/information&information_id=4',
			'Contact Us'           => 'index.php?route=information/contact',
			'Delivery Information' => 'index.php?route=information/information&information_id=6',
			'EMI Policy'           => 'index.php?route=information/information&information_id=10',
			'Privacy Policy'       => 'index.php?route=information/information&information_id=3',
			'Return & Refund'      => 'index.php?route=information/information&information_id=9',
			'Sell or Exchange'     => 'index.php?route=information/information&information_id=11',
			'Terms & Conditions'   => 'index.php?route=information/information&information_id=5'
		) as $title => $url) {
			$links[] = array('title' => $title, 'url' => $url);
		}

		$shops = array();

		for ($n = 1; $n <= 3; $n++) {
			$name = (string)$config->get('config_footer_shop' . $n . '_name');
			$address = (string)$config->get('config_footer_shop' . $n . '_address');

			if ($name !== '' || $address !== '') {
				$shops[] = array('name' => $name, 'address' => $address);
			}
		}

		$socials = array();

		if ($config->get('config_footer_facebook')) {
			$socials[] = array('network' => 'facebook', 'url' => $config->get('config_footer_facebook'));
		}

		if ($whatsapp !== '') {
			$socials[] = array('network' => 'whatsapp', 'url' => 'https://wa.me/' . self::digits($whatsapp));
		}

		if ($config->get('config_footer_youtube')) {
			$socials[] = array('network' => 'youtube', 'url' => $config->get('config_footer_youtube'));
		}

		return array('config_footer_contacts' => $contacts, 'config_footer_links' => $links, 'config_footer_shops' => $shops, 'config_footer_socials' => $socials);
	}

	// Lists ready for the footer template: empty rows dropped, contact hrefs built, unsafe URLs dropped.
	public static function view($config) {
		$footer = self::get($config);
		$view = array('contacts' => array(), 'links' => array(), 'shops' => array(), 'socials' => array());

		foreach ($footer['config_footer_contacts'] as $row) {
			$value = isset($row['value']) ? trim($row['value']) : '';
			$type = isset($row['type']) && isset(self::CONTACT_TYPES[$row['type']]) ? $row['type'] : 'phone';

			if ($value === '') {
				continue;
			}

			if ($type == 'email') {
				$href = 'mailto:' . $value;
			} elseif ($type == 'whatsapp') {
				$href = 'https://wa.me/' . self::digits($value);
			} else {
				$digits = self::digits($value);
				$href = 'tel:+' . (strpos($digits, '0') === 0 ? '88' . $digits : $digits);
			}

			$label = isset($row['label']) && trim($row['label']) !== '' ? trim($row['label']) : $value;
			$view['contacts'][] = array('type' => $type, 'label' => $label, 'href' => $href);
		}

		foreach ($footer['config_footer_links'] as $row) {
			if (!empty($row['title']) && !empty($row['url']) && self::safeUrl($row['url'])) {
				$view['links'][] = array('title' => trim($row['title']), 'url' => trim($row['url']));
			}
		}

		foreach ($footer['config_footer_shops'] as $row) {
			if (!empty($row['name']) || !empty($row['address'])) {
				$view['shops'][] = array('name' => isset($row['name']) ? trim($row['name']) : '', 'address' => isset($row['address']) ? trim($row['address']) : '');
			}
		}

		foreach ($footer['config_footer_socials'] as $row) {
			if (!empty($row['url']) && isset($row['network']) && isset(self::NETWORKS[$row['network']]) && self::safeUrl($row['url'])) {
				$view['socials'][] = array('network' => $row['network'], 'name' => self::NETWORKS[$row['network']], 'url' => trim($row['url']));
			}
		}

		return $view;
	}

	private static function digits($value) {
		return preg_replace('/\D+/', '', $value);
	}

	// web or store-relative links only (no javascript: and the like)
	private static function safeUrl($url) {
		return !preg_match('/^\s*[a-z][a-z0-9+.-]*:/i', $url) || preg_match('/^\s*(https?|mailto|tel):/i', $url);
	}
}
