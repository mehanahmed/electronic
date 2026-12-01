<?php
// Run: php tests/bx_setup_test.php  (CLI only; uses the local MySQL from .claude/local/admin/config.php)
// Builds a throwaway database `<DB_DATABASE>_setup_test` that looks like an old live shop (tables with rows, short
// password columns, an old landing table, a table missing a column), runs Database setup on it twice, checks that
// everything was added and no row was lost, then drops the throwaway database. The real database is not touched.
if (PHP_SAPI !== 'cli') exit;

require __DIR__ . '/../.claude/local/admin/config.php';
require DIR_SYSTEM . 'library/db.php';
require DIR_SYSTEM . 'library/db/mysqli.php';

class Model { public $db; public $cache; }
class MemoryCache { private $data = array(); function get($k) { return isset($this->data[$k]) ? $this->data[$k] : false; } function set($k, $v) { $this->data[$k] = $v; } }
require __DIR__ . '/../admin/model/tool/bx_setup.php';

$test_db = DB_DATABASE . '_setup_test';
$root = new DB(DB_DRIVER, DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, DB_PORT);
$root->query("DROP DATABASE IF EXISTS `" . $test_db . "`");
$root->query("CREATE DATABASE `" . $test_db . "` CHARACTER SET utf8");

$db = new DB(DB_DRIVER, DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, $test_db, DB_PORT);
$p = DB_PREFIX;

// an old shop: stock OpenCart tables with data, plus custom tables from earlier versions
$db->query("CREATE TABLE `{$p}user` (`user_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY, `username` VARCHAR(20) NOT NULL, `password` VARCHAR(40) NOT NULL, `salt` VARCHAR(9) NOT NULL)");
$db->query("INSERT INTO `{$p}user` SET username = 'admin', password = '" . sha1('x') . "', salt = 'abc'");
$db->query("CREATE TABLE `{$p}customer` (`customer_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY, `email` VARCHAR(96) NOT NULL, `password` VARCHAR(40) NOT NULL)");
$db->query("INSERT INTO `{$p}customer` SET email = 'a@b.test', password = '" . sha1('y') . "'");
$db->query("CREATE TABLE `{$p}user_group` (`user_group_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(64) NOT NULL)");
$db->query("INSERT INTO `{$p}user_group` SET name = 'Administrator'");
$db->query("CREATE TABLE `{$p}landing_page` (`id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY, `title` VARCHAR(64) NOT NULL)"); // the earlier builder's table
$db->query("INSERT INTO `{$p}landing_page` SET title = 'old page'");
$db->query("CREATE TABLE `{$p}courier` (`courier_id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(64) NOT NULL, `tracking_url` VARCHAR(255) NOT NULL)"); // no `status` yet
$db->query("INSERT INTO `{$p}courier` SET name = 'Sundarban', tracking_url = 'https://x.test/{code}'");

$model = new ModelToolBxSetup();
$model->db = $db;
$model->cache = new MemoryCache();

$failed = 0;
$check = function ($name, $ok) use (&$failed) { $failed += !$ok; echo ($ok ? 'ok   ' : 'FAIL ') . $name . PHP_EOL; };
$count = function ($table) use ($db) { return (int)$db->query("SELECT COUNT(*) AS n FROM `" . $table . "`")->row['n']; };
$column = function ($table, $column) use ($db) { return $db->query("SHOW COLUMNS FROM `" . $table . "` LIKE '" . $column . "'")->row; };

try {
	$check('not ready before setup', $model->isReady() === false);
	$steps = $model->getSteps();
	$check('setup has steps to do', count($steps) > 0);

	$result = $model->setup();
	$check('every step ran without error', !$result['failed']);
	foreach (array('landing_page', 'courier_shipment', 'courier', 'fraud_check', 'order_pos', 'order_status_color') as $t) {
		$check("table {$p}{$t} exists", (bool)$db->query("SHOW TABLES LIKE '{$p}{$t}'")->num_rows);
	}
	$check('missing column courier.status added', (bool)$column("{$p}courier", 'status'));
	$check('courier row kept, status defaulted to 1', $db->query("SELECT name, status FROM `{$p}courier`")->row == array('name' => 'Sundarban', 'status' => '1'));
	$check('user_group.date_added added, row kept', (bool)$column("{$p}user_group", 'date_added') && $count("{$p}user_group") === 1);
	$check('user.password widened to 255, hash kept', $column("{$p}user", 'password')['Type'] === 'varchar(255)' && $db->query("SELECT password FROM `{$p}user`")->row['password'] === sha1('x'));
	$check('customer.password widened to 255, hash kept', $column("{$p}customer", 'password')['Type'] === 'varchar(255)' && $db->query("SELECT password FROM `{$p}customer`")->row['password'] === sha1('y'));

	$old = $db->query("SHOW TABLES LIKE '{$p}landing_page_old_%'")->rows;
	$check('old landing table kept aside with its row', count($old) === 1 && $count(current($old[0])) === 1);
	$check('new landing table has the template column', (bool)$column("{$p}landing_page", 'template'));

	$check('ready after setup', $model->isReady() === true);
	$model->cache = new MemoryCache(); // forget the cached "ready" so the database itself is asked
	$check('second run finds nothing to do', $model->getSteps() === array());
	$again = $model->setup();
	$check('second run changes nothing', !$again['done'] && !$again['failed']);
} finally {
	$root->query("DROP DATABASE IF EXISTS `" . $test_db . "`");
}
exit($failed ? 1 : 0);
