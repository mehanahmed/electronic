<?php
class ModelDesignSeoUrl extends Model {
	public function addSeoUrl($data) {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "seo_url` SET store_id = '" . (int)$data['store_id'] . "', language_id = '" . (int)$data['language_id'] . "', query = '" . $this->db->escape($data['query']) . "', keyword = '" . $this->db->escape($data['keyword']) . "'");
	}

	public function editSeoUrl($seo_url_id, $data) {
		$this->db->query("UPDATE `" . DB_PREFIX . "seo_url` SET store_id = '" . (int)$data['store_id'] . "', language_id = '" . (int)$data['language_id'] . "', query = '" . $this->db->escape($data['query']) . "', keyword = '" . $this->db->escape($data['keyword']) . "' WHERE seo_url_id = '" . (int)$seo_url_id . "'");
	}

	public function deleteSeoUrl($seo_url_id) {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "seo_url` WHERE seo_url_id = '" . (int)$seo_url_id . "'");
	}
	
	public function getSeoUrl($seo_url_id) {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "seo_url` WHERE seo_url_id = '" . (int)$seo_url_id . "'");

		return $query->row;
	}

	public function getSeoUrls($data = array()) {
		$sql = "SELECT *, (SELECT `name` FROM `" . DB_PREFIX . "store` s WHERE s.store_id = su.store_id) AS store, (SELECT `name` FROM `" . DB_PREFIX . "language` l WHERE l.language_id = su.language_id) AS language FROM `" . DB_PREFIX . "seo_url` su";

		$implode = array();

		if (!empty($data['filter_query'])) {
			$implode[] = "`query` LIKE '" . $this->db->escape($data['filter_query']) . "'";
		}
		
		if (!empty($data['filter_keyword'])) {
			$implode[] = "(`keyword` LIKE '%" . $this->db->escape($data['filter_keyword']) . "%' OR `query` LIKE '%" . $this->db->escape($data['filter_keyword']) . "%')";

			if (!empty($data['filter_ids'])) {
				// or the page's own name matched (ids worked out by the controller)
				$implode[count($implode) - 1] = "(" . $implode[count($implode) - 1] . " OR `query` IN ('" . implode("','", array_map(array($this->db, 'escape'), $data['filter_ids'])) . "'))";
			}
		}

		if (!empty($data['filter_type'])) {
			$implode[] = $this->typeFilter($data['filter_type']);
		}
		
		if (isset($data['filter_store_id']) && $data['filter_store_id'] !== '') {
			$implode[] = "`store_id` = '" . (int)$data['filter_store_id'] . "'";
		}
				
		if (!empty($data['filter_language_id']) && $data['filter_language_id'] !== '') {
			$implode[] = "`language_id` = '" . (int)$data['filter_language_id'] . "'";
		}
		
		if ($implode) {
			$sql .= " WHERE " . implode(" AND ", $implode);
		}	
		
		$sort_data = array(
			'query',
			'keyword',
			'language_id',
			'store_id'
		);

		if (isset($data['sort']) && in_array($data['sort'], $sort_data)) {
			$sql .= " ORDER BY " . $data['sort'];
		} else {
			$sql .= " ORDER BY query";
		}

		if (isset($data['order']) && ($data['order'] == 'DESC')) {
			$sql .= " DESC";
		} else {
			$sql .= " ASC";
		}

		if (isset($data['start']) || isset($data['limit'])) {
			if ($data['start'] < 0) {
				$data['start'] = 0;
			}

			if ($data['limit'] < 1) {
				$data['limit'] = 20;
			}

			$sql .= " LIMIT " . (int)$data['start'] . "," . (int)$data['limit'];
		}

		$query = $this->db->query($sql);

		return $query->rows;
	}

	public function getTotalSeoUrls($data = array()) {
		$sql = "SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "seo_url`";
		
		$implode = array();

		if (!empty($data['filter_query'])) {
			$implode[] = "query LIKE '" . $this->db->escape($data['filter_query']) . "'";
		}
		
		if (!empty($data['filter_keyword'])) {
			$implode[] = "(keyword LIKE '%" . $this->db->escape($data['filter_keyword']) . "%' OR query LIKE '%" . $this->db->escape($data['filter_keyword']) . "%')";

			if (!empty($data['filter_ids'])) {
				$implode[count($implode) - 1] = "(" . $implode[count($implode) - 1] . " OR query IN ('" . implode("','", array_map(array($this->db, 'escape'), $data['filter_ids'])) . "'))";
			}
		}

		if (!empty($data['filter_type'])) {
			$implode[] = $this->typeFilter($data['filter_type']);
		}
		
		if (isset($data['filter_store_id']) && $data['filter_store_id'] !== '') {
			$implode[] = "store_id = '" . (int)$data['filter_store_id'] . "'";
		}
				
		if (!empty($data['filter_language_id']) && $data['filter_language_id'] !== '') {
			$implode[] = "language_id = '" . (int)$data['filter_language_id'] . "'";
		}
		
		if ($implode) {
			$sql .= " WHERE " . implode(" AND ", $implode);
		}		
		
		$query = $this->db->query($sql);

		return $query->row['total'];
	}
	
	public function getSeoUrlsByKeyword($keyword) {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "seo_url` WHERE keyword = '" . $this->db->escape($keyword) . "'");

		return $query->rows;
	}	
	
	public function getSeoUrlsByQuery($query_string) {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "seo_url` WHERE `query` = '" . $this->db->escape($query_string) . "'");

		return $query->rows;
	}	

	// product / category / manufacturer / information pages by their query prefix; "other" is everything else
	public static $types = array('product' => 'product_id', 'category' => 'category_id', 'manufacturer' => 'manufacturer_id', 'information' => 'information_id', 'landing' => 'landing_page_id');

	// where each type keeps its name: table, name column, whether it has a language_id
	private static $names = array(
		'product'      => array('product_description', 'name', true),
		'category'     => array('category_description', 'name', true),
		'manufacturer' => array('manufacturer', 'name', false),
		'information'  => array('information_description', 'title', true),
		'landing'      => array('landing_page', 'name', false)
	);

	private function typeFilter($type) {
		if (isset(self::$types[$type])) {
			return "`query` LIKE '" . self::$types[$type] . "=%'";
		}

		return "`query` NOT REGEXP '^(" . implode('|', self::$types) . ")='";
	}

	// type of one query string, e.g. 'product_id=42' => 'product'
	public static function typeOf($query) {
		$type = array_search(strstr($query, '=', true), self::$types);

		return $type ? $type : 'other';
	}

	// page names for a list of query strings: array('product_id=42' => 'iPhone 17', ...)
	public function getPageNames($queries, $language_id) {
		$ids = array();

		foreach ($queries as $query) {
			$type = self::typeOf($query);

			if ($type != 'other') {
				$ids[$type][] = (int)substr(strstr($query, '='), 1);
			}
		}

		$names = array();

		foreach ($ids as $type => $list) {
			list($table, $column, $has_language) = self::$names[$type];
			$key = self::$types[$type];

			$rows = $this->db->query("SELECT `" . $key . "` AS id, `" . $column . "` AS name FROM `" . DB_PREFIX . $table . "` WHERE `" . $key . "` IN (" . implode(',', array_unique($list)) . ")" . ($has_language ? " AND language_id = '" . (int)$language_id . "'" : ""))->rows;

			foreach ($rows as $row) {
				$names[$key . '=' . $row['id']] = $row['name']; // stored HTML-escaped, printed as is (OpenCart twig does not autoescape)
			}
		}

		return $names;
	}

	// query strings of pages whose name contains $name (for the search box); capped so the IN () list stays small
	public function getQueriesByPageName($name, $language_id, $limit = 500) {
		$queries = array();

		foreach (self::$names as $type => $info) {
			list($table, $column, $has_language) = $info;
			$key = self::$types[$type];

			$rows = $this->db->query("SELECT `" . $key . "` AS id FROM `" . DB_PREFIX . $table . "` WHERE `" . $column . "` LIKE '%" . $this->db->escape($name) . "%'" . ($has_language ? " AND language_id = '" . (int)$language_id . "'" : "") . " LIMIT " . (int)$limit)->rows;

			foreach ($rows as $row) {
				$queries[] = $key . '=' . $row['id'];
			}
		}

		return array_slice($queries, 0, $limit);
	}

	// rows per page type, for the tabs above the list
	public function getTypeCounts() {
		$query = $this->db->query("SELECT SUBSTRING_INDEX(`query`, '=', 1) AS `key`, COUNT(*) AS total FROM `" . DB_PREFIX . "seo_url` GROUP BY `key`");

		$counts = array('all' => 0, 'product' => 0, 'category' => 0, 'manufacturer' => 0, 'information' => 0, 'landing' => 0, 'other' => 0);

		foreach ($query->rows as $row) {
			$type = array_search($row['key'], self::$types);

			$counts[$type ? $type : 'other'] += $row['total'];
			$counts['all'] += $row['total'];
		}

		return $counts;
	}
}
