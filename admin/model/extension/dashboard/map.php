<?php
class ModelExtensionDashboardMap extends Model {
	public function getTotalOrdersByCountry() {
		$implode = array();
		
		if (is_array($this->config->get('config_complete_status'))) {
			foreach ($this->config->get('config_complete_status') as $order_status_id) {
				$implode[] = (int)$order_status_id;
			}
		}
		
		if ($implode) {
			$query = $this->db->query("SELECT COUNT(*) AS total, SUM(o.total) AS amount, c.iso_code_2 FROM `" . DB_PREFIX . "order` o LEFT JOIN `" . DB_PREFIX . "country` c ON (o.payment_country_id = c.country_id) WHERE o.order_status_id IN('" . (int)implode(',', $implode) . "') GROUP BY o.payment_country_id");

			return $query->rows;
		} else {
			return array();
		}
	}

	// Orders and order value per Bangladesh division (shipping zone) between $from and $to (Y-m-d, inclusive).
	public function getOrdersByDivision($from, $to) {
		$query = $this->db->query("SELECT z.name, COUNT(o.order_id) AS total, COALESCE(SUM(o.total), 0) AS amount FROM `" . DB_PREFIX . "zone` z JOIN `" . DB_PREFIX . "country` c ON (c.country_id = z.country_id AND c.iso_code_2 = 'BD') LEFT JOIN `" . DB_PREFIX . "order` o ON (o.shipping_zone_id = z.zone_id AND o.order_status_id > '0' AND DATE(o.date_added) >= '" . $this->db->escape($from) . "' AND DATE(o.date_added) <= '" . $this->db->escape($to) . "') GROUP BY z.zone_id, z.name");

		return $query->rows;
	}
}
