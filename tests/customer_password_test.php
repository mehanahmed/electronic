<?php
// Run: php tests/customer_password_test.php  (CLI only; needs the local dev database from .claude/local/catalog/config.php)
if (PHP_SAPI !== 'cli') exit;

require __DIR__ . '/../.claude/local/catalog/config.php';
require DIR_SYSTEM . 'helper/general.php';
require DIR_SYSTEM . 'helper/utf8.php';
require DIR_SYSTEM . 'library/db.php';
require DIR_SYSTEM . 'library/db/mysqli.php';
require DIR_SYSTEM . 'library/cart/customer.php';

class Bag { public $data = array(); function get($k) { return isset($this->data[$k]) ? $this->data[$k] : null; } }
$db = new DB(DB_DRIVER, DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, DB_PORT);
$registry = new Bag();
$registry->data = array('db' => $db, 'config' => new Bag(), 'session' => new Bag(), 'request' => (object)array('server' => array('REMOTE_ADDR' => '127.0.0.1')));

$failed = 0;
$check = function ($name, $ok) use (&$failed) { $failed += !$ok; echo ($ok ? 'ok   ' : 'FAIL ') . $name . PHP_EOL; };
$login = function ($email, $password) use ($registry) { $c = new Cart\Customer($registry); return $c->login($email, $password); };
$stored = function ($email) use ($db) { return $db->query("SELECT password, salt FROM " . DB_PREFIX . "customer WHERE email = '" . $db->escape($email) . "'")->row; };
$add = function ($email, $password, $salt) use ($db) {
	$db->query("INSERT INTO " . DB_PREFIX . "customer SET customer_group_id = 1, store_id = 0, language_id = 1, firstname = 'Test', lastname = 'Hash', email = '" . $db->escape($email) . "', telephone = '', fax = '', custom_field = '', salt = '" . $db->escape($salt) . "', password = '" . $db->escape($password) . "', newsletter = 0, address_id = 0, ip = '', status = 1, safe = 0, token = '', code = '', date_added = NOW()");
};

// start from the 3.0.2.0 schema so the self-widening path is exercised too
$db->query("ALTER TABLE " . DB_PREFIX . "customer MODIFY password varchar(40) NOT NULL");

$sha = 'zz-test-sha1@example.test';
$md5 = 'zz-test-md5@example.test';
$add($sha, sha1('abc123xyz' . sha1('abc123xyz' . sha1('Secret#1'))), 'abc123xyz');
$add($md5, md5('Secret#2'), '');

try {
	$check('wrong password is rejected', $login($sha, 'nope') === false);
	$check('old SHA-1 hash still logs in', $login($sha, 'Secret#1') === true);
	$after = $stored($sha);
	$check('SHA-1 hash upgraded to bcrypt (full length kept)', strlen($after['password']) === 60 && password_verify('Secret#1', $after['password']) && $after['salt'] === '');
	$check('column was widened automatically', $db->query("SHOW COLUMNS FROM " . DB_PREFIX . "customer LIKE 'password'")->row['Type'] === 'varchar(255)');
	$check('bcrypt hash logs in', $login($sha, 'Secret#1') === true);
	$check('bcrypt rejects wrong password', $login($sha, 'Secret#2') === false);
	$check('old MD5 hash still logs in', $login($md5, 'Secret#2') === true);
	$check('MD5 hash upgraded to bcrypt', password_verify('Secret#2', $stored($md5)['password']));
} finally {
	$db->query("DELETE FROM " . DB_PREFIX . "customer WHERE email IN ('" . $sha . "', '" . $md5 . "')");
}
exit($failed ? 1 : 0);
