<?php
// Track order for guests (the store has no customer accounts): order number + the phone number used at
// checkout. Both must match, so order numbers can't be guessed to see other people's orders; the phone is
// sent by POST so it never appears in URLs or logs. Failed lookups are limited per session.
class ControllerInformationTrack extends Controller {
	// store order status id => customer-facing label + progress step (1 placed, 2 confirmed, 3 on the way,
	// 4 delivered; 0 = stopped). Internal statuses (Contacted, Fraud, Fraud Review) get neutral labels.
	private static $STATUS = array(
		1  => array('Order placed', 1),
		16 => array('Confirmed', 2),
		2  => array('Being prepared', 2),
		15 => array('Ready to ship', 2),
		17 => array('Under review', 2),
		18 => array('Under review', 2),
		9  => array('Being prepared', 2),
		3  => array('On the way', 3),
		5  => array('Delivered', 4),
		14 => array('Collected from store', 4),
		7  => array('Cancelled', 0),
		8  => array('Cancelled', 0),
		10 => array('Payment failed', 0),
		11 => array('Refunded', 0),
		12 => array('Cancelled', 0),
		13 => array('Cancelled', 0)
	);

	private static $MAX_FAILED = 20;      // failed lookups allowed per IP (mobile networks share IPs, so not lower)...
	private static $WINDOW = 1800;        // ...within 30 minutes

	public function index() {
		$this->document->setTitle('Track your order');

		$data['breadcrumbs'] = array(
			array('text' => $this->language->get('text_home'), 'href' => $this->url->link('common/home')),
			array('text' => 'Track order', 'href' => $this->url->link('information/track'))
		);

		$data['action'] = $this->url->link('information/track');
		$data['order_id'] = isset($this->request->get['order_id']) ? (int)$this->request->get['order_id'] : '';
		$data['telephone'] = '';
		$data['error'] = '';
		$data['order'] = array();
		$data['store_phone'] = $this->config->get('config_telephone');
		$data['contact'] = $this->url->link('information/contact');
		$data['continue'] = $this->url->link('common/home');

		if ($this->request->server['REQUEST_METHOD'] == 'POST') {
			$order_id = (int)preg_replace('/\D+/', '', isset($this->request->post['order_id']) ? (string)$this->request->post['order_id'] : '');
			$raw_phone = isset($this->request->post['telephone']) ? trim((string)$this->request->post['telephone']) : '';
			$phone = self::normalizePhone($raw_phone);

			$data['order_id'] = $order_id ? $order_id : '';
			$data['telephone'] = utf8_substr($raw_phone, 0, 32);

			$now = time();
			// counted per IP in the cache, not the session: a script that drops its cookie gets a new session every time
			$failed_key = 'track_failed.' . md5($this->request->server['REMOTE_ADDR']);
			$failed = array_filter((array)$this->cache->get($failed_key), function ($t) use ($now) {
				return $t > $now - self::$WINDOW;
			});

			if (count($failed) >= self::$MAX_FAILED) {
				$data['error'] = 'Too many attempts. Please wait a few minutes, or call us for help.';
			} elseif (!$order_id || utf8_strlen($phone) < 6) {
				$data['error'] = 'Enter your order number and the phone number you used at checkout.';
			} else {
				$data['order'] = $this->lookup($order_id, $phone);

				if (!$data['order']) {
					$failed[] = $now;
					$data['error'] = 'We couldn\'t find an order with that number and phone number. Please check both and try again.';
				}
			}

			$this->cache->set($failed_key, array_values($failed));
		}

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('information/track', $data));
	}

	// same normalisation as the checkout: +880 1712-345678 -> 01712345678
	private static function normalizePhone($phone) {
		$digits = preg_replace('/\D+/', '', (string)$phone);

		if (strpos($digits, '880') === 0) {
			$digits = '0' . substr($digits, 3);
		}

		return $digits;
	}

	private function lookup($order_id, $phone) {
		$query = $this->db->query("SELECT order_id, firstname, telephone, shipping_method, payment_method, shipping_city, shipping_zone, payment_city, payment_zone, total, currency_code, currency_value, order_status_id, date_added FROM `" . DB_PREFIX . "order` WHERE order_id = '" . (int)$order_id . "' AND store_id = '" . (int)$this->config->get('config_store_id') . "' AND order_status_id > '0'");

		if (!$query->num_rows || self::normalizePhone($query->row['telephone']) !== $phone) {
			return array();
		}

		$order = $query->row;
		$status = $this->status($order['order_status_id']);

		$updates = array();
		$history = $this->db->query("SELECT order_status_id, comment, notify, date_added FROM `" . DB_PREFIX . "order_history` WHERE order_id = '" . (int)$order_id . "' ORDER BY date_added ASC, order_history_id ASC");

		foreach ($history->rows as $row) {
			$label = $this->status($row['order_status_id']);
			$comment = $row['notify'] ? trim($row['comment']) : ''; // only notes the store chose to share with the customer
			$last = end($updates);

			if ($last && $last['label'] == $label['label'] && !$comment) {
				continue; // same customer-facing status again
			}

			$updates[] = array(
				'label'   => $label['label'],
				'date'    => date('j M Y, g:i a', strtotime($row['date_added'])),
				'comment' => $comment
			);
		}

		if (!$updates) {
			$updates[] = array('label' => $status['label'], 'date' => date('j M Y, g:i a', strtotime($order['date_added'])), 'comment' => '');
		}

		$products = $this->db->query("SELECT name, quantity FROM `" . DB_PREFIX . "order_product` WHERE order_id = '" . (int)$order_id . "'")->rows;

		$area = array();

		foreach (array($order['shipping_city'] ?: $order['payment_city'], $order['shipping_zone'] ?: $order['payment_zone']) as $part) {
			if (trim($part) !== '' && !in_array(trim($part), $area)) {
				$area[] = trim($part);
			}
		}

		return array(
			'order_id'        => $order['order_id'],
			'firstname'       => $order['firstname'],
			'date'            => date('j M Y', strtotime($order['date_added'])),
			'status'          => $status['label'],
			'step'            => $status['step'],
			'shipping_method' => $order['shipping_method'],
			'payment_method'  => $order['payment_method'],
			'area'            => implode(', ', $area),
			'total'           => $this->currency->format($order['total'], $order['currency_code'], $order['currency_value']),
			'products'        => $products,
			'updates'         => array_reverse($updates) // newest first
		);
	}

	private function status($order_status_id) {
		if (isset(self::$STATUS[$order_status_id])) {
			return array('label' => self::$STATUS[$order_status_id][0], 'step' => self::$STATUS[$order_status_id][1]);
		}

		// a status added later in admin: show its name, no progress bar
		$query = $this->db->query("SELECT name FROM `" . DB_PREFIX . "order_status` WHERE order_status_id = '" . (int)$order_status_id . "' AND language_id = '" . (int)$this->config->get('config_language_id') . "'");

		return array('label' => $query->num_rows ? $query->row['name'] : 'Processing', 'step' => -1);
	}
}
