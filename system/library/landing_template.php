<?php
// Turns an uploaded Elementor JSON into a landing page design (system/landing_templates/<code>.json), used by
// admin Design › Landing Pages › Import design. Understands:
//   - an Elementor template / page export: {"title": ..., "content": [elements], ...}
//   - a CartFlows flow export: [{"title": ..., "steps": [{"type": "checkout|landing|thankyou", "meta": {"_elementor_data": [...]}}]}]
//   - raw Elementor data: [elements]
// Pictures that point at the source site are dropped (the page shows the chosen product's pictures instead);
// the template's own checkout / cart blocks are replaced by the store's order form when the page is drawn.
// Texts are kept as they are: system/library/landing_render.php allow-lists HTML and CSS when it draws them.
class LandingTemplate {
	const MAX_ELEMENTS = 6000;
	const MAX_DEPTH = 40;

	// editor-only or remote settings the store page never uses (entrance / hover animations are kept: the page plays them)
	private static $noise = '/^(_?background_(video|slideshow|hover|overlay)|_?background_image|_mask|display_condition|__dynamic__|motion_fx|_element_id|hide_|sticky|_transform|shape_divider|_css_classes|_attributes|custom_css|image_overlay|vimeo_|dailymotion_|videopress_|hosted_url|_title$|wcf|premium_|eael_|ha_|_ob_)/';

	private $count = 0;

	// array('name' => ..., 'page' => tree, 'thankyou' => tree) or throws Exception with a message for the admin
	public function convert($json, $name = '') {
		$data = json_decode($json, true);

		// some exports wrap the JSON in a JSON string, sometimes twice
		for ($i = 0; $i < 3 && is_string($data); $i++) {
			$data = json_decode($data, true);
		}

		if (!is_array($data)) {
			throw new Exception('This file is not an Elementor template (it is not valid JSON).');
		}

		$page = null;
		$thankyou = array();
		$title = '';

		if (isset($data['content']) && is_array($data['content'])) {
			// Elementor template / page export
			$page = $data['content'];
			$title = isset($data['title']) ? (string)$data['title'] : '';
		} elseif (isset($data[0]['steps']) && is_array($data[0]['steps'])) {
			// CartFlows flow: sales page = checkout step (or landing step), plus its thank-you step
			$steps = array();

			foreach ($data[0]['steps'] as $step) {
				$tree = isset($step['meta']['_elementor_data'][0]) ? $step['meta']['_elementor_data'][0] : (isset($step['meta']['_elementor_data']) ? $step['meta']['_elementor_data'] : '[]');

				for ($i = 0; $i < 3 && is_string($tree); $i++) {
					$tree = json_decode($tree, true);
				}

				if (isset($step['type']) && is_array($tree) && !isset($steps[$step['type']])) {
					$steps[$step['type']] = $tree;
				}
			}

			$page = !empty($steps['checkout']) ? $steps['checkout'] : (!empty($steps['landing']) ? $steps['landing'] : null);
			$thankyou = !empty($steps['thankyou']) ? $steps['thankyou'] : array();
			$title = isset($data[0]['title']) ? (string)$data[0]['title'] : '';
		} elseif (isset($data[0]['elType'])) {
			// raw Elementor data
			$page = $data;
		}

		if (!$page) {
			throw new Exception('No Elementor page was found in this file. Export the page or template from Elementor (Templates › Saved Templates › Export) and upload that .json file.');
		}

		$out = array(
			'name'     => trim($name) !== '' ? trim($name) : (trim($title) !== '' ? trim($title) : 'Imported design'),
			'page'     => $this->trim($page, 0),
			'thankyou' => $this->trim($thankyou, 0)
		);

		if (!$out['page']) {
			throw new Exception('The page in this file is empty.');
		}

		return $out;
	}

	const MAX_BYTES = 10485760; // 10 MB, as for uploads

	// downloads an Elementor template .json from a link (Google Drive / Dropbox / GitHub share links are turned into their
	// download links). Public http(s) addresses only: no localhost or private network, every redirect re-checked,
	// size and time limits. A web page (HTML) is refused: only template files are imported, not live pages.
	// $html: when true a web page is returned too (its layout is read by system/library/landing_layout.php)
	public static function download($url, $html = false) {
		$url = self::directLink(trim($url));

		for ($hop = 0; $hop <= 5; $hop++) {
			$parts = parse_url($url);

			if (!$parts || !isset($parts['scheme'], $parts['host']) || !in_array(strtolower($parts['scheme']), array('http', 'https'))) {
				throw new Exception('Paste a full link starting with https://');
			}

			$host = strtolower(trim($parts['host'], '[]'));
			$port = isset($parts['port']) ? (int)$parts['port'] : (strtolower($parts['scheme']) == 'https' ? 443 : 80);
			$ip = self::publicIp($host);
			$body = '';
			$curl = curl_init($url);

			curl_setopt_array($curl, array(
				CURLOPT_RETURNTRANSFER => false,
				CURLOPT_FOLLOWLOCATION => false,
				CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
				CURLOPT_RESOLVE        => array($host . ':' . $port . ':' . (strpos($ip, ':') !== false ? '[' . $ip . ']' : $ip)), // connect to the address checked above
				CURLOPT_CONNECTTIMEOUT => 8,
				CURLOPT_TIMEOUT        => 30,
				CURLOPT_ENCODING       => '',
				CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; StoreTemplateImport/1.0)',
				CURLOPT_HTTPHEADER     => array('Accept: application/json, text/plain, */*'),
				CURLOPT_WRITEFUNCTION  => function ($ch, $chunk) use (&$body) {
					$body .= $chunk;

					return strlen($body) > LandingTemplate::MAX_BYTES ? 0 : strlen($chunk); // 0 stops the download
				}
			));

			$ok = curl_exec($curl);
			$status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
			$type = strtolower((string)curl_getinfo($curl, CURLINFO_CONTENT_TYPE));
			$location = (string)curl_getinfo($curl, CURLINFO_REDIRECT_URL);
			$error = curl_error($curl);

			curl_close($curl);

			if (strlen($body) > self::MAX_BYTES) {
				throw new Exception('That file is too big (10 MB at most).');
			}

			if ($ok === false) {
				throw new Exception('Could not download from that link (' . $error . ').');
			}

			if ($status >= 300 && $status < 400 && $location !== '') {
				$url = self::absolute($location, $url);

				continue;
			}

			if ($status != 200) {
				throw new Exception('That link answered with error ' . $status . '. Check that the file is shared publicly.');
			}

			if (!$html && self::isPage($body, $type)) {
				throw new Exception('That link opens a web page, not a template file. Paste a link to an Elementor template .json file (export it from Elementor › Templates › Saved Templates, then share the file). Live pages of other websites are not copied.');
			}

			return $body;
		}

		throw new Exception('That link redirects too many times.');
	}

	// a web page (HTML) rather than a template file
	public static function isPage($body, $type = '') {
		$start = ltrim(substr($body, 0, 300));

		return strpos(strtolower($type), 'html') !== false || stripos($start, '<!doctype') === 0 || stripos($start, '<html') === 0 || stripos($start, '<head') === 0 || (stripos($start, '<!--') === 0 && stripos($body, '<body') !== false);
	}

	// share links -> direct download links
	private static function directLink($url) {
		if (preg_match('#drive\.google\.com/(?:file/d/|open\?id=|uc\?(?:.*&)?id=)([A-Za-z0-9_-]{10,})#', $url, $m)) {
			return 'https://drive.google.com/uc?export=download&id=' . $m[1];
		}

		if (preg_match('#^https?://(www\.)?dropbox\.com/#i', $url)) {
			return preg_replace('/([?&])dl=0/', '$1dl=1', strpos($url, 'dl=') === false ? $url . (strpos($url, '?') === false ? '?' : '&') . 'dl=1' : $url);
		}

		if (preg_match('#^https?://github\.com/([^/]+)/([^/]+)/blob/(.+)$#i', $url, $m)) {
			return 'https://raw.githubusercontent.com/' . $m[1] . '/' . $m[2] . '/' . $m[3];
		}

		return $url;
	}

	// first address of $host if every address it has is public; throws otherwise
	private static function publicIp($host) {
		if (filter_var($host, FILTER_VALIDATE_IP)) {
			$ips = array($host);
		} else {
			$ips = array();

			foreach ((array)@dns_get_record($host, DNS_A | DNS_AAAA) as $record) {
				if (isset($record['ip'])) $ips[] = $record['ip'];
				if (isset($record['ipv6'])) $ips[] = $record['ipv6'];
			}

			if (!$ips) {
				$ips = (array)@gethostbynamel($host);
			}
		}

		$ips = array_values(array_filter($ips));

		if (!$ips) {
			throw new Exception('Could not find the website "' . $host . '".');
		}

		foreach ($ips as $ip) {
			if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
				throw new Exception('Only public links can be imported.');
			}
		}

		return $ips[0];
	}

	// redirect target made absolute against the link it came from
	private static function absolute($url, $base) {
		if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) {
			return $url;
		}

		$b = parse_url($base);
		$origin = $b['scheme'] . '://' . $b['host'] . (isset($b['port']) ? ':' . $b['port'] : '');

		if (substr($url, 0, 2) == '//') {
			return $b['scheme'] . ':' . $url;
		}

		if (isset($url[0]) && $url[0] == '/') {
			return $origin . $url;
		}

		return $origin . (isset($b['path']) ? preg_replace('#/[^/]*$#', '/', $b['path']) : '/') . $url;
	}

	// a file name for $name that is not taken in $dir
	public static function code($name, $dir) {
		$code = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
		$code = substr($code !== '' ? $code : 'design', 0, 48);
		$try = $code;

		for ($n = 2; is_file($dir . $try . '.json'); $n++) {
			$try = $code . '-' . $n;
		}

		return $try;
	}

	private function trim($elements, $depth) {
		if ($depth > self::MAX_DEPTH) {
			throw new Exception('This template is nested too deeply to import.');
		}

		$out = array();

		foreach ((array)$elements as $element) {
			if (!is_array($element) || empty($element['elType']) || !is_string($element['elType'])) {
				continue;
			}

			if (++$this->count > self::MAX_ELEMENTS) {
				throw new Exception('This template is too big to import (more than ' . self::MAX_ELEMENTS . ' blocks).');
			}

			$settings = array();

			foreach (isset($element['settings']) && is_array($element['settings']) ? $element['settings'] : array() as $key => $value) {
				if (!is_string($key) || preg_match(self::$noise, $key) || $value === '' || $value === array() || $value === null) {
					continue;
				}

				$settings[$key] = $this->value($value);
			}

			$item = array('id' => preg_replace('/[^a-z0-9]/i', '', isset($element['id']) ? (string)$element['id'] : '') ?: substr(md5(uniqid('', true)), 0, 7), 'el' => preg_replace('/[^a-z0-9_-]/i', '', $element['elType']));

			if (!empty($element['widgetType']) && is_string($element['widgetType'])) {
				$item['w'] = preg_replace('/[^a-z0-9_-]/i', '', $element['widgetType']);
			}

			if ($settings) {
				$item['s'] = $settings;
			}

			if (!empty($element['isInner'])) {
				$item['inner'] = 1;
			}

			if (!empty($element['elements'])) {
				$item['c'] = $this->trim($element['elements'], $depth + 1);
			}

			$out[] = $item;
		}

		return $out;
	}

	// pictures on the source site -> just their alt text; galleries -> how many pictures they had
	private function value($value) {
		if (!is_array($value)) {
			return $value;
		}

		if (isset($value['url']) && is_string($value['url']) && preg_match('#^(https?:)?//#i', $value['url']) && !preg_match('#(youtube\.com|youtu\.be)#i', $value['url'])) {
			$link = isset($value['is_external']) || isset($value['nofollow']) || isset($value['custom_attributes']);

			// a link (button / heading link) keeps its address; a picture loses it
			return $link ? $value : array('alt' => isset($value['alt']) ? (string)$value['alt'] : '');
		}

		if (isset($value[0]['url'], $value[0]['id']) && !isset($value[0]['text'])) {
			return count($value); // gallery / carousel pictures
		}

		foreach ($value as $key => $item) {
			$value[$key] = $this->value($item);
		}

		return $value;
	}
}
