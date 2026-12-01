<?php
// Landing pages (Design › Landing Pages): one row per page = template + product + the admin's edits.
// Templates are files in system/landing_templates; the store draws pages with catalog/controller/information/landing.php.
// shortcut: default store only (SEO keyword saved for store 0 in the store's language); add stores here if a second store opens
class ModelDesignLandingPage extends Model {
	public function install() {
		// the earlier, simpler landing page builder left a table with other columns: keep it aside (renamed), start fresh
		if ($this->db->query("SHOW TABLES LIKE '" . $this->db->escape(DB_PREFIX . 'landing_page') . "'")->num_rows && !$this->db->query("SHOW COLUMNS FROM `" . DB_PREFIX . "landing_page` LIKE 'template'")->num_rows) {
			$this->db->query("RENAME TABLE `" . DB_PREFIX . "landing_page` TO `" . DB_PREFIX . "landing_page_old_" . date('Ymd_His') . "`");
		}

		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "landing_page` (
			`landing_page_id` INT(11) NOT NULL AUTO_INCREMENT,
			`name` VARCHAR(128) NOT NULL,
			`template` VARCHAR(64) NOT NULL,
			`product_id` INT(11) NOT NULL DEFAULT '0',
			`content` MEDIUMTEXT NOT NULL,
			`meta_title` VARCHAR(255) NOT NULL DEFAULT '',
			`meta_description` TEXT NOT NULL,
			`status` TINYINT(1) NOT NULL DEFAULT '1',
			`orders` INT(11) NOT NULL DEFAULT '0',
			`date_added` DATETIME NOT NULL,
			`date_modified` DATETIME NOT NULL,
			PRIMARY KEY (`landing_page_id`)
		) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
	}

	// templates: code => name, from system/landing_templates
	public function getTemplates() {
		$templates = array();

		foreach (glob(DIR_SYSTEM . 'landing_templates/*.json') as $file) {
			$data = json_decode(file_get_contents($file), true);
			$name = isset($data['name']) ? (string)$data['name'] : basename($file, '.json');

			// the name can come from an imported file's title: print-safe, whether it was stored encoded or raw
			$templates[basename($file, '.json')] = htmlspecialchars(html_entity_decode($name, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');
		}

		asort($templates);

		return $templates;
	}

	// template code => how many landing pages use it
	public function getTemplateUsage() {
		$usage = array();

		foreach ($this->db->query("SELECT template, COUNT(*) AS total FROM `" . DB_PREFIX . "landing_page` GROUP BY template")->rows as $row) {
			$usage[$row['template']] = (int)$row['total'];
		}

		return $usage;
	}

	public function getTemplate($code) {
		$file = DIR_SYSTEM . 'landing_templates/' . preg_replace('/[^a-z0-9-]/', '', (string)$code) . '.json';

		return is_file($file) ? (json_decode(file_get_contents($file), true) ?: array()) : array();
	}

	public function addLandingPage($data) {
		$this->db->query("INSERT INTO `" . DB_PREFIX . "landing_page` SET " . $this->fields($data) . ", date_added = NOW(), date_modified = NOW()");

		$landing_page_id = $this->db->getLastId();

		$this->saveKeyword($landing_page_id, $data['keyword']);

		return $landing_page_id;
	}

	public function editLandingPage($landing_page_id, $data) {
		$this->db->query("UPDATE `" . DB_PREFIX . "landing_page` SET " . $this->fields($data) . ", date_modified = NOW() WHERE landing_page_id = '" . (int)$landing_page_id . "'");

		$this->saveKeyword($landing_page_id, $data['keyword']);
	}

	public function deleteLandingPage($landing_page_id) {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "landing_page` WHERE landing_page_id = '" . (int)$landing_page_id . "'");
		$this->db->query("DELETE FROM `" . DB_PREFIX . "seo_url` WHERE `query` = 'landing_page_id=" . (int)$landing_page_id . "'");
	}

	public function getLandingPage($landing_page_id) {
		$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "landing_page` WHERE landing_page_id = '" . (int)$landing_page_id . "'");

		if ($query->row) {
			$content = json_decode($query->row['content'], true);
			$query->row['content'] = is_array($content) ? $content : array();
			$query->row['keyword'] = $this->getKeyword($landing_page_id);
		}

		return $query->row;
	}

	public function getLandingPages($start, $limit) {
		$query = $this->db->query("SELECT lp.*, pd.name AS product_name, (SELECT keyword FROM `" . DB_PREFIX . "seo_url` su WHERE su.`query` = CONCAT('landing_page_id=', lp.landing_page_id) AND su.store_id = '0' LIMIT 1) AS keyword FROM `" . DB_PREFIX . "landing_page` lp LEFT JOIN `" . DB_PREFIX . "product_description` pd ON (pd.product_id = lp.product_id AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "') ORDER BY lp.date_modified DESC LIMIT " . max(0, (int)$start) . "," . max(1, (int)$limit));

		return $query->rows;
	}

	public function getTotalLandingPages() {
		return (int)$this->db->query("SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "landing_page`")->row['total'];
	}

	public function getKeyword($landing_page_id) {
		$query = $this->db->query("SELECT keyword FROM `" . DB_PREFIX . "seo_url` WHERE `query` = 'landing_page_id=" . (int)$landing_page_id . "' AND store_id = '0' LIMIT 1");

		return $query->num_rows ? $query->row['keyword'] : '';
	}

	private function fields($data) {
		return "name = '" . $this->db->escape($data['name']) . "', template = '" . $this->db->escape($data['template']) . "', product_id = '" . (int)$data['product_id'] . "', content = '" . $this->db->escape(json_encode($data['content'], JSON_UNESCAPED_UNICODE)) . "', meta_title = '" . $this->db->escape($data['meta_title']) . "', meta_description = '" . $this->db->escape($data['meta_description']) . "', status = '" . (int)!empty($data['status']) . "'";
	}

	private function saveKeyword($landing_page_id, $keyword) {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "seo_url` WHERE `query` = 'landing_page_id=" . (int)$landing_page_id . "'");

		if ($keyword !== '') {
			// the store's language (config_language), not the admin's: the store looks SEO URLs up by its own language_id
			$language = $this->db->query("SELECT language_id FROM `" . DB_PREFIX . "language` WHERE code = '" . $this->db->escape($this->config->get('config_language')) . "'");
			$language_id = $language->num_rows ? (int)$language->row['language_id'] : (int)$this->config->get('config_language_id');

			$this->db->query("INSERT INTO `" . DB_PREFIX . "seo_url` SET store_id = '0', language_id = '" . $language_id . "', `query` = 'landing_page_id=" . (int)$landing_page_id . "', keyword = '" . $this->db->escape($keyword) . "'");
		}
	}
}
