<?php
// Copy this file to admin/config.php on the server and fill in the three DB_ values (the same as in config.php).
// Folder paths and the shop's address are worked out by themselves, so the file works on any cPanel account.

// the domain the admin was opened on (any domain pointed at this hosting works); only host characters are kept
define('SHOP_HOST', strtolower(preg_replace('/[^A-Za-z0-9.:-]/', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : (isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : 'localhost'))));

// HTTP
define('HTTP_SERVER', 'https://' . SHOP_HOST . '/admin/');
define('HTTP_CATALOG', 'https://' . SHOP_HOST . '/');

// HTTPS
define('HTTPS_SERVER', 'https://' . SHOP_HOST . '/admin/');
define('HTTPS_CATALOG', 'https://' . SHOP_HOST . '/');

// DIR (__DIR__ is public_html/admin)
define('DIR_APPLICATION', __DIR__ . '/');
define('DIR_SYSTEM', dirname(__DIR__) . '/system/');
define('DIR_IMAGE', dirname(__DIR__) . '/image/');
define('DIR_STORAGE', dirname(dirname(__DIR__)) . '/storage/');
define('DIR_CATALOG', dirname(__DIR__) . '/catalog/');
define('DIR_LANGUAGE', DIR_APPLICATION . 'language/');
define('DIR_TEMPLATE', DIR_APPLICATION . 'view/template/');
define('DIR_CONFIG', DIR_SYSTEM . 'config/');
define('DIR_CACHE', DIR_STORAGE . 'cache/');
define('DIR_DOWNLOAD', DIR_STORAGE . 'download/');
define('DIR_LOGS', DIR_STORAGE . 'logs/');
define('DIR_MODIFICATION', DIR_STORAGE . 'modification/');
define('DIR_SESSION', DIR_STORAGE . 'session/');
define('DIR_UPLOAD', DIR_STORAGE . 'upload/');

// DB
define('DB_DRIVER', 'mysqli');
define('DB_HOSTNAME', 'localhost');
define('DB_USERNAME', 'FILL_IN_DB_USER');
define('DB_PASSWORD', 'FILL_IN_DB_PASSWORD');
define('DB_DATABASE', 'FILL_IN_DB_NAME');
define('DB_PORT', '3306');
define('DB_PREFIX', 'oc_');

// OpenCart API
define('OPENCART_SERVER', 'https://www.opencart.com/');
