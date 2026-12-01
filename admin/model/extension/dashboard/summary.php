<?php
// Totals for the dashboard summary cards over a date range (common/dashboard/summary).
class ModelExtensionDashboardSummary extends Model {
	// $from / $to: 'Y-m-d' strings, or null for no bound (all time)
	public function getTotals($from = null, $to = null) {
		$order_where = "order_status_id > '0'" . $this->range('date_added', $from, $to);
		$customer_where = "1" . $this->range('date_added', $from, $to);

		// sales and revenue count only orders in the store's "complete" statuses, like the Revenue Analytics chart
		$complete = array();

		foreach ((array)$this->config->get('config_complete_status') as $order_status_id) {
			$complete[] = (int)$order_status_id;
		}

		$complete_where = "order_status_id IN(" . ($complete ? implode(",", $complete) : "0") . ")" . $this->range('date_added', $from, $to);

		$order = $this->db->query("SELECT COUNT(*) AS orders FROM `" . DB_PREFIX . "order` WHERE " . $order_where);
		$sale = $this->db->query("SELECT COUNT(*) AS sales, COALESCE(SUM(total), 0) AS revenue FROM `" . DB_PREFIX . "order` WHERE " . $complete_where);
		$customer = $this->db->query("SELECT COUNT(*) AS customers FROM `" . DB_PREFIX . "customer` WHERE " . $customer_where);
		$product = $this->db->query("SELECT COUNT(*) AS products FROM `" . DB_PREFIX . "product` WHERE 1" . $this->range('date_added', $from, $to));

		return array(
			'sales'    => (int)$sale->row['sales'],
			'revenue'  => (float)$sale->row['revenue'],
			'order'    => (int)$order->row['orders'],
			'customer' => (int)$customer->row['customers'],
			'product'  => (int)$product->row['products']
		);
	}

	// best sellers by units between $from and $to (Y-m-d), all orders with a status
	public function getTopProducts($from, $to, $limit = 5) {
		$query = $this->db->query("SELECT op.product_id, op.name, p.image, SUM(op.quantity) AS quantity, SUM(op.total + op.tax * op.quantity) AS revenue FROM `" . DB_PREFIX . "order_product` op JOIN `" . DB_PREFIX . "order` o ON (o.order_id = op.order_id) LEFT JOIN `" . DB_PREFIX . "product` p ON (p.product_id = op.product_id) WHERE o.order_status_id > '0'" . $this->range('o.date_added', $from, $to) . " GROUP BY op.product_id, op.name, p.image ORDER BY quantity DESC, revenue DESC LIMIT " . (int)$limit);

		return $query->rows;
	}

	// enabled products at or below $threshold in stock, emptiest first
	public function getLowStock($threshold = 5, $limit = 6) {
		$query = $this->db->query("SELECT p.product_id, pd.name, p.image, p.quantity FROM `" . DB_PREFIX . "product` p LEFT JOIN `" . DB_PREFIX . "product_description` pd ON (pd.product_id = p.product_id AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "') WHERE p.status = '1' AND p.quantity <= '" . (int)$threshold . "' ORDER BY p.quantity ASC, pd.name ASC LIMIT " . (int)$limit);

		return $query->rows;
	}

	public function getTotalLowStock($threshold = 5) {
		$query = $this->db->query("SELECT COUNT(*) AS total, SUM(quantity <= '0') AS out_of_stock FROM `" . DB_PREFIX . "product` WHERE status = '1' AND quantity <= '" . (int)$threshold . "'");

		return array('total' => (int)$query->row['total'], 'out' => (int)$query->row['out_of_stock']);
	}

	private function range($column, $from, $to) {
		$sql = '';

		if ($from) {
			$sql .= " AND DATE(" . $column . ") >= '" . $this->db->escape($from) . "'";
		}

		if ($to) {
			$sql .= " AND DATE(" . $column . ") <= '" . $this->db->escape($to) . "'";
		}

		return $sql;
	}
}
