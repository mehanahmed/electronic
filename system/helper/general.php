<?php
function token($length = 32) {
	// Create random token
	$string = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
	
	$max = strlen($string) - 1;
	
	$token = '';
	
	for ($i = 0; $i < $length; $i++) {
		$token .= $string[mt_rand(0, $max)];
	}	
	
	return $token;
}

/**
 * Backwards support for timing safe hash string comparisons
 * 
 * http://php.net/manual/en/function.hash-equals.php
 */

if(!function_exists('hash_equals')) {
	function hash_equals($known_string, $user_string) {
		$known_string = (string)$known_string;
		$user_string = (string)$user_string;

		if(strlen($known_string) != strlen($user_string)) {
			return false;
		} else {
			$res = $known_string ^ $user_string;
			$ret = 0;

			for($i = strlen($res) - 1; $i >= 0; $i--) $ret |= ord($res[$i]);

			return !$ret;
		}
	}
}
// Hash a customer or admin password with PHP's password_hash (bcrypt). The 3.0.2.0 schema stores 40 chars (SHA-1),
// so widen the table's column once if needed: a truncated hash would silently lock the person out.
function customer_password_hash($db, $password, $table = 'customer') {
	static $column_ok = array();

	if (empty($column_ok[$table])) {
		$column = $db->query("SHOW COLUMNS FROM `" . DB_PREFIX . $table . "` LIKE 'password'")->row;

		if (!preg_match('/^varchar\((\d+)\)$/i', $column['Type'], $match) || (int)$match[1] < 255) {
			$db->query("ALTER TABLE `" . DB_PREFIX . $table . "` MODIFY `password` varchar(255) NOT NULL");
		}

		$column_ok[$table] = true;
	}

	return password_hash($password, PASSWORD_DEFAULT);
}
