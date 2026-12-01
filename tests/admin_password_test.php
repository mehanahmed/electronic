<?php
// Run: php tests/admin_password_test.php  (CLI only; needs the local dev database from .claude/local/admin/config.php)
if (PHP_SAPI !== 'cli') exit;

require __DIR__ . '/../.claude/local/admin/config.php';
require DIR_SYSTEM . 'helper/general.php';
require DIR_SYSTEM . 'helper/utf8.php';
require DIR_SYSTEM . 'library/db.php';
require DIR_SYSTEM . 'library/db/mysqli.php';
require DIR_SYSTEM . 'library/cart/user.php';

class Bag { public $data = array(); function get($k) { return isset($this->data[$k]) ? $this->data[$k] : null; } }
$db = new DB(DB_DRIVER, DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, DB_PORT);
$registry = new Bag();
$registry->data = array('db' => $db, 'session' => new Bag(), 'request' => (object)array('server' => array('REMOTE_ADDR' => '127.0.0.1')));

$failed = 0;
$check = function ($name, $ok) use (&$failed) { $failed += !$ok; echo ($ok ? 'ok   ' : 'FAIL ') . $name . PHP_EOL; };
$login = function ($username, $password) use ($registry) { $u = new Cart\User($registry); return $u->login($username, $password); };
$stored = function ($username) use ($db) { return $db->query("SELECT password, salt FROM " . DB_PREFIX . "user WHERE username = '" . $db->escape($username) . "'")->row; };
$add = function ($username, $password, $salt) use ($db) {
	$db->query("INSERT INTO " . DB_PREFIX . "user SET user_group_id = 1, username = '" . $db->escape($username) . "', password = '" . $db->escape($password) . "', salt = '" . $db->escape($salt) . "', firstname = 'Test', lastname = 'Hash', email = '', image = '', code = '', ip = '', status = 1, date_added = NOW()");
};

// never shrink the column: real admins may already have 60-char bcrypt hashes in it
$narrow = $db->query("SHOW COLUMNS FROM " . DB_PREFIX . "user LIKE 'password'")->row['Type'] === 'varchar(40)';

$sha = 'zz_test_sha1';
$md5 = 'zz_test_md5';
$add($sha, sha1('abc123xyz' . sha1('abc123xyz' . sha1('Secret#1'))), 'abc123xyz');
$add($md5, md5('Secret#2'), '');

try {
	$check('wrong password is rejected', $login($sha, 'nope') === false);
	$check('old SHA-1 hash still logs in', $login($sha, 'Secret#1') === true);
	$after = $stored($sha);
	$check('SHA-1 hash upgraded to bcrypt (full length kept)', strlen($after['password']) === 60 && password_verify('Secret#1', $after['password']) && $after['salt'] === '');
	if ($narrow) {
		$check('column was widened automatically', $db->query("SHOW COLUMNS FROM " . DB_PREFIX . "user LIKE 'password'")->row['Type'] === 'varchar(255)');
	}
	$check('bcrypt hash logs in', $login($sha, 'Secret#1') === true);
	$check('bcrypt rejects wrong password', $login($sha, 'Secret#2') === false);
	$check('old MD5 hash still logs in', $login($md5, 'Secret#2') === true);
	$check('MD5 hash upgraded to bcrypt', password_verify('Secret#2', $stored($md5)['password']));
	$check('disabled user cannot log in', $db->query("UPDATE " . DB_PREFIX . "user SET status = 0 WHERE username = '" . $sha . "'") === true && $login($sha, 'Secret#1') === false);
} finally {
	$db->query("DELETE FROM " . DB_PREFIX . "user WHERE username IN ('" . $sha . "', '" . $md5 . "')");
}
exit($failed ? 1 : 0);
