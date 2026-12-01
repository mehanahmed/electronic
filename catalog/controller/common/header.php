<?php
class ControllerCommonHeader extends Controller {
	public function index() {
		// GTM, Clarity, Meta & TikTok pixels (admin: System › Tracking tags); re-checked here because they are printed into <script>
		$gtm   = (string)$this->config->get('bx_tracking_gtm_id');
		$pixel = (string)$this->config->get('bx_tracking_pixel_id');

		// a switch saved as '0' turns its tag off; missing (saved before the switches existed) means on
		$data['bx_gtm_id']   = $this->config->get('bx_tracking_gtm_status') !== '0' && preg_match('/^GTM-[A-Z0-9]{4,12}$/', $gtm) ? $gtm : '';
		$data['bx_pixel_id'] = $this->config->get('bx_tracking_pixel_status') !== '0' && preg_match('/^[0-9]{10,20}$/', $pixel) ? $pixel : '';
		$clarity = (string)$this->config->get('bx_tracking_clarity_id');
		$data['bx_clarity_id'] = $this->config->get('bx_tracking_clarity_status') !== '0' && preg_match('/^[a-z0-9]{6,20}$/', $clarity) ? $clarity : '';
		$tiktok = (string)$this->config->get('bx_tracking_tiktok_id');
		$data['bx_tiktok_id'] = $this->config->get('bx_tracking_tiktok_status') !== '0' && preg_match('/^[A-Z0-9]{15,25}$/', $tiktok) ? $tiktok : '';

		// search engine ownership codes (Settings › SEO), printed into a <meta> attribute
		foreach (array('google', 'bing') as $engine) {
			$code = trim((string)$this->config->get('config_' . $engine . '_verification'));
			$data[$engine . '_verification'] = preg_match('/^[A-Za-z0-9_-]{8,100}$/', $code) ? $code : '';
		}

		// Analytics
		$this->load->model('setting/extension');

		$data['analytics'] = array();

		$analytics = $this->model_setting_extension->getExtensions('analytics');

		foreach ($analytics as $analytic) {
			if ($this->config->get('analytics_' . $analytic['code'] . '_status')) {
				$data['analytics'][] = $this->load->controller('extension/analytics/' . $analytic['code'], $this->config->get('analytics_' . $analytic['code'] . '_status'));
			}
		}

		if ($this->request->server['HTTPS']) {
			$server = $this->config->get('config_ssl');
		} else {
			$server = $this->config->get('config_url');
		}

		if (is_file(DIR_IMAGE . $this->config->get('config_icon'))) {
			$this->document->addLink($server . 'image/' . $this->config->get('config_icon'), 'icon');
		}

		$data['title'] = $this->document->getTitle();

		$data['base'] = $server;
		$data['description'] = $this->document->getDescription();
		$data['keywords'] = $this->document->getKeywords();
		$data['links'] = $this->document->getLinks();
		$data['styles'] = $this->document->getStyles();
		$data['scripts'] = $this->document->getScripts('header');
		$data['lang'] = $this->language->get('code');
		$data['direction'] = $this->language->get('direction');

		$data['name'] = $this->config->get('config_name');

		if (is_file(DIR_IMAGE . $this->config->get('config_logo'))) {
			$data['logo'] = $server . 'image/' . $this->config->get('config_logo');
			$data['logo_size'] = getimagesize(DIR_IMAGE . $this->config->get('config_logo')) ?: array();
		} else {
			$data['logo'] = '';
			$data['logo_size'] = array();
		}

		$this->load->language('common/header');

		// Wishlist
		if ($this->customer->isLogged()) {
			$this->load->model('account/wishlist');

			$data['text_wishlist'] = sprintf($this->language->get('text_wishlist'), $this->model_account_wishlist->getTotalWishlist());
		} else {
			$data['text_wishlist'] = sprintf($this->language->get('text_wishlist'), (isset($this->session->data['wishlist']) ? count($this->session->data['wishlist']) : 0));
		}

		$data['text_logged'] = sprintf($this->language->get('text_logged'), $this->url->link('account/account', '', true), $this->customer->getFirstName(), $this->url->link('account/logout', '', true));
		
		$data['home'] = $this->url->link('common/home');
		$data['wishlist'] = $this->url->link('account/wishlist', '', true);
		$data['logged'] = $this->customer->isLogged();
		$data['account'] = $this->url->link('account/account', '', true);
		$data['register'] = $this->url->link('account/register', '', true);
		$data['login'] = $this->url->link('account/login', '', true);
		$data['order'] = $this->url->link('account/order', '', true);
		$data['transaction'] = $this->url->link('account/transaction', '', true);
		$data['download'] = $this->url->link('account/download', '', true);
		$data['logout'] = $this->url->link('account/logout', '', true);
		$data['shopping_cart'] = $this->url->link('checkout/cart');
		$data['checkout'] = $this->url->link('checkout/checkout', '', true);
		$data['contact'] = $this->url->link('information/contact');
		$data['telephone'] = $this->config->get('config_telephone');
		
		$data['language'] = $this->load->controller('common/language');
		$data['currency'] = $this->load->controller('common/currency');
		$data['search'] = $this->load->controller('common/search');
		$data['cart'] = $this->load->controller('common/cart');
		$data['menu'] = $this->load->controller('common/menu');

		// home promo row (journal2/headers/brothers.twig): edited in admin under Design › Banners › "Home Promo"
		$promos = array();

		$promo_banner = $this->db->query("SELECT banner_id FROM `" . DB_PREFIX . "banner` WHERE name = 'Home Promo' AND status = '1' LIMIT 1");

		if ($promo_banner->num_rows) {
			$this->load->model('design/banner');

			foreach ($this->model_design_banner->getBanner($promo_banner->row['banner_id']) as $promo) {
				if (is_file(DIR_IMAGE . $promo['image'])) {
					$promos[] = array(
						'href' => html_entity_decode($promo['link'], ENT_QUOTES, 'UTF-8'),
						'src'  => 'image/' . $promo['image'],
						'alt'  => html_entity_decode($promo['title'], ENT_QUOTES, 'UTF-8')
					);
				}
			}
		}

		$data['bx_promos'] = json_encode($promos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

		// offer popup (journal2/headers/brothers.twig): set in admin under Marketing › Offer Popup (marketing/coupon/offerPopup)
		$offer = null;
		$route = isset($this->request->get['route']) ? $this->request->get['route'] : 'common/home';
		$image = (string)$this->config->get('offer_popup_image');

		if ($this->config->get('offer_popup_status') && $image !== '' && is_file(DIR_IMAGE . $image) && ($this->config->get('offer_popup_pages') == 'all' || $route == 'common/home')) {
			$offer = array(
				'src'       => 'image/' . str_replace('%2F', '/', rawurlencode($image)),
				'link'      => (string)$this->config->get('offer_popup_link'),
				'alt'       => (string)$this->config->get('offer_popup_alt'),
				'frequency' => (string)$this->config->get('offer_popup_frequency'),
				'delay'     => (int)$this->config->get('offer_popup_delay'),
				'version'   => (string)$this->config->get('offer_popup_version')
			);
		}

		$data['bx_offer_popup'] = json_encode($offer, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

		return $this->load->view('common/header', $data);
	}
}
