<?php
// robots.txt, served from Settings › SEO (.htaccess rewrites /robots.txt here)
class ControllerCommonRobots extends Controller {
	// keep in sync with the placeholder in admin/controller/setting/setting.php
	const DEFAULT_RULES = "User-agent: *\nDisallow: /admin/\nDisallow: /*route=checkout/\nDisallow: /*route=account/\nDisallow: /*?sort=\nDisallow: /*&sort=";

	public function index() {
		$rules = trim(str_replace("\r", '', (string)$this->config->get('config_robots_txt')));
		$output = ($rules !== '' ? $rules : self::DEFAULT_RULES) . "\n";

		if ($this->config->get('feed_google_sitemap_status') && stripos($output, 'sitemap:') === false) {
			$output .= "\nSitemap: " . HTTPS_SERVER . "sitemap.xml\n";
		}

		$this->response->addHeader('Content-Type: text/plain; charset=utf-8');
		$this->response->setOutput($output);
	}
}
