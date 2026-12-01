<?php
// Courier integration: settings page (Courier menu) plus the "Courier" panel on the order info page.
// Built-in couriers (Steadfast, Pathao, RedX) book orders through their APIs; couriers the admin adds by hand
// (code "custom_<id>") only record a tracking number typed in on the order page.
class ControllerSaleCourier extends Controller {
	private $error = array();
	private $couriers = array('steadfast' => 'Steadfast', 'pathao' => 'Pathao', 'redx' => 'RedX', 'paperfly' => 'Paperfly', 'ecourier' => 'eCourier', 'carrybee' => 'CarryBee');
	// logos in image/catalog/courier/, downloaded from each courier's own website
	private $logos = array('steadfast' => 'steadfast.png', 'pathao' => 'pathao.png', 'redx' => 'redx.svg', 'paperfly' => 'paperfly.png', 'ecourier' => 'ecourier.png', 'carrybee' => 'carrybee.ico');
	private $fields = array(
		'courier_default',
		'courier_steadfast_api_key', 'courier_steadfast_secret_key',
		'courier_pathao_sandbox', 'courier_pathao_client_id', 'courier_pathao_client_secret', 'courier_pathao_username', 'courier_pathao_password', 'courier_pathao_store_id',
		'courier_redx_sandbox', 'courier_redx_token',
		'courier_paperfly_username', 'courier_paperfly_password', 'courier_paperfly_store',
		'courier_ecourier_sandbox', 'courier_ecourier_api_key', 'courier_ecourier_api_secret', 'courier_ecourier_user_id', 'courier_ecourier_package',
		'courier_carrybee_sandbox', 'courier_carrybee_client_id', 'courier_carrybee_client_secret', 'courier_carrybee_client_context', 'courier_carrybee_store_id',
		'courier_weight'
	);

	// never sent back to the browser (view-source would show them to anyone who can open this page); an empty field keeps the saved one
	private $secrets = array(
		'courier_steadfast_secret_key', 'courier_pathao_client_secret', 'courier_pathao_password', 'courier_redx_token',
		'courier_paperfly_password', 'courier_ecourier_api_secret', 'courier_carrybee_client_secret', 'courier_carrybee_client_context'
	);

	public function index() {
		$this->load->language('sale/courier');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');
		$this->load->model('sale/courier');

		$this->model_sale_courier->install();

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$settings = array();

			foreach ($this->fields as $field) {
				$settings[$field] = isset($this->request->post[$field]) ? $this->request->post[$field] : '';

				if (in_array($field, $this->secrets) && $settings[$field] === '') {
					$settings[$field] = (string)$this->config->get($field);
				}
			}

			// on/off is set by the switches in the courier list; keep it, editSetting() wipes the whole 'courier' group
			foreach (array_keys($this->couriers) as $code) {
				$settings['courier_' . $code . '_status'] = $this->config->get('courier_' . $code . '_status') ? 1 : 0;
			}

			$this->model_setting_setting->editSetting('courier', $settings);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('sale/courier', 'user_token=' . $this->session->data['user_token'], true));
		}

		$data['error_warning'] = isset($this->error['warning']) ? $this->error['warning'] : '';

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];

			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}

		$data['breadcrumbs'] = array(
			array('text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)),
			array('text' => $this->language->get('heading_title'), 'href' => $this->url->link('sale/courier', 'user_token=' . $this->session->data['user_token'], true))
		);

		$data['action'] = $this->url->link('sale/courier', 'user_token=' . $this->session->data['user_token'], true);
		$data['cancel'] = $this->url->link('sale/order', 'user_token=' . $this->session->data['user_token'], true);
		$data['user_token'] = $this->session->data['user_token'];
		$data['couriers'] = $this->allCouriers();

		foreach ($this->fields as $field) {
			$data[$field] = isset($this->request->post[$field]) ? $this->request->post[$field] : $this->config->get($field);
		}

		foreach ($this->secrets as $field) {
			$data[$field . '_set'] = (string)$this->config->get($field) !== '';
			$data[$field] = '';
		}

		if ($data['courier_weight'] === null || $data['courier_weight'] === '') {
			$data['courier_weight'] = '0.5';
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('sale/courier', $data));
	}

	// on/off switch in the courier list
	public function toggle() {
		$this->load->language('sale/courier');
		$this->load->model('sale/courier');

		$code = isset($this->request->post['code']) ? $this->request->post['code'] : '';
		$status = !empty($this->request->post['status']) ? 1 : 0;

		if (!$this->user->hasPermission('modify', 'sale/courier')) {
			$json = array('error' => $this->language->get('error_permission'));
		} elseif (isset($this->couriers[$code])) {
			$this->model_sale_courier->setSettingValue('courier_' . $code . '_status', $status);
			$json = array('success' => true);
		} elseif (preg_match('/^custom_(\d+)$/', $code, $m)) {
			$this->model_sale_courier->setCustomStatus($m[1], $status);
			$json = array('success' => true);
		} else {
			$json = array('error' => 'Unknown courier.');
		}

		$this->json($json);
	}

	// "Add courier" (name + tracking link) for couriers without an API
	public function add() {
		$this->load->language('sale/courier');
		$this->load->model('sale/courier');

		$name = trim(isset($this->request->post['name']) ? $this->request->post['name'] : '');
		$url = trim(isset($this->request->post['tracking_url']) ? $this->request->post['tracking_url'] : '');
		$raw_url = html_entity_decode($url, ENT_QUOTES, 'UTF-8');

		if (!$this->user->hasPermission('modify', 'sale/courier')) {
			$json = array('error' => $this->language->get('error_permission'));
		} elseif (utf8_strlen($name) < 2 || utf8_strlen($name) > 64) {
			$json = array('error' => 'Courier name must be between 2 and 64 characters.');
		} elseif ($raw_url !== '' && (!preg_match('#^https?://#i', $raw_url) || utf8_strlen($raw_url) > 255)) {
			$json = array('error' => 'The tracking link must start with http:// or https://.');
		} else {
			$this->model_sale_courier->addCustomCourier($name, $url);
			$json = array('success' => true);
		}

		$this->json($json);
	}

	public function delete() {
		$this->load->language('sale/courier');
		$this->load->model('sale/courier');

		$code = isset($this->request->post['code']) ? $this->request->post['code'] : '';

		if (!$this->user->hasPermission('modify', 'sale/courier')) {
			$json = array('error' => $this->language->get('error_permission'));
		} elseif (preg_match('/^custom_(\d+)$/', $code, $m)) {
			$this->model_sale_courier->deleteCustomCourier($m[1]); // past shipments keep their tracking number
			$json = array('success' => true);
		} else {
			$json = array('error' => 'Built-in couriers can be turned off but not deleted.');
		}

		$this->json($json);
	}

	// "Test connection" on the settings page; uses the saved settings
	public function test() {
		$this->load->language('sale/courier');
		$this->load->model('sale/courier');

		$courier = isset($this->request->get['courier']) ? $this->request->get['courier'] : '';

		if (!$this->user->hasPermission('modify', 'sale/courier')) {
			$json = array('error' => $this->language->get('error_permission'));
		} elseif ($courier == 'steadfast') {
			$json = $this->model_sale_courier->steadfastBalance();
		} elseif (isset($this->couriers[$courier])) {
			$json = $this->model_sale_courier->{$courier . 'Test'}();
		} else {
			$json = array('error' => 'Unknown courier.');
		}

		$this->json($json);
	}

	// HTML for the Courier panel on sale/order_info
	public function panel() {
		$this->load->language('sale/courier');
		$this->load->model('sale/courier');
		$this->load->model('sale/order');

		$this->model_sale_courier->install();

		$order_id = isset($this->request->get['order_id']) ? (int)$this->request->get['order_id'] : 0;
		$order_info = $this->model_sale_order->getOrder($order_id);

		if (!$order_info) {
			return $this->response->setOutput('');
		}

		$couriers = $this->allCouriers();

		$data['order_id'] = $order_id;
		$data['user_token'] = $this->session->data['user_token'];
		$data['settings'] = $this->url->link('sale/courier', 'user_token=' . $this->session->data['user_token'], true);
		$data['shipment'] = $this->model_sale_courier->getShipment($order_id);

		if ($data['shipment']) {
			$code = $data['shipment']['courier'];

			$data['shipment']['courier_name'] = isset($couriers[$code]) ? $couriers[$code]['name'] : $code;
			$data['shipment']['logo'] = isset($couriers[$code]) ? $couriers[$code]['logo'] : '';
			$data['shipment']['api'] = isset($this->couriers[$code]);
			$data['shipment']['track'] = $this->trackUrl($data['shipment'], $couriers);
			$data['shipment']['cod'] = $this->currency->format($data['shipment']['cod_amount'], $this->config->get('config_currency'));
		}

		$data['enabled'] = array();

		foreach ($couriers as $code => $courier) {
			if ($courier['status']) {
				$data['enabled'][$code] = $courier;
			}
		}

		$data['default'] = $this->config->get('courier_default');

		// cash on delivery: collect the order total; prepaid orders collect nothing
		$total = $this->currency->format($order_info['total'], $this->config->get('config_currency'), '', false);

		$data['cod_amount'] = $order_info['payment_code'] == 'cod' ? round($total) : 0;
		$data['value'] = round($total);
		$data['weight'] = $this->config->get('courier_weight') ? $this->config->get('courier_weight') : '0.5';
		$data['name'] = trim($order_info['shipping_firstname'] . ' ' . $order_info['shipping_lastname']) ?: trim($order_info['firstname'] . ' ' . $order_info['lastname']);
		$data['phone'] = $this->model_sale_courier->phone($order_info['telephone']);
		$data['address'] = implode(', ', array_filter(array($order_info['shipping_address_1'], $order_info['shipping_address_2'], $order_info['shipping_city'], $order_info['shipping_zone'])));
		// BD checkout stores the district in city and the upazila/area in address_2: used to preselect the courier's city/zone
		$data['area_city'] = $order_info['shipping_city'];
		$data['area_zone'] = $order_info['shipping_address_2'];
		$data['area_postcode'] = $order_info['shipping_postcode'];
		$data['note'] = $order_info['comment'];

		$this->response->setOutput($this->load->view('sale/courier_panel', $data));
	}

	// book the order with the chosen courier (API couriers) or record the typed tracking number (added couriers)
	public function send() {
		$this->load->language('sale/courier');
		$this->load->model('sale/courier');
		$this->load->model('sale/order');

		$json = array();
		$post = $this->request->post;
		$order_id = isset($post['order_id']) ? (int)$post['order_id'] : 0;
		$courier = isset($post['courier']) ? $post['courier'] : '';
		$couriers = $this->allCouriers();
		$order_info = $this->model_sale_order->getOrder($order_id);

		if (!$this->user->hasPermission('modify', 'sale/courier')) {
			$json['error'] = $this->language->get('error_permission');
		} elseif ($this->request->server['REQUEST_METHOD'] != 'POST' || !$order_info) {
			$json['error'] = 'Order not found.';
		} elseif (!isset($couriers[$courier]) || !$couriers[$courier]['status']) {
			$json['error'] = 'Choose a courier that is turned on in Courier settings.';
		} elseif ($this->model_sale_courier->getShipment($order_id)) {
			$json['error'] = 'This order has already been sent to a courier.';
		} elseif (!isset($this->couriers[$courier])) {
			$tracking = trim(isset($post['tracking_code']) ? $post['tracking_code'] : '');
			$cod = max(0, (float)(isset($post['cod_amount']) ? $post['cod_amount'] : 0));

			if (utf8_strlen($tracking) < 3 || utf8_strlen($tracking) > 64) {
				$json['error'] = 'Enter the tracking number from ' . $couriers[$courier]['name'] . '.';
			} else {
				$this->model_sale_courier->addShipment($order_id, $courier, $tracking, $tracking, 'Sent', $cod);

				$json['success'] = 'Saved. Tracking: ' . $tracking;
			}
		} else {
			$p = array(
				'invoice'        => (string)$order_id,
				'name'           => trim(isset($post['name']) ? $post['name'] : ''),
				'phone'          => $this->model_sale_courier->phone(isset($post['phone']) ? $post['phone'] : ''),
				'address'        => trim(isset($post['address']) ? $post['address'] : ''),
				'cod_amount'     => max(0, (float)(isset($post['cod_amount']) ? $post['cod_amount'] : 0)),
				'value'          => max(0, (float)(isset($post['value']) ? $post['value'] : 0)),
				'weight'         => max(0.1, (float)(isset($post['weight']) ? $post['weight'] : 0.5)),
				'note'           => trim(isset($post['note']) ? $post['note'] : ''),
				'quantity'       => 0,
				'description'    => '',
				'pathao_city'    => isset($post['pathao_city']) ? $post['pathao_city'] : '',
				'pathao_zone'    => isset($post['pathao_zone']) ? $post['pathao_zone'] : '',
				'pathao_area'    => isset($post['pathao_area']) ? $post['pathao_area'] : '',
				'redx_area'      => isset($post['redx_area']) ? $post['redx_area'] : '',
				'redx_area_name' => isset($post['redx_area_name']) ? $post['redx_area_name'] : '',
				'ec_city'        => isset($post['ec_city']) ? html_entity_decode($post['ec_city'], ENT_QUOTES, 'UTF-8') : '',
				'ec_thana'       => isset($post['ec_thana']) ? html_entity_decode($post['ec_thana'], ENT_QUOTES, 'UTF-8') : '',
				'ec_postcode'    => isset($post['ec_postcode']) ? html_entity_decode($post['ec_postcode'], ENT_QUOTES, 'UTF-8') : '',
				'ec_area'        => isset($post['ec_area']) ? html_entity_decode($post['ec_area'], ENT_QUOTES, 'UTF-8') : ''
			);

			$names = array();

			foreach ($this->model_sale_order->getOrderProducts($order_id) as $product) {
				$p['quantity'] += $product['quantity'];
				$names[] = $product['quantity'] . 'x ' . html_entity_decode($product['name'], ENT_QUOTES, 'UTF-8');
			}

			$p['quantity'] = max(1, $p['quantity']);
			$p['description'] = utf8_substr(implode(', ', $names), 0, 250);

			if (utf8_strlen($p['name']) < 1) {
				$json['error'] = 'Enter the customer name.';
			} elseif (!preg_match('/^01[3-9]\d{8}$/', $p['phone'])) {
				$json['error'] = 'Enter a valid Bangladeshi mobile number (01XXXXXXXXX).';
			} elseif (utf8_strlen($p['address']) < 10) {
				$json['error'] = 'Enter the full delivery address.';
			} elseif ($courier == 'pathao' && (!$p['pathao_city'] || !$p['pathao_zone'])) {
				$json['error'] = 'Choose the Pathao city and zone.';
			} elseif ($courier == 'pathao' && !$this->config->get('courier_pathao_store_id')) {
				$json['error'] = 'Set the Pathao store ID in Courier settings first.';
			} elseif ($courier == 'redx' && !$p['redx_area']) {
				$json['error'] = 'Choose the RedX delivery area.';
			} elseif ($courier == 'paperfly' && !$this->config->get('courier_paperfly_store')) {
				$json['error'] = 'Set your Paperfly store name in Courier settings first.';
			} elseif ($courier == 'ecourier' && (!$p['ec_city'] || !$p['ec_thana'] || !$p['ec_postcode'] || !$p['ec_area'])) {
				$json['error'] = 'Choose the eCourier city, thana, post code and area.';
			} elseif ($courier == 'ecourier' && !$this->config->get('courier_ecourier_package')) {
				$json['error'] = 'Set the eCourier package code in Courier settings first.';
			} elseif ($courier == 'carrybee' && !$this->config->get('courier_carrybee_store_id')) {
				$json['error'] = 'Set the CarryBee store ID in Courier settings first.';
			}

			// one booking per order at a time: a double click or two staff sending together would both pass the
			// "already sent" check above while the courier call (up to 30 s) runs, and book two parcels
			$lock = "'" . $this->db->escape(DB_DATABASE . '.courier_send_' . $order_id) . "'";

			if (!$json && !$this->db->query("SELECT GET_LOCK(" . $lock . ", 0) AS got")->row['got']) {
				$json['error'] = 'This order is being sent to a courier right now. Wait a moment and reload.';
			} elseif (!$json) {
				if ($this->model_sale_courier->getShipment($order_id)) {
					$json['error'] = 'This order has already been sent to a courier.';
				} else {
					$result = $this->model_sale_courier->{$courier . 'Create'}($p);

					if (isset($result['error'])) {
						$json['error'] = $result['error'];

						// no answer is not a "no": the courier may have booked it before the connection dropped
						if (strpos($result['error'], 'Could not reach the courier') === 0 || strpos($result['error'], 'unexpected response') !== false) {
							$json['error'] .= ' The parcel may still have been created: check the ' . $this->couriers[$courier] . ' panel for invoice ' . $order_id . ' before sending again.';
						}
					} else {
						$this->model_sale_courier->addShipment($order_id, $courier, $result['consignment_id'], $result['tracking_code'], $result['status'], $p['cod_amount']);

						$json['success'] = 'Sent to ' . $this->couriers[$courier] . '. Tracking: ' . $result['tracking_code'];
					}
				}

				$this->db->query("SELECT RELEASE_LOCK(" . $lock . ")");
			}
		}

		$this->json($json);
	}

	// re-read the delivery status from the courier (API couriers only)
	public function refresh() {
		$this->load->language('sale/courier');
		$this->load->model('sale/courier');

		$json = array();
		$order_id = isset($this->request->post['order_id']) ? (int)$this->request->post['order_id'] : 0;
		$shipment = $this->model_sale_courier->getShipment($order_id);

		if (!$this->user->hasPermission('modify', 'sale/courier')) {
			$json['error'] = $this->language->get('error_permission');
		} elseif (!$shipment) {
			$json['error'] = 'This order has not been sent to a courier.';
		} elseif (!isset($this->couriers[$shipment['courier']])) {
			$json['error'] = 'This courier has no API. Check the status with the tracking link.';
		} else {
			$result = $this->model_sale_courier->{$shipment['courier'] . 'Status'}($shipment['consignment_id']);

			if (isset($result['error'])) {
				$json['error'] = $result['error'];
			} else {
				$this->model_sale_courier->setStatus($shipment['shipment_id'], $result['status']);

				$json['status'] = $result['status'];
			}
		}

		$this->json($json);
	}

	// Pathao city/zone/area and RedX area lists for the order panel
	public function locations() {
		$this->load->model('sale/courier');

		$type = isset($this->request->get['type']) ? $this->request->get['type'] : '';
		$parent_id = isset($this->request->get['parent_id']) ? (int)$this->request->get['parent_id'] : 0;

		if (in_array($type, array('city', 'zone', 'area'))) {
			$json = $this->model_sale_courier->pathaoList($type, $parent_id);
		} elseif ($type == 'redx') {
			$json = $this->model_sale_courier->redxAreas();
		} elseif (in_array($type, array('ec_city', 'ec_thana', 'ec_postcode', 'ec_area'))) {
			$get = $this->request->get;
			$json = $this->model_sale_courier->ecourierList($type,
				isset($get['city']) ? html_entity_decode($get['city'], ENT_QUOTES, 'UTF-8') : '',
				isset($get['thana']) ? html_entity_decode($get['thana'], ENT_QUOTES, 'UTF-8') : '',
				isset($get['postcode']) ? html_entity_decode($get['postcode'], ENT_QUOTES, 'UTF-8') : '');
		} else {
			$json = array('error' => 'Unknown list.');
		}

		$this->json($json);
	}

	protected function validate() {
		if (!$this->user->hasPermission('modify', 'sale/courier')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		return !$this->error;
	}

	// code => name, status, api flag, tracking_url; built-in couriers first
	private function allCouriers() {
		$this->load->model('sale/courier');

		$list = array();

		foreach ($this->couriers as $code => $name) {
			$list[$code] = array('code' => $code, 'name' => $name, 'status' => (bool)$this->config->get('courier_' . $code . '_status'), 'api' => true, 'tracking_url' => '', 'logo' => '../image/catalog/courier/' . $this->logos[$code]);
		}

		foreach ($this->model_sale_courier->getCustomCouriers() as $row) {
			$list['custom_' . $row['courier_id']] = array('code' => 'custom_' . $row['courier_id'], 'name' => $row['name'], 'status' => (bool)$row['status'], 'api' => false, 'tracking_url' => $row['tracking_url'], 'logo' => '');
		}

		return $list;
	}

	private function trackUrl($shipment, $couriers) {
		switch ($shipment['courier']) {
			case 'steadfast':
				return 'https://steadfast.com.bd/t/' . rawurlencode($shipment['tracking_code']);
			case 'pathao':
				return 'https://merchant.pathao.com/tracking?consignment_id=' . rawurlencode($shipment['consignment_id']);
			case 'redx':
				return 'https://redx.com.bd/track-parcel/?trackingId=' . rawurlencode($shipment['tracking_code']);
		}

		if (!empty($couriers[$shipment['courier']]['tracking_url'])) {
			$url = $couriers[$shipment['courier']]['tracking_url'];

			// no {code} placeholder: just open the courier's tracking page
			return strpos($url, '{code}') !== false ? str_replace('{code}', rawurlencode(html_entity_decode($shipment['tracking_code'], ENT_QUOTES, 'UTF-8')), $url) : $url;
		}

		return '';
	}

	private function json($json) {
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
