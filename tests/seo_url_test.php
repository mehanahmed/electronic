<?php
// Run: php tests/seo_url_test.php  (CLI only; uses the local MySQL from .claude/local/admin/config.php)
// Copies the SEO URL table and the page-name tables into a throwaway database `<DB_DATABASE>_seo_test`, then checks the
// SEO URL page's model: type tabs, page names, search by page name, store filter, sorting, paging, add / edit / delete.
// The real database is only read.
if (PHP_SAPI !== 'cli') exit;

require __DIR__ . '/../.claude/local/admin/config.php';
require DIR_SYSTEM . 'library/db.php';
require DIR_SYSTEM . 'library/db/mysqli.php';

class Model { public $db; }
require __DIR__ . '/../admin/model/design/seo_url.php';

$p = DB_PREFIX;
$test_db = DB_DATABASE . '_seo_test';
$root = new DB(DB_DRIVER, DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, DB_PORT);
$root->query("DROP DATABASE IF EXISTS `" . $test_db . "`");
$root->query("CREATE DATABASE `" . $test_db . "` CHARACTER SET utf8");

foreach (array('seo_url', 'product_description', 'category_description', 'manufacturer', 'information_description', 'landing_page', 'store', 'language') as $table) {
	$root->query("CREATE TABLE `" . $test_db . "`.`{$p}{$table}` LIKE `" . DB_DATABASE . "`.`{$p}{$table}`");
	$root->query("INSERT INTO `" . $test_db . "`.`{$p}{$table}` SELECT * FROM `" . DB_DATABASE . "`.`{$p}{$table}`");
}

$model = new ModelDesignSeoUrl();
$model->db = new DB(DB_DRIVER, DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, $test_db, DB_PORT);
$lang = 1;

$failed = 0;
function check($ok, $what) { global $failed; echo ($ok ? 'ok   ' : 'FAIL ') . $what . "\n"; $failed += $ok ? 0 : 1; }

$all = (int)$model->getTotalSeoUrls();
$counts = $model->getTypeCounts();
check($all > 0 && $counts['all'] == $all, "tab 'All' count ($counts[all]) matches the table ($all)");
check(array_sum($counts) - $counts['all'] == $all, 'type tabs add up to All');

foreach (array('product', 'category', 'manufacturer', 'information', 'landing', 'other') as $type) {
	$total = (int)$model->getTotalSeoUrls(array('filter_type' => $type));
	$rows = $model->getSeoUrls(array('filter_type' => $type, 'start' => 0, 'limit' => 1000));
	$same = true;
	foreach ($rows as $row) { $same = $same && ModelDesignSeoUrl::typeOf($row['query']) == $type; }
	check($total == $counts[$type] && count($rows) == $total && $same, "tab '$type': $total rows, all of that type");
}

// store 0 is a real filter value (was ignored by the total, so pages and counts disagreed)
check((int)$model->getTotalSeoUrls(array('filter_store_id' => '0')) == count($model->getSeoUrls(array('filter_store_id' => '0'))), 'store filter 0: total matches rows');

// page names and search by page name
$product = $model->getSeoUrls(array('filter_type' => 'product', 'start' => 0, 'limit' => 1))[0];
$names = $model->getPageNames(array($product['query'], 'product_id=999999999', 'common/home'), $lang);
check(!empty($names[$product['query']]) && !isset($names['product_id=999999999']) && !isset($names['common/home']), "page name for {$product['query']}: " . (isset($names[$product['query']]) ? $names[$product['query']] : '-'));

$name = $names[$product['query']];
$word = substr($name, 0, 12);
$filter = array('filter_keyword' => $word, 'filter_ids' => $model->getQueriesByPageName($word, $lang), 'start' => 0, 'limit' => 1000);
$found = array_column($model->getSeoUrls($filter), 'query');
check(in_array($product['query'], $found) && (int)$model->getTotalSeoUrls($filter) == count($found), "search '$word' finds its page by name (" . count($found) . ' rows, total agrees)');
check(!$model->getSeoUrls(array('filter_keyword' => 'zzqq-no-such-page', 'filter_ids' => $model->getQueriesByPageName('zzqq-no-such-page', $lang))), 'search with no match returns nothing');
check($model->getQueriesByPageName("x' OR '1'='1", $lang) === array(), 'quote in search is escaped');

// search combined with a tab
$filter['filter_type'] = 'category';
$rows = $model->getSeoUrls($filter);
check(!in_array($product['query'], array_column($rows, 'query')), 'search inside the Categories tab leaves the product out');

// sorting and paging
$asc = array_column($model->getSeoUrls(array('sort' => 'keyword', 'order' => 'ASC', 'start' => 0, 'limit' => 5)), 'keyword');
$desc = array_column($model->getSeoUrls(array('sort' => 'keyword', 'order' => 'DESC', 'start' => 0, 'limit' => 5)), 'keyword');
$sorted = $asc; sort($sorted, SORT_STRING | SORT_FLAG_CASE);
check($asc != $desc && count($asc) == 5, 'keyword sort ASC and DESC differ');
$page1 = array_column($model->getSeoUrls(array('sort' => 'keyword', 'start' => 0, 'limit' => 20)), 'seo_url_id');
$page2 = array_column($model->getSeoUrls(array('sort' => 'keyword', 'start' => 20, 'limit' => 20)), 'seo_url_id');
check(count($page1) == 20 && !array_intersect($page1, $page2), 'pages 1 and 2 do not overlap');
check(count($model->getSeoUrls(array('sort' => 'keyword; DROP TABLE x', 'start' => 0, 'limit' => 3))) == 3, 'unknown sort falls back safely');

// add, edit, delete
$model->addSeoUrl(array('store_id' => 0, 'language_id' => $lang, 'query' => 'information_id=987654', 'keyword' => 'seo-test-page'));
$new = $model->getSeoUrlsByKeyword('seo-test-page');
check(count($new) == 1 && $new[0]['query'] == 'information_id=987654', 'add saves the row');
check(count($model->getSeoUrlsByQuery('information_id=987654')) == 1, 'getSeoUrlsByQuery looks up by query');
$model->editSeoUrl($new[0]['seo_url_id'], array('store_id' => 0, 'language_id' => $lang, 'query' => 'information_id=987654', 'keyword' => 'seo-test-page-2'));
check($model->getSeoUrl($new[0]['seo_url_id'])['keyword'] == 'seo-test-page-2', 'edit changes the keyword');
$model->deleteSeoUrl($new[0]['seo_url_id']);
check(!$model->getSeoUrl($new[0]['seo_url_id']) && (int)$model->getTotalSeoUrls() == $all, 'delete removes it; count back to ' . $all);

$root->query("DROP DATABASE `" . $test_db . "`");

echo $failed ? "\n$failed failed\n" : "\nall passed\n";
exit($failed ? 1 : 0);
