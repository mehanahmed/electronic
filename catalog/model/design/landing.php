<?php
// Landing pages (admin Design › Landing Pages): page rows, templates, prices, delivery options and the on-page order.
// The order is built for this one product only, the same way api/order builds one, so the customer's cart is never touched.
class ModelDesignLanding extends Model {
	// templates ship with the code (system/landing_templates), not in storage: live storage sits outside the site folder
	const TEMPLATES = 'landing_templates/';

	public function getPage($landing_page_id) {
		$table = $this->db->query("SHOW TABLES LIKE '" . $this->db->escape(DB_PREFIX . 'landing_page') . "'");

		if (!$table->num_rows) {
			return array();
		}

		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "landing_page` WHERE landing_page_id = '" . (int)$landing_page_id . "' AND status = '1'");

		if ($query->row) {
			$content = json_decode($query->row['content'], true);
			$query->row['content'] = is_array($content) ? $content : array();
		}

		return $query->row;
	}

	// template file by its name (letters, numbers, dashes only)
	public function getTemplate($code) {
		$file = DIR_SYSTEM . self::TEMPLATES . preg_replace('/[^a-z0-9-]/', '', (string)$code) . '.json';

		if (!is_file($file)) {
			return array();
		}

		$template = json_decode(file_get_contents($file), true);

		return is_array($template) ? $template : array();
	}

	// the product's options the on-page form can offer (select / radio); 'unsupported' lists required ones it cannot
	public function getFormOptions($product_id) {
		$this->load->model('catalog/product');

		$options = array();
		$unsupported = array();

		foreach ($this->model_catalog_product->getProductOptions($product_id) as $option) {
			if (in_array($option['type'], array('select', 'radio', 'image')) && $option['product_option_value']) {
				$options[] = $option;
			} elseif ($option['required']) {
				$unsupported[] = $option['name'];
			}
		}

		return array('options' => $options, 'unsupported' => $unsupported);
	}

	// the page's own price for its product (admin: Landing page price), null when the page uses the product's price
	public function getPagePrice($page) {
		$price = isset($page['content']['price']) ? $page['content']['price'] : '';

		return is_numeric($price) && $price > 0 ? (float)$price : null;
	}

	// unit price before tax for $quantity with the chosen option values, as the cart works it out:
	// the page's own price, else special beats quantity discount beats the normal price; then option prices are added
	public function getUnitPrice($product, $quantity, $chosen = array(), $page_price = null) {
		$this->load->model('catalog/product');

		$price = (float)$product['price'];

		foreach ($this->model_catalog_product->getProductDiscounts($product['product_id']) as $discount) {
			if ($quantity >= (int)$discount['quantity']) {
				$price = (float)$discount['price'];
			}
		}

		if ((float)$product['special']) {
			$price = (float)$product['special'];
		}

		if ($page_price !== null) {
			$price = $page_price;
		}

		foreach ($chosen as $value) {
			$price += ($value['price_prefix'] == '-' ? -1 : 1) * (float)$value['price'];
		}

		return max(0, $price);
	}

	// delivery choices for Bangladesh from the enabled shipping extensions (Inside / Outside Dhaka on this store)
	// shortcut: extensions that price by cart contents see the visitor's cart, not this order; fine for the flat area fees used here
	// shortcut: cached for the cache lifetime (1 hour) for all visitors, so a fee changed in admin shows within the hour
	// (or at once after clearing system/storage/cache); move off the cache if fees ever depend on the order
	public function getShippingQuotes() {
		$cached = $this->cache->get('landing.shipping_quotes');

		if (is_array($cached)) {
			return $cached;
		}

		$this->load->model('setting/extension');

		$country_id = (int)$this->config->get('config_country_id');
		$quotes = array();

		// the form does not ask for a region, so ask once per region the delivery areas cover (e.g. Inside Dhaka = Dhaka
		// region only, Outside Dhaka = everywhere) and offer every area that answers; the customer picks one
		$zones = array(0);

		foreach ($this->db->query("SELECT DISTINCT zone_id FROM `" . DB_PREFIX . "zone_to_geo_zone` WHERE country_id = '" . $country_id . "'")->rows as $row) {
			$zones[] = (int)$row['zone_id'];
		}

		foreach ($this->model_setting_extension->getExtensions('shipping') as $extension) {
			if (!$this->config->get('shipping_' . $extension['code'] . '_status')) {
				continue;
			}

			$this->load->model('extension/shipping/' . $extension['code']);

			foreach (array_unique($zones) as $zone_id) {
				$quote = $this->{'model_extension_shipping_' . $extension['code']}->getQuote(array('country_id' => $country_id, 'zone_id' => $zone_id, 'postcode' => '', 'city' => '', 'iso_code_2' => 'BD'));

				if ($quote && empty($quote['error'])) {
					foreach ($quote['quote'] as $item) {
						$quotes[$item['code']] = array('code' => $item['code'], 'title' => $item['title'], 'cost' => (float)$item['cost'], 'tax_class_id' => (int)$item['tax_class_id']);
					}
				}
			}
		}

		// cheapest first (Inside Dhaka before Outside Dhaka)
		uasort($quotes, function ($a, $b) { return $a['cost'] == $b['cost'] ? 0 : ($a['cost'] < $b['cost'] ? -1 : 1); });

		if ($quotes) { // never remember "no delivery": shipping briefly switched off would block landing orders for an hour
			$this->cache->set('landing.shipping_quotes', $quotes);
		}

		return $quotes;
	}

	// a store coupon (Marketing › Coupons) for this one product: same rules as the checkout's coupon total
	// (active, dates, minimum total, total uses, uses per customer / per phone for guests, products & categories).
	// Returns array('coupon' => row) or array('error' => message for the customer).
	public function getCoupon($code, $product_id, $sub_total, $telephone = '') {
		$this->load->model('extension/total/coupon');

		$coupon = $this->db->query("SELECT * FROM `" . DB_PREFIX . "coupon` WHERE code = '" . $this->db->escape($code) . "' AND ((date_start = '0000-00-00' OR date_start < NOW()) AND (date_end = '0000-00-00' OR date_end > NOW())) AND status = '1'")->row;

		if (!$coupon) {
			return array('error' => 'এই কুপন কোডটি সঠিক নয় বা মেয়াদ শেষ।');
		}

		if ((float)$coupon['total'] > $sub_total) {
			return array('error' => 'এই কুপনের জন্য অর্ডার আরও বেশি হতে হবে।', 'coupon' => $coupon);
		}

		if ($coupon['uses_total'] > 0 && $this->model_extension_total_coupon->getTotalCouponHistoriesByCoupon($coupon['code']) >= $coupon['uses_total']) {
			return array('error' => 'এই কুপনটি আর ব্যবহার করা যাবে না।');
		}

		if ($coupon['logged'] && !$this->customer->getId()) {
			return array('error' => 'এই কুপনটি শুধু লগইন করা কাস্টমারদের জন্য।');
		}

		if ($coupon['uses_customer'] > 0) {
			$used = $this->customer->getId() ? $this->model_extension_total_coupon->getTotalCouponHistoriesByCustomerId($coupon['code'], $this->customer->getId()) : ($telephone !== '' ? $this->model_extension_total_coupon->getTotalCouponHistoriesByTelephone($coupon['code'], $telephone) : 0);

			if ($used >= $coupon['uses_customer']) {
				return array('error' => 'আপনি এই কুপনটি আগেই ব্যবহার করেছেন।');
			}
		}

		// limited to some products / categories: this page's product must be one of them
		$products = $this->db->query("SELECT product_id FROM `" . DB_PREFIX . "coupon_product` WHERE coupon_id = '" . (int)$coupon['coupon_id'] . "'")->rows;
		$categories = $this->db->query("SELECT cp.category_id FROM `" . DB_PREFIX . "coupon_category` cc LEFT JOIN `" . DB_PREFIX . "category_path` cp ON (cc.category_id = cp.path_id) WHERE cc.coupon_id = '" . (int)$coupon['coupon_id'] . "'")->rows;

		if ($products || $categories) {
			$ok = in_array((int)$product_id, array_map('intval', array_column($products, 'product_id')));

			if (!$ok && $categories) {
				$ok = (bool)$this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "product_to_category` WHERE product_id = '" . (int)$product_id . "' AND category_id IN (" . implode(',', array_map('intval', array_column($categories, 'category_id'))) . ")")->row['total'];
			}

			if (!$ok) {
				return array('error' => 'এই কুপনটি এই পণ্যে প্রযোজ্য নয়।');
			}
		}

		return array('coupon' => $coupon);
	}

	// coupon discount on $sub_total (before tax) plus delivery when the coupon gives free delivery
	public function getCouponDiscount($coupon, $sub_total, $shipping_cost) {
		$discount = $coupon['type'] == 'P' ? $sub_total / 100 * (float)$coupon['discount'] : min((float)$coupon['discount'], $sub_total);

		if ($coupon['shipping']) {
			$discount += $shipping_cost;
		}

		return max(0, $discount);
	}

	// $form: name, telephone (01XXXXXXXXX), address, quantity, shipping (code), chosen (option rows), comment, coupon (row or null)
	public function addOrder($page, $product, $form) {
		$this->load->model('checkout/order');
		$this->load->model('localisation/country');

		$quantity = (int)$form['quantity'];
		$unit = $this->getUnitPrice($product, $quantity, $form['chosen'], $this->getPagePrice($page));
		$shipping = $form['shipping'];

		$option_data = array();

		foreach ($form['chosen'] as $value) {
			$option_data[] = array(
				'product_option_id'       => $value['product_option_id'],
				'product_option_value_id' => $value['product_option_value_id'],
				'option_id'               => $value['option_id'],
				'option_value_id'         => $value['option_value_id'],
				'name'                    => $value['option_name'],
				'value'                   => $value['name'],
				'type'                    => $value['type']
			);
		}

		// totals: sub-total, delivery, taxes, total (same codes and sort order as the store's checkout)
		$totals = array();
		$sub_total = $unit * $quantity;
		$taxes = array();

		foreach ($this->tax->getRates($unit, $product['tax_class_id']) as $rate) {
			$taxes[$rate['tax_rate_id']] = array('name' => $rate['name'], 'amount' => (isset($taxes[$rate['tax_rate_id']]) ? $taxes[$rate['tax_rate_id']]['amount'] : 0) + $rate['amount'] * $quantity);
		}

		foreach ($this->tax->getRates($shipping['cost'], $shipping['tax_class_id']) as $rate) {
			$taxes[$rate['tax_rate_id']] = array('name' => $rate['name'], 'amount' => (isset($taxes[$rate['tax_rate_id']]) ? $taxes[$rate['tax_rate_id']]['amount'] : 0) + $rate['amount']);
		}

		$this->load->language('extension/total/sub_total');
		$totals[] = array('code' => 'sub_total', 'title' => $this->language->get('text_sub_total'), 'value' => $sub_total, 'sort_order' => (int)$this->config->get('total_sub_total_sort_order'));
		$totals[] = array('code' => 'shipping', 'title' => $shipping['title'], 'value' => $shipping['cost'], 'sort_order' => (int)$this->config->get('total_shipping_sort_order'));

		$total = $sub_total + $shipping['cost'];

		foreach ($taxes as $tax) {
			if ($tax['amount'] > 0) {
				$totals[] = array('code' => 'tax', 'title' => $tax['name'], 'value' => $tax['amount'], 'sort_order' => (int)$this->config->get('total_tax_sort_order'));
				$total += $tax['amount'];
			}
		}

		// coupon: titled "Coupon (CODE)" like the checkout, so the coupon total's confirm() records its use when the order is placed
		// shortcut: the discount does not reduce the tax lines; fine while products carry no tax, as on this store
		if (!empty($form['coupon'])) {
			$discount = min($total, $this->getCouponDiscount($form['coupon'], $sub_total, $shipping['cost']));

			if ($discount > 0) {
				$this->load->language('extension/total/coupon');
				$totals[] = array('code' => 'coupon', 'title' => sprintf($this->language->get('text_coupon'), $form['coupon']['code']), 'value' => -$discount, 'sort_order' => (int)$this->config->get('total_coupon_sort_order'));
				$total -= $discount;
			}
		}

		$this->load->language('extension/total/total');
		$totals[] = array('code' => 'total', 'title' => $this->language->get('text_total'), 'value' => max(0, $total), 'sort_order' => (int)$this->config->get('total_total_sort_order'));

		usort($totals, function ($a, $b) { return $a['sort_order'] - $b['sort_order']; });

		$country = $this->model_localisation_country->getCountry($this->config->get('config_country_id'));
		$this->load->language('extension/payment/cod');

		$address = array(
			'firstname'      => $form['name'],
			'lastname'       => '',
			'company'        => '',
			'address_1'      => $form['address'],
			'address_2'      => '',
			'city'           => '',
			'postcode'       => '',
			'zone'           => '',
			'zone_id'        => 0,
			'country'        => $country ? $country['name'] : '',
			'country_id'     => (int)$this->config->get('config_country_id'),
			'address_format' => $country ? $country['address_format'] : '',
			'custom_field'   => array()
		);

		$order_data = array(
			'invoice_prefix'     => $this->config->get('config_invoice_prefix'),
			'store_id'           => $this->config->get('config_store_id'),
			'store_name'         => $this->config->get('config_name'),
			'store_url'          => $this->config->get('config_store_id') ? $this->config->get('config_url') : ($this->request->server['HTTPS'] ? HTTPS_SERVER : HTTP_SERVER),
			'customer_id'        => $this->customer->isLogged() ? $this->customer->getId() : 0,
			'customer_group_id'  => $this->customer->isLogged() ? $this->customer->getGroupId() : $this->config->get('config_customer_group_id'),
			'firstname'          => $form['name'],
			'lastname'           => '',
			'email'              => $this->customer->isLogged() ? $this->customer->getEmail() : '',
			'telephone'          => $form['telephone'],
			'custom_field'       => array(),
			'payment_method'     => $this->language->get('text_title'),
			'payment_code'       => 'cod',
			'shipping_method'    => $shipping['title'],
			'shipping_code'      => $shipping['code'],
			'products'           => array(array(
				'product_id' => $product['product_id'],
				'name'       => $product['name'],
				'model'      => $product['model'],
				'option'     => $option_data,
				'download'   => array(),
				'quantity'   => $quantity,
				'subtract'   => $product['subtract'],
				'price'      => $unit,
				'total'      => $unit * $quantity,
				'tax'        => $this->tax->getTax($unit, $product['tax_class_id']),
				'reward'     => 0
			)),
			'vouchers'           => array(),
			'comment'            => $form['comment'],
			'totals'             => $totals,
			'total'              => max(0, $total),
			'affiliate_id'       => 0,
			'commission'         => 0,
			'marketing_id'       => 0,
			'tracking'           => '',
			'language_id'        => $this->config->get('config_language_id'),
			'currency_id'        => $this->currency->getId($this->session->data['currency']),
			'currency_code'      => $this->session->data['currency'],
			'currency_value'     => $this->currency->getValue($this->session->data['currency']),
			'ip'                 => $this->request->server['REMOTE_ADDR'],
			'forwarded_ip'       => !empty($this->request->server['HTTP_X_FORWARDED_FOR']) ? $this->request->server['HTTP_X_FORWARDED_FOR'] : '',
			'user_agent'         => isset($this->request->server['HTTP_USER_AGENT']) ? $this->request->server['HTTP_USER_AGENT'] : '',
			'accept_language'    => isset($this->request->server['HTTP_ACCEPT_LANGUAGE']) ? $this->request->server['HTTP_ACCEPT_LANGUAGE'] : ''
		);

		foreach ($address as $key => $value) {
			$order_data['payment_' . $key] = $value;
			$order_data['shipping_' . $key] = $value;
		}

		$order_id = $this->model_checkout_order->addOrder($order_data);

		$status_id = (int)$this->config->get('payment_cod_order_status_id') ?: (int)$this->config->get('config_order_status_id');

		$this->model_checkout_order->addOrderHistory($order_id, $status_id, 'Order from landing page: ' . $page['name']);

		$this->db->query("UPDATE `" . DB_PREFIX . "landing_page` SET orders = orders + 1 WHERE landing_page_id = '" . (int)$page['landing_page_id'] . "'");

		return $order_id;
	}
}
