<?php
// manifest.json for "Install app", named from Settings › Store Name (.htaccess rewrites /manifest.json here)
class ControllerCommonManifest extends Controller {
	public function index() {
		$name = html_entity_decode((string)$this->config->get('config_name'), ENT_QUOTES, 'UTF-8');
		$description = html_entity_decode((string)$this->config->get('config_meta_description'), ENT_QUOTES, 'UTF-8');
		$short_name = strtok($name, ' ') ?: $name;

		$manifest = array(
			'name'             => $name,
			'short_name'       => $short_name,
			'description'      => $description !== '' ? $description : $name,
			'start_url'        => '/?source=pwa',
			'scope'            => '/',
			'display'          => 'standalone',
			'orientation'      => 'portrait',
			'background_color' => '#ffffff',
			'theme_color'      => '#38bdf8',
			// upload these three to image/catalog/LOGO/ on each store
			'icons'            => array(
				array('src' => '/image/catalog/LOGO/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'),
				array('src' => '/image/catalog/LOGO/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'),
				array('src' => '/image/catalog/LOGO/icon-512-maskable.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable')
			)
		);

		$this->response->addHeader('Content-Type: application/manifest+json; charset=utf-8');
		$this->response->setOutput(json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
	}
}
