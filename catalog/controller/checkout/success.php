<?php
class ControllerCheckoutSuccess extends Controller {
	public function index() {
		$this->load->language('checkout/success');

		// the order this visitor just placed: kept in the session (never read from the URL) so a refresh
		// still shows it and nobody can open someone else's order here
		$order_id = 0;

		if (isset($this->session->data['order_id'])) {
			$order_id = (int)$this->session->data['order_id'];
			$this->session->data['bx_last_order_id'] = $order_id;

			$this->cart->clear();

			unset($this->session->data['shipping_method']);
			unset($this->session->data['shipping_methods']);
			unset($this->session->data['payment_method']);
			unset($this->session->data['payment_methods']);
			unset($this->session->data['guest']);
			unset($this->session->data['comment']);
			unset($this->session->data['order_id']);
			unset($this->session->data['coupon']);
			unset($this->session->data['reward']);
			unset($this->session->data['voucher']);
			unset($this->session->data['vouchers']);
			unset($this->session->data['totals']);
		}

		$this->document->setTitle($this->language->get('heading_title'));

		// set explicitly: language strings from modules loaded later (e.g. register) would otherwise win
		$data['heading_title'] = $this->language->get('heading_title');

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/home')
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_basket'),
			'href' => $this->url->link('checkout/cart')
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_checkout'),
			'href' => $this->url->link('checkout/checkout', '', true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_success'),
			'href' => $this->url->link('checkout/success')
		);

		if ($this->customer->isLogged()) {
			$data['text_message'] = sprintf($this->language->get('text_customer'), $this->url->link('account/account', '', true), $this->url->link('account/order', '', true), $this->url->link('account/download', '', true), $this->url->link('information/contact'));
		} else {
			$data['text_message'] = sprintf($this->language->get('text_guest'), $this->url->link('information/contact'));
		}

		$data['continue'] = $this->url->link('common/home');

		if (!$order_id && isset($this->session->data['bx_last_order_id'])) {
			$order_id = (int)$this->session->data['bx_last_order_id'];
		}

		$data['bx_order'] = $order_id ? $this->getConfirmation($order_id) : array();

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('common/success', $data));
	}

	// Details for the order confirmation layout in common/success.twig. Empty if the order is missing or was never confirmed.
	private function getConfirmation($order_id) {
		$this->load->model('checkout/order');
		$this->load->model('catalog/product');
		$this->load->model('tool/image');

		$order = $this->model_checkout_order->getOrder($order_id);

		if (!$order || !$order['order_status_id']) {
			return array();
		}

		$money = function ($value) use ($order) {
			return $this->currency->format($value, $order['currency_code'], $order['currency_value']);
		};

		$status_query = $this->db->query("SELECT name FROM `" . DB_PREFIX . "order_status` WHERE order_status_id = '" . (int)$order['order_status_id'] . "' AND language_id = '" . (int)$this->config->get('config_language_id') . "'");

		// Say "Payment confirmed" only when an online payment has moved the order past the store's new-order status.
		// Cash on delivery, bank transfer and cheque are never paid at this point.
		$offline = array('cod', 'bank_transfer', 'cheque');
		$confirmed_statuses = array_merge((array)$this->config->get('config_processing_status'), (array)$this->config->get('config_complete_status'));

		if ($order['payment_code'] == 'cod') {
			$payment_state = 'cod';
		} elseif ($order['payment_code'] == 'free_checkout' || (float)$order['total'] <= 0) {
			$payment_state = 'free';
		} elseif (!in_array($order['payment_code'], $offline) && in_array($order['order_status_id'], $confirmed_statuses) && $order['order_status_id'] != $this->config->get('config_order_status_id')) {
			$payment_state = 'paid';
		} else {
			$payment_state = 'pending';
		}

		$products = array();

		foreach ($this->model_checkout_order->getOrderProducts($order_id) as $product) {
			$options = array();

			foreach ($this->model_checkout_order->getOrderOptions($order_id, $product['order_product_id']) as $option) {
				$options[] = array('name' => $option['name'], 'value' => $option['value']);
			}

			$product_info = $this->model_catalog_product->getProduct($product['product_id']);
			$image = ($product_info && $product_info['image']) ? $this->model_tool_image->resize($product_info['image'], 120, 120) : '';

			$products[] = array(
				'name'     => $product['name'],
				'quantity' => $product['quantity'],
				'options'  => $options,
				'image'    => $image,
				'total'    => $money($product['total'] + ($this->config->get('config_tax') ? $product['tax'] * $product['quantity'] : 0))
			);
		}

		$totals = array();

		foreach ($this->model_checkout_order->getOrderTotals($order_id) as $total) {
			$totals[] = array('title' => $total['title'], 'text' => $money($total['value']), 'code' => $total['code']);
		}

		$address = array();

		foreach (array('shipping_address_1', 'shipping_address_2', 'shipping_city', 'shipping_zone', 'shipping_country') as $key) {
			if (trim($order[$key]) !== '') {
				$address[] = trim($order[$key]);
			}
		}

		if (!$address) { // no shipping address (e.g. downloads only): use the payment one
			foreach (array('payment_address_1', 'payment_address_2', 'payment_city', 'payment_zone', 'payment_country') as $key) {
				if (trim($order[$key]) !== '') {
					$address[] = trim($order[$key]);
				}
			}
		}

		return array(
			'order_id'        => $order['order_id'],
			'date'            => date('j M Y, g:i a', strtotime($order['date_added'])),
			'firstname'       => $order['firstname'],
			'name'            => trim($order['firstname'] . ' ' . $order['lastname']),
			'email'           => $order['email'],
			'telephone'       => $order['telephone'],
			'address'         => implode(', ', $address),
			'shipping_method' => $order['shipping_method'],
			'payment_method'  => $order['payment_method'],
			'payment_state'   => $payment_state,
			'status'          => $status_query->num_rows ? $status_query->row['name'] : '',
			'total'           => $money($order['total']),
			'products'        => $products,
			'totals'          => $totals,
			'store_phone'     => $this->config->get('config_telephone'),
			'order_link'      => $this->customer->isLogged() ? $this->url->link('account/order/info', 'order_id=' . $order['order_id'], true) : '',
			'contact'         => $this->url->link('information/contact')
		);
	}
}