<?php
// Admin "Add / Edit Order" page: custom items, line discounts and the special discount for the order being built.
// Kept in the API session; applied by api/order add/edit and shown by api/cart/products (see model/checkout/pos.php).
class ControllerApiPos extends Controller {
	public function index() {
		$this->load->language('api/cart');

		$json = array();

		if (!isset($this->session->data['api_id'])) {
			$json['error'] = $this->language->get('error_permission');
		} else {
			$post = $this->request->post;

			$pos = array(
				'items'         => isset($post['items']) && is_array($post['items']) ? array_values($post['items']) : array(),
				'line_discount' => isset($post['line_discount']) && is_array($post['line_discount']) ? $post['line_discount'] : array(),
				'special_type'  => isset($post['special_type']) ? $post['special_type'] : 'amount',
				'special_value' => isset($post['special_value']) ? $post['special_value'] : 0
			);

			$this->session->data['pos'] = $pos;

			// keep only what passes the model's checks, and send the cleaned values back
			$this->load->model('checkout/pos');

			$this->session->data['pos'] = $this->model_checkout_pos->get();

			$json['success'] = true;
			$json['pos'] = $this->session->data['pos'];
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
