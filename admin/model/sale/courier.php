<?php
// Courier integration (Steadfast, Pathao, RedX): shipment storage and the three courier APIs.
// Settings live in oc_setting under code 'courier' (admin/controller/sale/courier.php).
class ModelSaleCourier extends Model {
	const STEADFAST_URL      = 'https://portal.packzy.com/api/v1';
	const PATHAO_URL         = 'https://api-hermes.pathao.com';
	const PATHAO_SANDBOX_URL = 'https://courier-api-sandbox.pathao.com';
	const REDX_URL           = 'https://openapi.redx.com.bd/v1.0.0-beta';
	const REDX_SANDBOX_URL   = 'https://sandbox.redx.com.bd/v1.0.0-beta';

	public function install() {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "courier_shipment` (
			`shipment_id` int(11) NOT NULL AUTO_INCREMENT,
			`order_id` int(11) NOT NULL,
			`courier` varchar(32) NOT NULL,
			`consignment_id` varchar(64) NOT NULL,
			`tracking_code` varchar(64) NOT NULL,
			`status` varchar(64) NOT NULL,
			`cod_amount` decimal(15,4) NOT NULL DEFAULT '0.0000',
			`date_added` datetime NOT NULL,
			`date_modified` datetime NOT NULL,
			PRIMARY KEY (`shipment_id`),
			KEY `order_id` (`order_id`)
		) ENGINE=MyISAM DEFAULT CHARSET=utf8");

		// couriers the admin adds by hand (no API): tracking numbers are typed in, tracking_url holds {code}
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "courier` (
			`courier_id` int(11) NOT NULL AUTO_INCREMENT,
			`name` varchar(64) NOT NULL,
			`tracking_url` varchar(255) NOT NULL,
			`status` tinyint(1) NOT NULL DEFAULT '1',
			PRIMARY KEY (`courier_id`)
		) ENGINE=MyISAM DEFAULT CHARSET=utf8");
	}

	public function getCustomCouriers() {
		return $this->db->query("SELECT * FROM `" . DB_PREFIX . "courier` ORDER BY name")->rows;
	}

	public function addCustomCourier($name, $tracking_url) {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "courier` SET name = '" . $this->db->escape($name) . "', tracking_url = '" . $this->db->escape($tracking_url) . "', status = '1'");
	}

	public function deleteCustomCourier($courier_id) {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "courier` WHERE courier_id = '" . (int)$courier_id . "'");
	}

	public function setCustomStatus($courier_id, $status) {
		$this->db->query("UPDATE `" . DB_PREFIX . "courier` SET status = '" . ($status ? 1 : 0) . "' WHERE courier_id = '" . (int)$courier_id . "'");
	}

	// one 'courier' setting; editSettingValue() only updates rows that already exist
	public function setSettingValue($key, $value) {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "setting` WHERE store_id = '0' AND `code` = 'courier' AND `key` = '" . $this->db->escape($key) . "'");
		$this->db->query("INSERT INTO `" . DB_PREFIX . "setting` SET store_id = '0', `code` = 'courier', `key` = '" . $this->db->escape($key) . "', `value` = '" . $this->db->escape($value) . "', serialized = '0'");
	}

	public function getShipment($order_id) {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "courier_shipment` WHERE order_id = '" . (int)$order_id . "' ORDER BY shipment_id DESC LIMIT 1");

		return $query->row;
	}

	public function addShipment($order_id, $courier, $consignment_id, $tracking_code, $status, $cod_amount) {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "courier_shipment` SET order_id = '" . (int)$order_id . "', courier = '" . $this->db->escape($courier) . "', consignment_id = '" . $this->db->escape($consignment_id) . "', tracking_code = '" . $this->db->escape($tracking_code) . "', status = '" . $this->db->escape($status) . "', cod_amount = '" . (float)$cod_amount . "', date_added = NOW(), date_modified = NOW()");
	}

	public function setStatus($shipment_id, $status) {
		$this->db->query("UPDATE `" . DB_PREFIX . "courier_shipment` SET status = '" . $this->db->escape($status) . "', date_modified = NOW() WHERE shipment_id = '" . (int)$shipment_id . "'");
	}

	// Bangladeshi mobile number as 01XXXXXXXXX (the format all three couriers expect)
	public function phone($telephone) {
		$digits = preg_replace('/\D/', '', $telephone);

		if (strpos($digits, '880') === 0) {
			$digits = substr($digits, 2);
		}

		return $digits;
	}

	// ---------- Steadfast ----------
	private function steadfastHeaders() {
		return array('Api-Key: ' . $this->setting('courier_steadfast_api_key'), 'Secret-Key: ' . $this->setting('courier_steadfast_secret_key'));
	}

	public function steadfastBalance() {
		$res = $this->request('GET', self::STEADFAST_URL . '/get_balance', $this->steadfastHeaders());

		if (isset($res['current_balance'])) {
			return array('ok' => 'Connected. Balance: ' . $res['current_balance'] . ' BDT');
		}

		return array('error' => $this->message($res, 'Steadfast did not accept the API key / secret key.'));
	}

	public function steadfastCreate($p) {
		$res = $this->request('POST', self::STEADFAST_URL . '/create_order', $this->steadfastHeaders(), array(
			'invoice'           => $p['invoice'],
			'recipient_name'    => $p['name'],
			'recipient_phone'   => $p['phone'],
			'recipient_address' => $p['address'],
			'cod_amount'        => $p['cod_amount'],
			'note'              => $p['note']
		));

		if (isset($res['consignment']['consignment_id'])) {
			return array('consignment_id' => $res['consignment']['consignment_id'], 'tracking_code' => $res['consignment']['tracking_code'], 'status' => $res['consignment']['status']);
		}

		return array('error' => $this->message($res, 'Steadfast could not create the order.'));
	}

	public function steadfastStatus($consignment_id) {
		$res = $this->request('GET', self::STEADFAST_URL . '/status_by_cid/' . rawurlencode($consignment_id), $this->steadfastHeaders());

		return isset($res['delivery_status']) ? array('status' => $res['delivery_status']) : array('error' => $this->message($res, 'Could not read the Steadfast status.'));
	}

	// OpenCart HTML-escapes POSTed settings, so a key/password with & < > " ' is stored as &amp; etc.
	private function setting($key) {
		$value = $this->config->get($key);

		return is_string($value) ? html_entity_decode($value, ENT_QUOTES, 'UTF-8') : $value;
	}

	// ---------- Pathao ----------
	private function pathaoUrl() {
		return $this->setting('courier_pathao_sandbox') ? self::PATHAO_SANDBOX_URL : self::PATHAO_URL;
	}

	// shortcut: the token is cached for an hour (OpenCart's cache lifetime), though Pathao issues it for days; fine at this order volume
	private function pathaoToken() {
		$key = 'courier.pathao.' . md5($this->pathaoUrl() . $this->setting('courier_pathao_client_id') . $this->setting('courier_pathao_username'));
		$token = $this->cache->get($key);

		if ($token) {
			return $token;
		}

		$res = $this->request('POST', $this->pathaoUrl() . '/aladdin/api/v1/issue-token', array(), array(
			'client_id'     => $this->setting('courier_pathao_client_id'),
			'client_secret' => $this->setting('courier_pathao_client_secret'),
			'username'      => $this->setting('courier_pathao_username'),
			'password'      => $this->setting('courier_pathao_password'),
			'grant_type'    => 'password'
		));

		if (empty($res['access_token'])) {
			// 'message' (not 'error'): callers pass this through message(), which only reads 'message'
			return array('message' => $this->message($res, 'Pathao did not accept the client ID / secret / login.'));
		}

		$this->cache->set($key, $res['access_token']);

		return $res['access_token'];
	}

	private function pathao($method, $path, $body = null) {
		$token = $this->pathaoToken();

		if (is_array($token)) {
			return $token;
		}

		return $this->request($method, $this->pathaoUrl() . $path, array('Authorization: Bearer ' . $token), $body);
	}

	public function pathaoTest() {
		$res = $this->pathao('GET', '/aladdin/api/v1/stores');

		if (isset($res['data']['data'])) {
			$stores = array();

			foreach ($res['data']['data'] as $store) {
				$stores[] = $store['store_name'] . ' (ID ' . $store['store_id'] . ')';
			}

			return array('ok' => 'Connected. Stores: ' . ($stores ? implode(', ', $stores) : 'none yet'));
		}

		return array('error' => $this->message($res, 'Pathao connection failed.'));
	}

	public function pathaoList($type, $parent_id = 0) {
		$paths = array(
			'city' => '/aladdin/api/v1/city-list',
			'zone' => '/aladdin/api/v1/cities/' . (int)$parent_id . '/zone-list',
			'area' => '/aladdin/api/v1/zones/' . (int)$parent_id . '/area-list'
		);

		$res = $this->pathao('GET', $paths[$type]);

		if (!isset($res['data']['data'])) {
			return array('error' => $this->message($res, 'Could not load the Pathao ' . $type . ' list.'));
		}

		$items = array();

		foreach ($res['data']['data'] as $row) {
			$items[] = array('id' => $row[$type . '_id'], 'name' => $row[$type . '_name']);
		}

		return array('items' => $items);
	}

	public function pathaoCreate($p) {
		$body = array(
			'store_id'            => (int)$this->setting('courier_pathao_store_id'),
			'merchant_order_id'   => $p['invoice'],
			'recipient_name'      => $p['name'],
			'recipient_phone'     => $p['phone'],
			'recipient_address'   => $p['address'],
			'recipient_city'      => (int)$p['pathao_city'],
			'recipient_zone'      => (int)$p['pathao_zone'],
			'delivery_type'       => 48, // normal delivery
			'item_type'           => 2,  // parcel
			'special_instruction' => $p['note'],
			'item_quantity'       => (int)$p['quantity'],
			'item_weight'         => (float)$p['weight'],
			'amount_to_collect'   => (int)round($p['cod_amount']),
			'item_description'    => $p['description']
		);

		if (!empty($p['pathao_area'])) {
			$body['recipient_area'] = (int)$p['pathao_area'];
		}

		$res = $this->pathao('POST', '/aladdin/api/v1/orders', $body);

		if (isset($res['data']['consignment_id'])) {
			return array('consignment_id' => $res['data']['consignment_id'], 'tracking_code' => $res['data']['consignment_id'], 'status' => isset($res['data']['order_status']) ? $res['data']['order_status'] : 'Pending');
		}

		return array('error' => $this->message($res, 'Pathao could not create the order.'));
	}

	public function pathaoStatus($consignment_id) {
		$res = $this->pathao('GET', '/aladdin/api/v1/orders/' . rawurlencode($consignment_id) . '/info');

		return isset($res['data']['order_status']) ? array('status' => $res['data']['order_status']) : array('error' => $this->message($res, 'Could not read the Pathao status.'));
	}

	// ---------- RedX ----------
	private function redx($method, $path, $body = null) {
		$url = ($this->setting('courier_redx_sandbox') ? self::REDX_SANDBOX_URL : self::REDX_URL) . $path;

		return $this->request($method, $url, array('API-ACCESS-TOKEN: Bearer ' . $this->setting('courier_redx_token')), $body);
	}

	public function redxAreas() {
		$res = $this->redx('GET', '/areas');

		if (!isset($res['areas'])) {
			return array('error' => $this->message($res, 'Could not load the RedX area list. Check the API token.'));
		}

		$items = array();

		foreach ($res['areas'] as $area) {
			$items[] = array('id' => $area['id'], 'name' => $area['name'] . (!empty($area['district_name']) ? ' (' . $area['district_name'] . ')' : ''));
		}

		return array('items' => $items);
	}

	public function redxTest() {
		$res = $this->redxAreas();

		return isset($res['items']) ? array('ok' => 'Connected. ' . count($res['items']) . ' delivery areas available.') : $res;
	}

	public function redxCreate($p) {
		$res = $this->redx('POST', '/parcel', array(
			'customer_name'          => $p['name'],
			'customer_phone'         => $p['phone'],
			'delivery_area'          => $p['redx_area_name'],
			'delivery_area_id'       => (int)$p['redx_area'],
			'customer_address'       => $p['address'],
			'merchant_invoice_id'    => $p['invoice'],
			'cash_collection_amount' => (string)round($p['cod_amount']),
			'parcel_weight'          => (int)round($p['weight'] * 1000), // grams
			'instruction'            => $p['note'],
			'value'                  => (string)round($p['value'])
		));

		if (!empty($res['tracking_id'])) {
			return array('consignment_id' => $res['tracking_id'], 'tracking_code' => $res['tracking_id'], 'status' => 'pickup-pending');
		}

		return array('error' => $this->message($res, 'RedX could not create the parcel.'));
	}

	public function redxStatus($tracking_id) {
		$res = $this->redx('GET', '/parcel/info/' . rawurlencode($tracking_id));

		return isset($res['parcel']['status']) ? array('status' => $res['parcel']['status']) : array('error' => $this->message($res, 'Could not read the RedX status.'));
	}

	// ---------- Paperfly ----------
	// Merchant-panel login as Basic auth, plus Paperfly's fixed 'paperflykey' header (published in their API docs).
	const PAPERFLY_URL = 'https://api.paperfly.com.bd';

	private function paperfly($path, $body) {
		$auth = base64_encode(html_entity_decode($this->setting('courier_paperfly_username'), ENT_QUOTES, 'UTF-8') . ':' . html_entity_decode($this->setting('courier_paperfly_password'), ENT_QUOTES, 'UTF-8'));

		return $this->request('POST', self::PAPERFLY_URL . $path, array('Authorization: Basic ' . $auth, 'paperflykey: Paperfly_~La?Rj73FcLm'), $body);
	}

	public function paperflyCreate($p) {
		$res = $this->paperfly('/merchant/api/service/new_order_v2.php', array(
			'merchantOrderReference' => $p['invoice'],
			'storeName'              => html_entity_decode($this->setting('courier_paperfly_store'), ENT_QUOTES, 'UTF-8'),
			'productBrief'           => utf8_substr($p['description'], 0, 100),
			'packagePrice'           => (string)round($p['cod_amount']),
			'max_weight'             => (string)$p['weight'],
			'customerName'           => $p['name'],
			'customerAddress'        => $p['address'],
			'customerPhone'          => $p['phone']
		));

		if (!empty($res['success']['tracking_number'])) {
			return array('consignment_id' => $res['success']['tracking_number'], 'tracking_code' => $res['success']['tracking_number'], 'status' => 'Order placed');
		}

		return array('error' => $this->message($res, 'Paperfly could not create the order.'));
	}

	// Paperfly reports milestones (Pick, inTransit, Delivered...) as "Y" flags; show the latest one reached
	public function paperflyStatus($reference) {
		$res = $this->paperfly('/API-Order-Tracking', array('ReferenceNumber' => $reference));

		if (empty($res['success']['trackingStatus'][0])) {
			return array('error' => $this->message($res, 'Could not read the Paperfly status.'));
		}

		$row = $res['success']['trackingStatus'][0];
		$status = 'Order placed';

		foreach (array('Pick' => 'Picked up', 'inTransit' => 'In transit', 'ReceivedAtPoint' => 'At delivery point', 'PickedForDelivery' => 'Out for delivery', 'Partial' => 'Partially delivered', 'Delivered' => 'Delivered', 'Returned' => 'Returned', 'close' => 'Closed') as $key => $label) {
			if (isset($row[$key]) && $row[$key] == 'Y') {
				$status = $label;
			}
		}

		return array('status' => $status);
	}

	// Paperfly has no ping endpoint: a tracking lookup for a made-up reference still proves the login is accepted
	public function paperflyTest() {
		$res = $this->paperfly('/API-Order-Tracking', array('ReferenceNumber' => 'connection-test'));
		$text = strtolower(json_encode($res));
		$rejected = strpos($text, 'unauthori') !== false || strpos($text, 'invalid access') !== false;
		$no_answer = strpos($text, 'could not reach') !== false || strpos($text, 'unexpected response') !== false;

		if ($rejected || $no_answer) {
			return array('error' => $this->message($res, 'Paperfly did not accept the username / password.'));
		}

		return array('ok' => 'Connected. Paperfly accepted the login.');
	}

	// ---------- eCourier ----------
	const ECOURIER_URL         = 'https://backoffice.ecourier.com.bd/api';
	const ECOURIER_SANDBOX_URL = 'https://staging.ecourier.com.bd/api';

	private function ecourier($path, $body = array()) {
		$url = ($this->setting('courier_ecourier_sandbox') ? self::ECOURIER_SANDBOX_URL : self::ECOURIER_URL) . $path;

		// every eCourier call is a POST with a JSON body, even the lists
		return $this->request('POST', $url, array(
			'API-KEY: ' . $this->setting('courier_ecourier_api_key'),
			'API-SECRET: ' . $this->setting('courier_ecourier_api_secret'),
			'USER-ID: ' . $this->setting('courier_ecourier_user_id')
		), $body ? $body : new stdClass());
	}

	public function ecourierTest() {
		$res = $this->ecourier('/packages');

		if (isset($res[0]['package_code'])) {
			$packages = array();

			foreach ($res as $package) {
				$packages[] = $package['package_code'] . ' ' . $package['package_name'];
			}

			return array('ok' => 'Connected. Packages: ' . implode(', ', $packages));
		}

		return array('error' => $this->message($res, 'eCourier did not accept the API key / secret / user ID.'));
	}

	// city -> thana -> postcode -> area; eCourier uses names, not IDs
	public function ecourierList($type, $city = '', $thana = '', $postcode = '') {
		if ($type == 'ec_city') {
			$res = $this->ecourier('/city-list');
			$rows = is_array($res) && isset($res[0]) ? $res : array();
		} else {
			if ($type == 'ec_thana') {
				$res = $this->ecourier('/thana-list', array('city' => $city));
			} elseif ($type == 'ec_postcode') {
				$res = $this->ecourier('/postcode-list', array('city' => $city, 'thana' => $thana));
			} else {
				$res = $this->ecourier('/area-list', array('postcode' => $postcode));
			}

			$rows = isset($res['message']) && is_array($res['message']) ? $res['message'] : array();
		}

		if (!$rows) {
			return array('error' => $this->message(isset($res) ? $res : array(), 'Could not load the eCourier list.'));
		}

		$items = array();

		foreach ($rows as $row) {
			$items[] = array('id' => $row['value'], 'name' => $row['name']);
		}

		return array('items' => $items);
	}

	public function ecourierCreate($p) {
		$cod = (int)round($p['cod_amount']);

		$res = $this->ecourier('/order-place', array(
			'recipient_name'       => utf8_substr($p['name'], 0, 250),
			'recipient_mobile'     => $p['phone'],
			'recipient_city'       => $p['ec_city'],
			'recipient_thana'      => $p['ec_thana'],
			'recipient_area'       => $p['ec_area'],
			'recipient_zip'        => $p['ec_postcode'],
			'recipient_address'    => utf8_substr($p['address'], 0, 40), // eCourier's limit; city/thana/area are sent separately
			'package_code'         => $this->setting('courier_ecourier_package'),
			'product_price'        => $cod,
			'payment_method'       => $cod > 0 ? 'COD' : 'MPAY', // COD with 0 is rejected; prepaid orders go as mobile payment
			'product_id'           => utf8_substr($p['invoice'], 0, 20),
			'number_of_item'       => (int)$p['quantity'],
			'actual_product_price' => (int)round($p['value']),
			'comments'             => utf8_substr($p['note'], 0, 255),
			'parcel_type'          => 'BOX'
		));

		if (!empty($res['ID'])) {
			return array('consignment_id' => $res['ID'], 'tracking_code' => $res['ID'], 'status' => 'Initiated');
		}

		return array('error' => $this->message($res, 'eCourier could not create the order.'));
	}

	public function ecourierStatus($ecr) {
		$res = $this->ecourier('/track', array('ecr' => $ecr));

		// status is newest-first: [[label, note, time], ...]
		if (isset($res['query_data'][0]['status'][0][0])) {
			return array('status' => $res['query_data'][0]['status'][0][0]);
		}

		return array('error' => $this->message($res, 'Could not read the eCourier status.'));
	}

	// ---------- CarryBee ----------
	const CARRYBEE_URL         = 'https://developers.carrybee.com';
	const CARRYBEE_SANDBOX_URL = 'https://sandbox.carrybee.com';

	private function carrybee($method, $path, $body = null) {
		$url = ($this->setting('courier_carrybee_sandbox') ? self::CARRYBEE_SANDBOX_URL : self::CARRYBEE_URL) . $path;

		return $this->request($method, $url, array(
			'Client-ID: ' . $this->setting('courier_carrybee_client_id'),
			'Client-Secret: ' . $this->setting('courier_carrybee_client_secret'),
			'Client-Context: ' . $this->setting('courier_carrybee_client_context')
		), $body);
	}

	public function carrybeeTest() {
		$res = $this->carrybee('GET', '/api/v2/stores');

		if (isset($res['data']['stores'])) {
			$stores = array();

			foreach ($res['data']['stores'] as $store) {
				$stores[] = $store['name'] . ' (ID ' . $store['id'] . (empty($store['is_approved']) ? ', not approved yet' : '') . ')';
			}

			return array('ok' => 'Connected. Stores: ' . ($stores ? implode(', ', $stores) : 'none yet'));
		}

		return array('error' => $this->message($res, 'CarryBee did not accept the client ID / secret / context.'));
	}

	public function carrybeeCreate($p) {
		$body = array(
			'store_id'            => html_entity_decode($this->setting('courier_carrybee_store_id'), ENT_QUOTES, 'UTF-8'),
			'merchant_order_id'   => $p['invoice'],
			'delivery_type'       => 1, // normal
			'product_type'        => 1, // parcel
			'recipient_name'      => utf8_substr($p['name'], 0, 99),
			'recipient_phone'     => $p['phone'],
			'recipient_address'   => utf8_substr($p['address'], 0, 200),
			'item_weight'         => min(25000, (int)round($p['weight'] * 1000)), // grams
			'collectable_amount'  => (int)round($p['cod_amount']),
			'item_quantity'       => min(200, (int)$p['quantity']),
			'product_description' => utf8_substr($p['description'], 0, 250),
			'special_instruction' => utf8_substr($p['note'], 0, 250)
		);

		// optional: let CarryBee match the address to its city / zone
		$match = $this->carrybee('POST', '/api/v2/address-details', array('query' => $p['address']));

		if (!empty($match['data']['city_id']) && !empty($match['data']['zone_id'])) {
			$body['city_id'] = (int)$match['data']['city_id'];
			$body['zone_id'] = (int)$match['data']['zone_id'];
		}

		$res = $this->carrybee('POST', '/api/v2/orders', $body);

		if (!empty($res['data']['order']['consignment_id'])) {
			return array('consignment_id' => $res['data']['order']['consignment_id'], 'tracking_code' => $res['data']['order']['consignment_id'], 'status' => 'Order created');
		}

		return array('error' => $this->message($res, 'CarryBee could not create the order.'));
	}

	public function carrybeeStatus($consignment_id) {
		$res = $this->carrybee('GET', '/api/v2/orders/' . rawurlencode($consignment_id) . '/details');

		return isset($res['data']['transfer_status']) ? array('status' => $res['data']['transfer_status']) : array('error' => $this->message($res, 'Could not read the CarryBee status.'));
	}

	// ---------- HTTP ----------
	protected function request($method, $url, $headers = array(), $body = null) {
		$curl = curl_init($url);

		$headers[] = 'Accept: application/json';

		if ($body !== null) {
			$headers[] = 'Content-Type: application/json';
			curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body));
		}

		curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);
		curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 10);
		curl_setopt($curl, CURLOPT_TIMEOUT, 30);

		$response = curl_exec($curl);
		$error = curl_error($curl);
		$code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

		curl_close($curl);

		if ($response === false) {
			$this->log->write('Courier: ' . $method . ' ' . $url . ' failed: ' . $error);

			return array('message' => 'Could not reach the courier: ' . $error);
		}

		$json = json_decode($response, true);

		if (!is_array($json)) {
			$this->log->write('Courier: ' . $method . ' ' . $url . ' HTTP ' . $code . ' non-JSON response: ' . substr($response, 0, 500));

			return array('message' => 'The courier returned an unexpected response (HTTP ' . $code . ').');
		}

		if ($code >= 400) {
			$this->log->write('Courier: ' . $method . ' ' . $url . ' HTTP ' . $code . ': ' . substr($response, 0, 500));
		}

		return $json;
	}

	// first readable error message in a courier response
	private function message($res, $fallback) {
		if (!empty($res['message']) && is_string($res['message'])) {
			$msg = $res['message'];
		} else {
			$msg = $fallback;
		}

		foreach (array('errors', 'validation_errors') as $k) {
			if (!empty($res[$k]) && is_array($res[$k])) {
				$parts = array();

				array_walk_recursive($res[$k], function($v) use (&$parts) { $parts[] = $v; });

				$msg .= ' ' . implode(' ', $parts);
			}
		}

		// CarryBee: {"causes": {"recipient_phone": [{"type": "required"}]}}
		if (!empty($res['causes']) && is_array($res['causes'])) {
			$msg .= ' Check: ' . implode(', ', array_keys($res['causes'])) . '.';
		}

		return $msg;
	}
}
