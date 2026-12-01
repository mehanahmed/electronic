<?php
class ModelDesignBanner extends Model {
	public function getBanner($banner_id) {
		$query = $this->db->query("SELECT * FROM " . DB_PREFIX . "banner b LEFT JOIN " . DB_PREFIX . "banner_image bi ON (b.banner_id = bi.banner_id) WHERE b.banner_id = '" . (int)$banner_id . "' AND b.status = '1' AND bi.language_id = '" . (int)$this->config->get('config_language_id') . "' ORDER BY bi.sort_order ASC");
		return $query->rows;
	}

	// pictures of the enabled banner with this exact name (Design › Banners), or null when there is none;
	// Journal's slider / static banner modules use it to take their pictures from a banner of the same name
	public function getBannerByName($name) {
		$query = $this->db->query("SELECT banner_id FROM " . DB_PREFIX . "banner WHERE name = '" . $this->db->escape($name) . "' AND status = '1' LIMIT 1");

		return $query->num_rows ? $this->getBanner($query->row['banner_id']) : null;
	}
}
