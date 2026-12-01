<?php
namespace Cart;
class User {
	private $user_id;
	private $user_group_id;
	private $username;
	private $permission = array();

	public function __construct($registry) {
		$this->db = $registry->get('db');
		$this->request = $registry->get('request');
		$this->session = $registry->get('session');

		if (isset($this->session->data['user_id'])) {
			$user_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "user WHERE user_id = '" . (int)$this->session->data['user_id'] . "' AND status = '1'");

			if ($user_query->num_rows) {
				$this->user_id = $user_query->row['user_id'];
				$this->username = $user_query->row['username'];
				$this->user_group_id = $user_query->row['user_group_id'];

				$this->db->query("UPDATE " . DB_PREFIX . "user SET ip = '" . $this->db->escape($this->request->server['REMOTE_ADDR']) . "' WHERE user_id = '" . (int)$this->session->data['user_id'] . "'");

				$user_group_query = $this->db->query("SELECT permission FROM " . DB_PREFIX . "user_group WHERE user_group_id = '" . (int)$user_query->row['user_group_id'] . "'");

				$permissions = json_decode($user_group_query->row['permission'], true);

				if (is_array($permissions)) {
					foreach ($permissions as $key => $value) {
						$this->permission[$key] = $value;
					}
				}
			} else {
				$this->logout();
			}
		}
	}

	public function login($username, $password) {
		$user_query = $this->db->query("SELECT * FROM " . DB_PREFIX . "user WHERE username = '" . $this->db->escape($username) . "' AND status = '1'");

		// Verify in PHP: bcrypt for new hashes; old SHA-1/MD5 hashes still log in once and are upgraded on the spot.
		$match = array();

		foreach ($user_query->rows as $row) {
			$legacy = hash_equals((string)$row['password'], sha1($row['salt'] . sha1($row['salt'] . sha1($password)))) || hash_equals((string)$row['password'], md5($password));

			if ($legacy || password_verify($password, $row['password'])) {
				if ($legacy || password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
					// best effort: if the column cannot be widened (no ALTER right), keep the old hash and still log in
					try {
						$this->db->query("UPDATE " . DB_PREFIX . "user SET salt = '', password = '" . $this->db->escape(customer_password_hash($this->db, $password, 'user')) . "' WHERE user_id = '" . (int)$row['user_id'] . "'");
					} catch (\Exception $e) {
						error_log('Admin password upgrade skipped: ' . $e->getMessage());
					}
				}

				$match = $row;
				break;
			}
		}

		$user_query->row = $match;
		$user_query->num_rows = $match ? 1 : 0;

		if ($user_query->num_rows) {
			$this->session->data['user_id'] = $user_query->row['user_id'];

			$this->user_id = $user_query->row['user_id'];
			$this->username = $user_query->row['username'];
			$this->user_group_id = $user_query->row['user_group_id'];

			$user_group_query = $this->db->query("SELECT permission FROM " . DB_PREFIX . "user_group WHERE user_group_id = '" . (int)$user_query->row['user_group_id'] . "'");

			$permissions = json_decode($user_group_query->row['permission'], true);

			if (is_array($permissions)) {
				foreach ($permissions as $key => $value) {
					$this->permission[$key] = $value;
				}
			}

			return true;
		} else {
			return false;
		}
	}

	public function logout() {
		unset($this->session->data['user_id']);

		$this->user_id = '';
		$this->username = '';
	}

	public function hasPermission($key, $value) {
		// roles saved before the Create / Delete columns existed have no such list: Edit still covers adding and deleting
		if (($key == 'create' || $key == 'delete') && !isset($this->permission[$key])) {
			$key = 'modify';
		}

		if (isset($this->permission[$key])) {
			return in_array($value, $this->permission[$key]);
		} else {
			return false;
		}
	}

	public function isLogged() {
		return $this->user_id;
	}

	public function getId() {
		return $this->user_id;
	}

	public function getUserName() {
		return $this->username;
	}

	public function getGroupId() {
		return $this->user_group_id;
	}
}