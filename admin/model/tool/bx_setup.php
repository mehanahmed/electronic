<?php
// Database setup for this shop's own features (landing pages, couriers, POS discounts, fraud checks, ...).
// One list of every table and column the custom code needs. Setup only ever ADDS: it creates missing tables,
// adds missing columns and widens a too-short column. It never drops, empties or narrows anything, so running it
// again (or on a database that already has data) keeps every row.
class ModelToolBxSetup extends Model {
	// Each table: its columns (name => definition), keys, and table options. 'core' tables belong to OpenCart:
	// never created here, only given the extra columns this shop adds. 'widen' = varchar columns that must be at
	// least this long (bcrypt password hashes are 60 characters; stock OpenCart stores 40).
	private function schema() {
		return array(
			'landing_page' => array(
				'columns' => array(
					'landing_page_id'  => "INT(11) NOT NULL AUTO_INCREMENT",
					'name'             => "VARCHAR(128) NOT NULL",
					'template'         => "VARCHAR(64) NOT NULL",
					'product_id'       => "INT(11) NOT NULL DEFAULT '0'",
					'content'          => "MEDIUMTEXT NOT NULL",
					'meta_title'       => "VARCHAR(255) NOT NULL DEFAULT ''",
					'meta_description' => "TEXT NOT NULL",
					'status'           => "TINYINT(1) NOT NULL DEFAULT '1'",
					'orders'           => "INT(11) NOT NULL DEFAULT '0'",
					'date_added'       => "DATETIME NOT NULL",
					'date_modified'    => "DATETIME NOT NULL"
				),
				'keys'    => array("PRIMARY KEY (`landing_page_id`)"),
				'options' => "ENGINE=MyISAM DEFAULT CHARSET=utf8mb4",
				// the earlier landing page builder left a table without this column: it is kept aside (renamed), not changed
				'legacy'  => 'template'
			),
			'courier_shipment' => array(
				'columns' => array(
					'shipment_id'    => "INT(11) NOT NULL AUTO_INCREMENT",
					'order_id'       => "INT(11) NOT NULL",
					'courier'        => "VARCHAR(32) NOT NULL",
					'consignment_id' => "VARCHAR(64) NOT NULL",
					'tracking_code'  => "VARCHAR(64) NOT NULL",
					'status'         => "VARCHAR(64) NOT NULL",
					'cod_amount'     => "DECIMAL(15,4) NOT NULL DEFAULT '0.0000'",
					'date_added'     => "DATETIME NOT NULL",
					'date_modified'  => "DATETIME NOT NULL"
				),
				'keys'    => array("PRIMARY KEY (`shipment_id`)", "KEY `order_id` (`order_id`)"),
				'options' => "ENGINE=MyISAM DEFAULT CHARSET=utf8"
			),
			'courier' => array(
				'columns' => array(
					'courier_id'   => "INT(11) NOT NULL AUTO_INCREMENT",
					'name'         => "VARCHAR(64) NOT NULL",
					'tracking_url' => "VARCHAR(255) NOT NULL",
					'status'       => "TINYINT(1) NOT NULL DEFAULT '1'"
				),
				'keys'    => array("PRIMARY KEY (`courier_id`)"),
				'options' => "ENGINE=MyISAM DEFAULT CHARSET=utf8"
			),
			'fraud_check' => array(
				'columns' => array(
					'phone'        => "CHAR(11) NOT NULL",
					'data'         => "TEXT NOT NULL",
					'date_checked' => "DATETIME NOT NULL"
				),
				'keys'    => array("PRIMARY KEY (`phone`)"),
				'options' => "ENGINE=MyISAM DEFAULT CHARSET=utf8"
			),
			'order_pos' => array(
				'columns' => array(
					'order_id'      => "INT(11) NOT NULL",
					'data'          => "TEXT NOT NULL",
					'date_modified' => "DATETIME NOT NULL"
				),
				'keys'    => array("PRIMARY KEY (`order_id`)"),
				'options' => "ENGINE=MyISAM DEFAULT CHARSET=utf8"
			),
			'order_source' => array(
				'columns' => array(
					'order_id'   => "INT(11) NOT NULL",
					'source'     => "VARCHAR(32) NOT NULL",
					'detail'     => "VARCHAR(255) NOT NULL DEFAULT ''",
					'date_added' => "DATETIME NOT NULL"
				),
				'keys'    => array("PRIMARY KEY (`order_id`)", "KEY `source` (`source`)"),
				'options' => "ENGINE=MyISAM DEFAULT CHARSET=utf8mb4"
			),
			'order_status_color' => array(
				'columns' => array(
					'order_status_id' => "INT(11) NOT NULL",
					'color'           => "VARCHAR(7) NOT NULL"
				),
				'keys'    => array("PRIMARY KEY (`order_status_id`)"),
				'options' => "ENGINE=MyISAM DEFAULT CHARSET=utf8"
			),
			'user_group' => array(
				'core'    => true,
				'columns' => array('date_added' => "DATETIME NULL DEFAULT NULL")
			),
			'user' => array(
				'core'  => true,
				'widen' => array('password' => 255)
			),
			'customer' => array(
				'core'  => true,
				'widen' => array('password' => 255)
			)
		);
	}

	// What setup still has to do, in order: each step has a plain-words 'label' and the 'sql' that does it.
	// Empty = the database is fully set up.
	public function getSteps() {
		$schema = $this->schema();
		$names = array();

		foreach (array_keys($schema) as $table) {
			$names[] = "'" . $this->db->escape(DB_PREFIX . $table) . "'";
		}

		$existing = array();

		foreach ($this->db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (" . implode(',', $names) . ")")->rows as $row) {
			$existing[$row['TABLE_NAME']] = array();
		}

		foreach ($this->db->query("SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (" . implode(',', $names) . ")")->rows as $row) {
			$existing[$row['TABLE_NAME']][$row['COLUMN_NAME']] = $row;
		}

		$steps = array();

		foreach ($schema as $table => $def) {
			$name = DB_PREFIX . $table;
			$columns = isset($def['columns']) ? $def['columns'] : array();
			$have = isset($existing[$name]) ? $existing[$name] : null;

			if ($have !== null && !empty($def['legacy']) && !isset($have[$def['legacy']])) {
				$steps[] = array('label' => 'Keep the old `' . $name . '` table aside (renamed, nothing deleted)', 'sql' => "RENAME TABLE `" . $name . "` TO `" . $name . "_old_" . date('Ymd_His') . "`");
				$have = null;
			}

			if ($have === null) {
				if (empty($def['core'])) {
					$lines = array();

					foreach ($columns as $column => $type) {
						$lines[] = "`" . $column . "` " . $type;
					}

					$steps[] = array('label' => 'Create table `' . $name . '`', 'sql' => "CREATE TABLE IF NOT EXISTS `" . $name . "` (" . implode(', ', array_merge($lines, $def['keys'])) . ") " . $def['options']);
				}

				continue; // a missing OpenCart table is the OpenCart installer's job, not this page's
			}

			foreach ($columns as $column => $type) {
				if (!isset($have[$column])) {
					// AUTO_INCREMENT needs a key, which only a new table gets: a table without its id column is not patched
					$steps[] = array('label' => 'Add column `' . $column . '` to `' . $name . '`', 'sql' => "ALTER TABLE `" . $name . "` ADD COLUMN `" . $column . "` " . str_replace(' AUTO_INCREMENT', '', $type));
				}
			}

			if (!empty($def['widen'])) {
				foreach ($def['widen'] as $column => $length) {
					if (isset($have[$column]) && strtolower($have[$column]['DATA_TYPE']) == 'varchar' && (int)$have[$column]['CHARACTER_MAXIMUM_LENGTH'] < $length) {
						$steps[] = array('label' => 'Make `' . $name . '.' . $column . '` ' . $length . ' characters long (now ' . (int)$have[$column]['CHARACTER_MAXIMUM_LENGTH'] . ')', 'sql' => "ALTER TABLE `" . $name . "` MODIFY `" . $column . "` VARCHAR(" . (int)$length . ") NOT NULL");
					}
				}
			}
		}

		return $steps;
	}

	// Runs every step; one failing step (e.g. no ALTER right) does not stop the others.
	// Returns array('done' => labels, 'failed' => array(label => error)).
	public function setup() {
		$result = array('done' => array(), 'failed' => array());

		foreach ($this->getSteps() as $step) {
			try {
				$this->db->query($step['sql']);
				$result['done'][] = $step['label'];
			} catch (\Exception $e) {
				$result['failed'][$step['label']] = $e->getMessage();
			}
		}

		if (!$result['failed']) {
			$this->cache->set($this->readyKey(), 1);
		}

		return $result;
	}

	// true once nothing is left to do; remembered in the cache (1 hour) so admin pages do not ask the database each time
	public function isReady() {
		if ($this->cache->get($this->readyKey())) {
			return true;
		}

		if ($this->getSteps()) {
			return false;
		}

		$this->cache->set($this->readyKey(), 1);

		return true;
	}

	public function getTables() {
		$tables = array();

		foreach ($this->schema() as $table => $def) {
			$tables[] = DB_PREFIX . $table;
		}

		return $tables;
	}

	// changes with the schema list, so a deploy that adds a table or column is checked again at once
	private function readyKey() {
		return 'bx_setup_ready.' . md5(json_encode($this->schema()));
	}
}
