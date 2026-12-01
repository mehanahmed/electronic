<?php
// Landing page made in admin Design › Landing Pages from one of the templates in system/landing_templates.
// index:   the page at its SEO keyword (startup/seo_url) or ?route=information/landing&landing_page_id=N
// preview: &template=CODE&product_id=N, what the admin's Preview button opens (not indexed, ordering switched off)
// order:   the on-page order form posts here; creates a Cash on Delivery order for this product only
//          then the store's own success page (checkout/success) shows the order
class ControllerInformationLanding extends Controller {
	public function index() {
		$this->load->model('design/landing');

		$page = $this->model_design_landing->getPage(isset($this->request->get['landing_page_id']) ? $this->request->get['landing_page_id'] : 0);

		if (!$page) {
			return $this->load->controller('error/not_found');
		}

		$this->show($page, false);
	}

	public function preview() {
		$this->load->model('design/landing');

		$page = array(
			'landing_page_id'  => 0,
			'name'             => 'Preview',
			'template'         => isset($this->request->get['template']) ? (string)$this->request->get['template'] : '',
			'product_id'       => isset($this->request->get['product_id']) ? (int)$this->request->get['product_id'] : 0,
			'content'          => array(),
			'meta_title'       => '',
			'meta_description' => ''
		);

		// &landing_page_id=N previews that saved page (enabled ones only, as the live page) without tracking
		$saved = isset($this->request->get['landing_page_id']) ? $this->model_design_landing->getPage($this->request->get['landing_page_id']) : array();

		if ($saved) {
			$page = $saved;
		}

		if (!$this->model_design_landing->getTemplate($page['template'])) {
			return $this->load->controller('error/not_found');
		}

		$this->show($page, true);
	}

	public function order() {
		$this->load->model('design/landing');
		$this->load->model('catalog/product');

		$json = array();
		$post = $this->request->post;
		$page = $this->model_design_landing->getPage(isset($post['landing_page_id']) ? $post['landing_page_id'] : 0);
		$product = $page ? $this->model_catalog_product->getProduct($page['product_id']) : array();

		if ($this->request->server['REQUEST_METHOD'] != 'POST' || !$page || !$product) {
			$json['error']['form'] = 'এই পণ্যটি এখন অর্ডার করা যাচ্ছে না।';
		} elseif (!empty($post['website'])) {
			$json['error']['form'] = 'অর্ডার নেওয়া যায়নি।'; // hidden field only bots fill in
		} else {
			$name = trim(html_entity_decode(isset($post['name']) ? $post['name'] : '', ENT_QUOTES, 'UTF-8'));
			$address = trim(html_entity_decode(isset($post['address']) ? $post['address'] : '', ENT_QUOTES, 'UTF-8'));
			$telephone = $this->phone(isset($post['telephone']) ? $post['telephone'] : '');
			$quantity = isset($post['quantity']) ? (int)$post['quantity'] : 1;
			$quotes = $this->shippingQuotes();
			$code = isset($post['shipping']) ? (string)$post['shipping'] : '';

			if (utf8_strlen($name) < 2 || utf8_strlen($name) > 64) {
				$json['error']['name'] = 'আপনার নাম লিখুন।';
			}

			if (!$telephone) {
				$json['error']['telephone'] = '১১ সংখ্যার মোবাইল নাম্বার লিখুন (01XXXXXXXXX)।';
			}

			if (utf8_strlen($address) < 5 || utf8_strlen($address) > 255) {
				$json['error']['address'] = 'আপনার সম্পূর্ণ ঠিকানা লিখুন।';
			}

			if (!isset($quotes[$code])) {
				$json['error']['shipping'] = 'ডেলিভারি এলাকা বেছে নিন।';
			}

			if ($quantity < max(1, (int)$product['minimum']) || $quantity > 50) {
				$json['error']['quantity'] = 'পরিমাণ ঠিক করুন।';
			}

			$errors = array();
			$chosen = $this->chosen($product, isset($post['option']) ? (array)$post['option'] : array(), $quantity, $errors);

			if ($errors) {
				$json['error'] = array_merge(isset($json['error']) ? $json['error'] : array(), $errors);
			}

			if (!$this->config->get('config_stock_checkout') && $product['quantity'] < $quantity) {
				$json['error']['quantity'] = 'স্টকে এত পরিমাণ নেই।';
			}

			// coupon (only where the admin turned the coupon box on), checked again against this exact order
			$coupon = null;
			$coupon_code = isset($post['coupon']) ? trim(html_entity_decode($post['coupon'], ENT_QUOTES, 'UTF-8')) : '';

			// A retry after a lost response (slow mobile data) gets the order it already made instead of a second one.
			// Only the same visitor (session) sending the very same form counts: never another visitor's order, and a
			// changed colour, address or quantity is a new order.
			$fingerprint = md5(json_encode(array($page['landing_page_id'], $name, $telephone, $address, $quantity, $chosen, $code, $coupon_code, isset($post['comment']) ? $post['comment'] : '')));
			$last = isset($this->session->data['bx_landing_last']) ? $this->session->data['bx_landing_last'] : array();
			$order_id = !$json && isset($last['fingerprint'], $last['order_id'], $last['time']) && $last['fingerprint'] === $fingerprint && $last['time'] > time() - 300 ? (int)$last['order_id'] : 0;

			// the order form answers "valid / invalid" for a code too, so its checks count against the same limit
			if ($coupon_code !== '' && !empty($page['content']['coupon']) && !$json && !$order_id && $this->couponTries() > 20) {
				$json['error']['coupon'] = 'অনেকবার চেষ্টা করা হয়েছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।';
			}

			if ($coupon_code !== '' && !empty($page['content']['coupon']) && !$json && !$order_id) {
				$sub_total = $this->model_design_landing->getUnitPrice($product, $quantity, $chosen, $this->model_design_landing->getPagePrice($page)) * $quantity;
				$check = $this->model_design_landing->getCoupon(utf8_substr($coupon_code, 0, 20), $product['product_id'], $sub_total, $telephone);

				if (isset($check['error']) && isset($check['coupon'])) {
					// minimum order not reached: "Apply" showed no discount for it, so the order goes through without it
				} elseif (isset($check['error'])) {
					$json['error']['coupon'] = $check['error'];
				} else {
					$coupon = $check['coupon'];
				}
			}

			if (!$json && !$order_id && $this->tooManyOrders($telephone)) {
				$json['error']['form'] = 'অনেকগুলো অর্ডার একসাথে এসেছে। কিছুক্ষণ পরে আবার চেষ্টা করুন বা আমাদের কল করুন।';
			}

			if (!$json && !$order_id) {
				// saved HTML-encoded like the rest of OpenCart: the admin order pages print these without escaping
				$order_id = $this->model_design_landing->addOrder($page, $product, array(
					'name'      => htmlspecialchars($name, ENT_COMPAT, 'UTF-8'),
					'telephone' => $telephone,
					'address'   => htmlspecialchars($address, ENT_COMPAT, 'UTF-8'),
					'quantity'  => $quantity,
					'shipping'  => $quotes[$code],
					'chosen'    => $chosen,
					'coupon'    => $coupon,
					'comment'   => htmlspecialchars(trim(html_entity_decode(isset($post['comment']) ? utf8_substr($post['comment'], 0, 500) : '', ENT_QUOTES, 'UTF-8')), ENT_COMPAT, 'UTF-8')
				));

				$this->session->data['bx_landing_last'] = array('order_id' => $order_id, 'fingerprint' => $fingerprint, 'time' => time());
			}

			if (!$json) {
				// checkout/success shows the order kept as bx_last_order_id; not 'order_id', which would also empty the
				// visitor's cart (this order never used the cart)
				$this->session->data['bx_last_order_id'] = $order_id;

				$this->load->model('checkout/order');

				$order = $this->model_checkout_order->getOrder($order_id);

				// the form sends the ad pixels' Purchase event, then opens the success page
				$json['purchase'] = array('value' => round($this->currency->format($order['total'], $order['currency_code'], $order['currency_value'], false), 2), 'currency' => $order['currency_code'], 'order_id' => (int)$order_id);
				$json['redirect'] = str_replace('&amp;', '&', $this->url->link('checkout/success', '', true));
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	// Stops scripted order floods (placed orders only: checkout saves an unplaced status-0 row each time it opens). Loose per IP, because mobile networks put many customers behind one IP;
	// tight per phone number, the one thing a real buyer does not change.
	private function tooManyOrders($telephone) {
		$ip = $this->db->escape($this->request->server['REMOTE_ADDR']);

		$by_ip = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "order` WHERE ip = '" . $ip . "' AND order_status_id > '0' AND date_added > DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
		$by_phone = $this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "order` WHERE telephone = '" . $this->db->escape($telephone) . "' AND order_status_id > '0' AND date_added > DATE_SUB(NOW(), INTERVAL 1 HOUR)");

		return $by_ip->row['total'] >= 10 || $by_phone->row['total'] >= 3;
	}

	// coupon checks from this IP within the cache lifetime (1 hour), counting this one
	// counted per clock hour (the hour is in the key): each write renews the cache file's expiry, so a key without
	// it would never reset on a busy shared mobile IP
	private function couponTries() {
		$key = 'landing_coupon_tries.' . md5($this->request->server['REMOTE_ADDR']) . '.' . date('YmdH');
		$tries = (int)$this->cache->get($key) + 1;

		$this->cache->set($key, $tries);

		return $tries;
	}

	// "Apply" in the form's coupon box: the coupon's terms for the live total (the order checks it again)
	public function coupon() {
		$this->load->model('design/landing');
		$this->load->model('catalog/product');

		$json = array();
		$post = $this->request->post;
		$page = $this->model_design_landing->getPage(isset($post['landing_page_id']) ? $post['landing_page_id'] : 0);
		$product = $page ? $this->model_catalog_product->getProduct($page['product_id']) : array();
		$code = isset($post['coupon']) ? trim(html_entity_decode($post['coupon'], ENT_QUOTES, 'UTF-8')) : '';

		if ($this->request->server['REQUEST_METHOD'] != 'POST' || !$page || !$product || empty($page['content']['coupon'])) {
			$json['error'] = 'কুপন এখানে ব্যবহার করা যাবে না।';
		} elseif ($code === '') {
			$json['error'] = 'কুপন কোড লিখুন।';
		} elseif ($this->couponTries() > 20) {
			// shortcut: file-cache counter per IP, not atomic; fine against guessing scripts, move to a table if it must be exact
			$json['error'] = 'অনেকবার চেষ্টা করা হয়েছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।';
		} else {
			$errors = array();
			$quantity = max(1, min(50, isset($post['quantity']) ? (int)$post['quantity'] : 1));
			$chosen = $this->chosen($product, isset($post['option']) ? (array)$post['option'] : array(), $quantity, $errors);
			$sub_total = $this->model_design_landing->getUnitPrice($product, $quantity, $chosen, $this->model_design_landing->getPagePrice($page)) * $quantity;
			$check = $this->model_design_landing->getCoupon(utf8_substr($code, 0, 20), $product['product_id'], $sub_total, $this->phone(isset($post['telephone']) ? $post['telephone'] : ''));

			if (isset($check['error']) && !isset($check['coupon'])) {
				$json['error'] = $check['error'];
			} else {
				// amounts in the store's default currency, before tax, like the form's other prices
				$json['coupon'] = array('code' => $check['coupon']['code'], 'type' => $check['coupon']['type'], 'discount' => (float)$check['coupon']['discount'], 'shipping' => (bool)$check['coupon']['shipping'], 'minimum' => (float)$check['coupon']['total']);
				$json['success'] = 'কুপন যোগ হয়েছে: ' . $check['coupon']['code'];

				if (isset($check['error'])) {
					$json['notice'] = $check['error']; // minimum total not reached yet
				}
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	// chosen option values (each checked to belong to the product); missing required ones / stock problems go into $errors
	private function chosen($product, $posted, $quantity, &$errors) {
		$form_options = $this->model_design_landing->getFormOptions($product['product_id']);
		$chosen = array();

		if ($form_options['unsupported']) {
			$errors['form'] = 'এই পণ্যটি পণ্যের পেজ থেকে অর্ডার করুন।';
		}

		foreach ($form_options['options'] as $option) {
			$picked = isset($posted[$option['product_option_id']]) ? (int)$posted[$option['product_option_id']] : 0;
			$found = null;

			foreach ($option['product_option_value'] as $value) {
				if ((int)$value['product_option_value_id'] === $picked) {
					$found = $value;
				}
			}

			if ($found) {
				$chosen[] = $found + array('product_option_id' => $option['product_option_id'], 'option_id' => $option['option_id'], 'option_name' => $option['name'], 'type' => $option['type']);

				if (!$this->config->get('config_stock_checkout') && $found['subtract'] && $found['quantity'] < $quantity) {
					$errors['option' . $option['product_option_id']] = 'এই ' . $option['name'] . ' স্টকে নেই।';
				}
			} elseif ($option['required']) {
				$errors['option' . $option['product_option_id']] = $option['name'] . ' বেছে নিন।';
			}
		}

		return $chosen;
	}

	// ---------- drawing ----------

	private function show($page, $preview) {
		$this->load->model('catalog/product');
		$this->load->model('tool/image');

		require_once DIR_SYSTEM . 'library/landing_render.php';

		$template = $this->model_design_landing->getTemplate($page['template']);
		$product = $this->model_catalog_product->getProduct($page['product_id']);
		$server = $this->request->server['HTTPS'] ? $this->config->get('config_ssl') : $this->config->get('config_url');

		// pictures: the product's main picture, then its extra pictures (the store's default picture when it has none)
		$images = array();

		if ($product) {
			$files = array($product['image']);

			foreach ($this->model_catalog_product->getProductImages($product['product_id']) as $extra) {
				$files[] = $extra['image'];
			}

			foreach ($files as $file) {
				if ($file && is_file(DIR_IMAGE . $file)) {
					$images[] = $this->model_tool_image->resize($file, 800, 800);
				}
			}
		}

		if (!$images) {
			$images[] = $this->model_tool_image->resize('placeholder.png', 800, 800);
		}

		$pictures = array();

		foreach (isset($page['content']['pictures']) ? (array)$page['content']['pictures'] : array() as $key => $file) {
			if (is_string($file) && $file !== '' && is_file(DIR_IMAGE . $file)) {
				$pictures[$key] = $this->model_tool_image->resize($file, 1000, 1000);
			}
		}

		$render = new LandingRender(array(
			'images'          => $images,
			'pictures'        => $pictures,
			'texts'           => isset($page['content']['texts']) ? (array)$page['content']['texts'] : array(),
			'videos'          => isset($page['content']['videos']) ? (array)$page['content']['videos'] : array(),
			'order_form'      => $this->form($page, $product, $images[0], $preview),
			'logo'            => is_file(DIR_IMAGE . $this->config->get('config_logo')) ? $server . 'image/' . $this->config->get('config_logo') : '',
			'store_name'      => $this->config->get('config_name'),
			'store_phone'     => $this->config->get('config_telephone'),
			'store_copyright' => 'Copyright © ' . date('Y') . ' ' . $this->config->get('config_name'),
			'colors'          => $this->colors($page),
			'product_name'    => $product ? html_entity_decode($product['name'], ENT_QUOTES, 'UTF-8') : '',
			'product_price'   => $product ? $this->priceHtml($product, $page) : ''
		));

		$out = $render->render(isset($template['page']) ? $template['page'] : array());

		// order button colour (admin's choice, else the brand sky blue); its text dark or white, whichever reads better
		$button = isset($page['content']['button_color']) && preg_match('/^#[0-9A-F]{6}$/i', $page['content']['button_color']) ? $page['content']['button_color'] : '#38BDF8';
		$rgb = array_map('hexdec', str_split(substr($button, 1), 2));
		$data['button_color'] = $button;
		$data['button_text'] = (0.299 * $rgb[0] + 0.587 * $rgb[1] + 0.114 * $rgb[2]) > 150 ? '#1E293B' : '#FFFFFF';

		$data['body'] = $out['html'];
		$data['css'] = $out['css'];
		$data['fonts'] = $out['fonts'];

		// templates without an order block still get the form, at the end
		if (!$render->has_form) {
			$data['body'] .= '<section class="lp-sec lp-form-sec"><div class="lp-row"><div class="lp-col" style="width:100%"><div class="lp-colin">' . $this->form($page, $product, $images[0], $preview) . '</div></div></div></section>';
		}

		$data['title'] = $page['meta_title'] !== '' ? $page['meta_title'] : ($product ? $product['name'] : $this->config->get('config_name'));
		$data['description'] = $page['meta_description'];
		$data['noindex'] = $preview;
		$data['lang'] = $this->language->get('code');
		$data['base'] = $server;
		$data['icon'] = is_file(DIR_IMAGE . $this->config->get('config_icon')) ? $server . 'image/' . $this->config->get('config_icon') : '';
		$data['canonical'] = $page['landing_page_id'] ?$this->url->link('information/landing', 'landing_page_id=' . $page['landing_page_id']) : '';
		$data['og_image'] = $images[0];

		// the store's tracking tags (System › Tracking tags), checked as the store header checks them
		$gtm = (string)$this->config->get('bx_tracking_gtm_id');
		$pixel = (string)$this->config->get('bx_tracking_pixel_id');
		$clarity = (string)$this->config->get('bx_tracking_clarity_id');
		$tiktok = (string)$this->config->get('bx_tracking_tiktok_id');

		$data['gtm_id'] = !$preview && $this->config->get('bx_tracking_gtm_status') !== '0' && preg_match('/^GTM-[A-Z0-9]{4,12}$/', $gtm) ? $gtm : '';
		$data['pixel_id'] = !$preview && $this->config->get('bx_tracking_pixel_status') !== '0' && preg_match('/^[0-9]{10,20}$/', $pixel) ? $pixel : '';
		$data['clarity_id'] = !$preview && $this->config->get('bx_tracking_clarity_status') !== '0' && preg_match('/^[a-z0-9]{6,20}$/', $clarity) ? $clarity : '';
		$data['tiktok_id'] = !$preview && $this->config->get('bx_tracking_tiktok_status') !== '0' && preg_match('/^[A-Z0-9]{15,25}$/', $tiktok) ? $tiktok : '';

		$page_price = $this->model_design_landing->getPagePrice($page);
		$data['view_content'] = $product ? array('value' => round($this->tax->calculate($page_price !== null ? $page_price : ((float)$product['special'] ?: (float)$product['price']), $product['tax_class_id'], $this->config->get('config_tax')), 2), 'currency' => $this->session->data['currency'], 'id' => (int)$product['product_id']) : array();

		$this->response->setOutput($this->load->view('information/landing', $data));
	}

	// order form for the page's product (rendered where the template had its checkout block)
	private function form($page, $product, $image, $preview) {
		if (!$product) {
			return '<div class="lp-order" id="lp-order"><p class="lp-of-closed">এই পণ্যটি এখন পাওয়া যাচ্ছে না।</p></div>';
		}

		$form_options = $this->model_design_landing->getFormOptions($product['product_id']);
		$tax_class = $product['tax_class_id'];
		$show = function ($amount) use ($tax_class) { return $this->currency->format($this->tax->calculate($amount, $tax_class, $this->config->get('config_tax')), $this->session->data['currency']); };

		$data['landing_page_id'] = $page['landing_page_id'];
		$data['preview'] = $preview;
		$data['name'] = $product['name'];
		$data['image'] = $image;
		$data['product_href'] = $this->url->link('product/product', 'product_id=' . $product['product_id']);
		$data['unsupported'] = $form_options['unsupported'];
		$data['in_stock'] = $product['quantity'] > 0 || $this->config->get('config_stock_checkout');
		$data['minimum'] = max(1, (int)$product['minimum']);
		$data['action'] = str_replace('&amp;', '&', $this->url->link('information/landing/order', '', true));

		$data['options'] = array();

		foreach ($form_options['options'] as $option) {
			$values = array();

			foreach ($option['product_option_value'] as $value) {
				$values[] = array(
					'id'    => $value['product_option_value_id'],
					'name'  => $value['name'],
					'price' => ($value['price_prefix'] == '-' ? -1 : 1) * (float)$value['price'],
					'label' => (float)$value['price'] ? ' (' . $value['price_prefix'] . $show((float)$value['price']) . ')' : ''
				);
			}

			$data['options'][] = array('id' => $option['product_option_id'], 'name' => $option['name'], 'required' => (bool)$option['required'], 'values' => $values);
		}

		$data['shipping'] = array();

		foreach ($this->shippingQuotes() as $quote) {
			$data['shipping'][] = array('code' => $quote['code'], 'title' => $quote['title'], 'cost' => $quote['cost'], 'text' => $this->currency->format($quote['cost'], $this->session->data['currency']));
		}

		// prices for the live total in the browser: before tax, converted to the shown currency
		// shortcut: tax is shown with a single rate factor for this product's tax class; fine for percentage taxes
		$this->load->model('catalog/product');
		$tiers = array();

		foreach ($this->model_catalog_product->getProductDiscounts($product['product_id']) as $discount) {
			$tiers[] = array((int)$discount['quantity'], (float)$discount['price']);
		}

		$base = (float)$product['price'];
		$page_price = $this->model_design_landing->getPagePrice($page);
		$store_price = (float)$product['special'] ?: $base;

		if ($page_price !== null) {
			// the page's own price; the store price shown struck through when it is higher
			$data['price'] = $show($page_price);
			$data['old_price'] = $store_price > $page_price ? $show($store_price) : '';
			$tiers = array();
		} else {
			$data['price'] = $show($store_price);
			$data['old_price'] = (float)$product['special'] ? $show($base) : '';
		}

		$data['coupon'] = !empty($page['content']['coupon']);
		$data['coupon_action'] = str_replace('&amp;', '&', $this->url->link('information/landing/coupon', '', true));

		$data['pricing'] = json_encode(array(
			'base'     => $page_price !== null ? $page_price : $base,
			'special'  => $page_price !== null ? 0 : (float)$product['special'],
			'tiers'    => $tiers,
			'tax'      => $base > 0 ? $this->tax->calculate($base, $tax_class, $this->config->get('config_tax')) / $base : 1,
			'rate'     => $this->currency->getValue($this->session->data['currency']),
			'symbol_l' => $this->currency->getSymbolLeft($this->session->data['currency']),
			'symbol_r' => $this->currency->getSymbolRight($this->session->data['currency']),
			'decimals' => (int)$this->currency->getDecimalPlace($this->session->data['currency'])
		));

		return $this->load->view('information/landing_form', $data);
	}

	// the page's colour changes: '#AABBCC' (design colour) => '#DDEEFF' (admin's colour), both checked
	private function colors($page) {
		$colors = array();

		foreach (isset($page['content']['colors']) ? (array)$page['content']['colors'] : array() as $from => $to) {
			if (preg_match('/^#[0-9A-F]{6}$/', $from) && preg_match('/^#[0-9A-F]{6}$/i', $to)) {
				$colors[$from] = strtoupper($to);
			}
		}

		return $colors;
	}

	// "<b>sale price</b> <s>old price</s>" for the template's price block (amounts come from currency->format only)
	private function priceHtml($product, $page) {
		$show = function ($amount) use ($product) { return $this->currency->format($this->tax->calculate($amount, $product['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']); };
		$store_price = (float)$product['special'] ?: (float)$product['price'];
		$page_price = $this->model_design_landing->getPagePrice($page);

		if ($page_price !== null) {
			return '<b>' . $show($page_price) . '</b>' . ($store_price > $page_price ? ' <s>' . $show($store_price) . '</s>' : '');
		}

		if ((float)$product['special']) {
			return '<b>' . $show($product['special']) . '</b> <s>' . $show($product['price']) . '</s>';
		}

		return '<b>' . $show($product['price']) . '</b>';
	}

	// delivery options, once per request
	private function shippingQuotes() {
		static $quotes = null;

		if ($quotes === null) {
			$quotes = $this->model_design_landing->getShippingQuotes();
		}

		return $quotes;
	}

	// 8801712345678 / +880 1712-345678 / 1712345678 / 01712345678 -> 01712345678, '' if not a BD mobile number
	private function phone($raw) {
		$digits = preg_replace('/\D/', '', html_entity_decode((string)$raw, ENT_QUOTES, 'UTF-8'));

		if (strpos($digits, '880') === 0) {
			$digits = substr($digits, 3);
		}

		if (strlen($digits) == 10 && $digits[0] == '1') {
			$digits = '0' . $digits;
		}

		return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : '';
	}
}
