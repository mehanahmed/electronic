<?php
// Admin "Add / Edit Order" page extras (admin/view/template/sale/order_form.twig), applied inside the order API
// (catalog/controller/api/order.php, api/cart.php) so totals are right before the order and its history events are saved:
//   - custom items: lines that are not catalog products (saved as order products with product_id 0)
//   - a discount per cart line, in money
//   - a special discount on the whole order, in money or percent
// The page sends them to api/pos, which keeps them in the API session ($this->session->data['pos']).
class ModelCheckoutPos extends Model {
	// a cart line is identified by its product and chosen options, so discounts survive reloading the cart on Edit Order
	public function lineKey($product) {
		$parts = array();

		foreach ($product['option'] as $option) {
			$parts[] = (int)$option['product_option_id'] . '=' . ($option['product_option_value_id'] ? (int)$option['product_option_value_id'] : md5($option['value']));
		}

		sort($parts);

		return (int)$product['product_id'] . ':' . implode(';', $parts);
	}

	// session data, re-checked: numbers are never negative and every text is short
	public function get() {
		$pos = isset($this->session->data['pos']) && is_array($this->session->data['pos']) ? $this->session->data['pos'] : array();

		$data = array('items' => array(), 'line_discount' => array(), 'special_type' => 'amount', 'special_value' => 0);

		if (!empty($pos['items']) && is_array($pos['items'])) {
			foreach ($pos['items'] as $item) {
				$name = isset($item['name']) ? trim((string)$item['name']) : '';
				$quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;
				$price = isset($item['price']) ? (float)$item['price'] : 0;

				if ($name !== '' && utf8_strlen($name) <= 255 && $quantity > 0 && $price >= 0) {
					$data['items'][] = array(
						'name'     => $name,
						'quantity' => $quantity,
						'price'    => round($price, 2),
						'discount' => isset($item['discount']) ? max(0, round((float)$item['discount'], 2)) : 0
					);
				}
			}
		}

		if (!empty($pos['line_discount']) && is_array($pos['line_discount'])) {
			foreach ($pos['line_discount'] as $key => $amount) {
				if (preg_match('/^\d+:[0-9a-f=;]*$/', $key) && (float)$amount > 0) {
					$data['line_discount'][$key] = round((float)$amount, 2);
				}
			}
		}

		if (isset($pos['special_type']) && $pos['special_type'] == 'percent') {
			$data['special_type'] = 'percent';
		}

		if (isset($pos['special_value'])) {
			$data['special_value'] = max(0, round((float)$pos['special_value'], 2));
		}

		return $data;
	}

	public function hasItems() {
		$pos = $this->get();

		return !empty($pos['items']);
	}

	// custom items as order products (product_id 0, no options, no stock)
	public function orderProducts() {
		$products = array();

		foreach ($this->get()['items'] as $item) {
			$products[] = array(
				'product_id' => 0,
				'name'       => $item['name'],
				'model'      => 'Custom item',
				'option'     => array(),
				'download'   => array(),
				'quantity'   => $item['quantity'],
				'subtract'   => 0,
				'price'      => $item['price'],
				'total'      => $item['price'] * $item['quantity'],
				'tax'        => 0,
				'reward'     => 0
			);
		}

		return $products;
	}

	// what the page shows and what gets saved: per line discount (capped at the line total), special discount (capped at what is left)
	public function summary() {
		$pos = $this->get();

		$custom = 0;
		$line = 0;

		foreach ($pos['items'] as $item) {
			$amount = $item['price'] * $item['quantity'];

			$custom += $amount;
			$line += min($item['discount'], $amount);
		}

		foreach ($this->cart->getProducts() as $product) {
			$key = $this->lineKey($product);

			if (isset($pos['line_discount'][$key])) {
				$line += min($pos['line_discount'][$key], $product['total']);
			}
		}

		$base = max(0, $this->cart->getSubTotal() + $custom - $line);

		$special = $pos['special_type'] == 'percent' ? $base * min(100, $pos['special_value']) / 100 : $pos['special_value'];
		$special = round(min($special, $base), 2);

		return array('custom' => round($custom, 2), 'line' => round($line, 2), 'special' => $special, 'pos' => $pos);
	}

	// adds custom items to Sub-Total, a "Discount" line after it, and corrects Total (call after the total extensions ran).
	// Takes the same $total_data array the total extensions get ('totals' and 'total' are references): models are called
	// through a proxy that drops reference parameters, so plain &$totals, &$total would change copies only.
	public function adjustTotals($total_data) {
		$totals = $total_data['totals'];
		$summary = $this->summary();
		// never below a zero total: summary() caps against the sub-total only, but a coupon or voucher may already be off
		$discount = round(min($summary['line'] + $summary['special'], max(0, $total_data['total'] + $summary['custom'])), 2);

		if (!$summary['custom'] && !$discount) {
			return;
		}

		$result = array();

		foreach ($totals as $row) {
			if ($row['code'] == 'sub_total') {
				$row['value'] += $summary['custom'];
			}

			if ($row['code'] == 'total') {
				$row['value'] += $summary['custom'] - $discount;
			}

			$result[] = $row;

			if ($row['code'] == 'sub_total' && $discount > 0) {
				$title = 'Discount';

				if ($summary['special'] > 0 && $summary['pos']['special_type'] == 'percent') {
					$title .= ' (' . (float)$summary['pos']['special_value'] . '% special)';
				}

				$result[] = array(
					'code'       => 'pos_discount',
					'title'      => $title,
					'value'      => -$discount,
					'sort_order' => $row['sort_order'] + 1 // invoices list totals by sort order: right after Sub-Total
				);
			}
		}

		$total_data['totals'] = $result;
		$total_data['total'] += $summary['custom'] - $discount;
	}

	// saved per order so Edit Order can show the same line and special discounts again
	public function save($order_id) {
		$this->install();

		$pos = $this->get();

		if (!$pos['items'] && !$pos['line_discount'] && !$pos['special_value']) {
			$this->db->query("DELETE FROM `" . DB_PREFIX . "order_pos` WHERE order_id = '" . (int)$order_id . "'");

			return;
		}

		$this->db->query("REPLACE INTO `" . DB_PREFIX . "order_pos` SET order_id = '" . (int)$order_id . "', data = '" . $this->db->escape(json_encode($pos)) . "', date_modified = NOW()");
	}

	public function delete($order_id) {
		$this->install();

		$this->db->query("DELETE FROM `" . DB_PREFIX . "order_pos` WHERE order_id = '" . (int)$order_id . "'");
	}

	public function clear() {
		unset($this->session->data['pos']);
	}

	// one small table, created on first use, so no migration step is needed when deploying
	public function install() {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "order_pos` (`order_id` INT(11) NOT NULL, `data` TEXT NOT NULL, `date_modified` DATETIME NOT NULL, PRIMARY KEY (`order_id`)) ENGINE=MyISAM DEFAULT CHARSET=utf8");
	}
}
