<?php
class ControllerCommonColumnLeft extends Controller {
	public function index() {
		if (isset($this->request->get['user_token']) && isset($this->session->data['user_token']) && ($this->request->get['user_token'] == $this->session->data['user_token'])) {
			$this->load->language('common/column_left');

			// Create a 3 level menu array
			// Level 2 can not have children
			
			// Menu
			$data['menus'][] = array(
				'id'       => 'menu-dashboard',
				'icon'	   => 'fa-dashboard',
				'name'	   => $this->language->get('text_dashboard'),
				'href'     => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true),
				'children' => array()
			);
			
			// Orders right after Dashboard
			if ($this->user->hasPermission('access', 'sale/order')) {
				$data['menus'][] = array(
					'id'       => 'menu-order',
					'icon'     => 'fa-shopping-cart',
					'name'     => $this->language->get('text_order'),
					'href'     => $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'], true),
					'children' => array()
				);
			}
			// Courier integration (Steadfast, Pathao, RedX) right after Orders
			if ($this->user->hasPermission('access', 'sale/courier')) {
				$data['menus'][] = array(
					'id'       => 'menu-courier',
					'icon'     => 'fa-truck',
					'name'     => 'Courier',
					'href'     => $this->url->link('sale/courier', 'user_token=' . $this->session->data['user_token'], true),
					'children' => array()
				);
			}

			// Catalog pages as top-level links (Catalog group removed)
			$catalog_links = array(
				array('catalog/category',     'menu-category',     'fa-sitemap',      'text_category'),
				array('catalog/product',      'menu-product',      'fa-cube',         'text_product'),
				array('catalog/attribute',    'menu-attribute',    'fa-list-ul',      'text_attribute'),
				array('catalog/option',       'menu-option',       'fa-sliders',      'text_option'),
				array('catalog/manufacturer', 'menu-manufacturer', 'fa-building',     'text_manufacturer'),
				array('catalog/review',       'menu-review',       'fa-star-o',       'text_review'),
				array('catalog/information',  'menu-information',  'fa-info-circle',  'text_information')
			);

			foreach ($catalog_links as $link) {
				if ($this->user->hasPermission('access', $link[0])) {
					$data['menus'][] = array(
						'id'       => $link[1],
						'icon'     => $link[2],
						'name'     => $this->language->get($link[3]),
						'href'     => $this->url->link($link[0], 'user_token=' . $this->session->data['user_token'], true),
						'children' => array()
					);
				}
			}

			// Extension menu removed (pages still reachable by URL)

			// Banners and SEO URL as top-level links (Design group removed)
			if ($this->user->hasPermission('access', 'design/banner')) {
				$data['menus'][] = array(
					'id'       => 'menu-banner',
					'icon'     => 'fa-picture-o',
					'name'     => $this->language->get('text_banner'),
					'href'     => $this->url->link('design/banner', 'user_token=' . $this->session->data['user_token'], true),
					'children' => array()
				);
			}

			if ($this->user->hasPermission('access', 'design/seo_url')) {
				$data['menus'][] = array(
					'id'       => 'menu-seo-url',
					'icon'     => 'fa-link',
					'name'     => 'SEO URL',
					'href'     => $this->url->link('design/seo_url', 'user_token=' . $this->session->data['user_token'], true),
					'children' => array()
				);
			}

			// Landing Pages (Design › Landing Pages): given to a role in Users › Roles & Permissions
			if ($this->user->hasPermission('access', 'design/landing_page')) {
				$data['menus'][] = array(
					'id'       => 'menu-landing-page',
					'icon'     => 'fa-rocket',
					'name'     => 'Landing Pages',
					'href'     => $this->url->link('design/landing_page', 'user_token=' . $this->session->data['user_token'], true),
					'children' => array()
				);
			}

			// Customer as a top-level link (Groups, Approvals, Custom Fields dropped from menu; pages still reachable by URL)
			if ($this->user->hasPermission('access', 'customer/customer')) {
				$data['menus'][] = array(
					'id'       => 'menu-customer',
					'icon'     => 'fa-user',
					'name'     => $this->language->get('text_customer'),
					'href'     => $this->url->link('customer/customer', 'user_token=' . $this->session->data['user_token'], true),
					'children' => array()
				);
			}

			// Coupons as a top-level link (Marketing tracking and Mail dropped from menu; pages still reachable by URL)
			if ($this->user->hasPermission('access', 'marketing/coupon')) {
				$data['menus'][] = array(
					'id'       => 'menu-coupon',
					'icon'     => 'fa-ticket',
					'name'     => $this->language->get('text_coupon'),
					'href'     => $this->url->link('marketing/coupon', 'user_token=' . $this->session->data['user_token'], true),
					'children' => array()
				);

				// promo picture the store shows in a popup (same permission as coupons)
				$data['menus'][] = array(
					'id'       => 'menu-offer-popup',
					'icon'     => 'fa-bullhorn',
					'name'     => 'Offer Popup',
					'href'     => $this->url->link('marketing/coupon/offerPopup', 'user_token=' . $this->session->data['user_token'], true),
					'children' => array()
				);
			}

			// System: trimmed to a few flat links (other System pages still reachable by URL)
			$system = array();

			$links = array(
				array('setting/setting',          'setting/store',            'text_setting'),
				array('setting/setting',          'setting/setting/tracking', 'text_gtm_pixel'),
				array('user/user',                'user/user',                'text_users'),
				array('user/user_permission',     'user/user_permission',     'text_roles'),
				array('localisation/geo_zone',    'localisation/geo_zone',    'text_geo_zone'),
				array('localisation/order_status', 'localisation/order_status', 'text_order_status')
			);

			foreach ($links as $link) {
				if ($this->user->hasPermission('access', $link[0])) {
					$system[] = array(
						'name'     => $this->language->get($link[2]),
						'href'     => $this->url->link($link[1], 'user_token=' . $this->session->data['user_token'], true),
						'children' => array()
					);
				}
			}

			if ($system) {
				$data['menus'][] = array(
					'id'       => 'menu-system',
					'icon'     => 'fa-cog',
					'name'     => $this->language->get('text_system'),
					'href'     => '',
					'children' => $system
				);
			}

			
			// signed-in user for the account block at the bottom of the sidebar
			$this->load->model('user/user');
			$this->load->model('tool/image');

			$user_info = $this->model_user_user->getUser($this->user->getId());

			$data['user_name'] = $user_info ? trim($user_info['firstname'] . ' ' . $user_info['lastname']) : $this->user->getUserName();
			$data['user_image'] = ($user_info && $user_info['image'] && is_file(DIR_IMAGE . $user_info['image'])) ? $this->model_tool_image->resize($user_info['image'], 64, 64) : ''; // no photo: the template shows an initial
			$data['logout'] = $this->url->link('common/logout', 'user_token=' . $this->session->data['user_token'], true);

			return $this->load->view('common/column_left', $data);
		}
	}
}