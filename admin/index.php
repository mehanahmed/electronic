<?php
error_reporting(E_ALL & ~E_DEPRECATED); // hide PHP 8 deprecations from this old OpenCart
ini_set('display_errors', 'on');
// Version
define('VERSION', '3.0.2.0');

// Configuration
if (is_file('config.php')) {
	require_once('config.php');
}

// Install
if (!defined('DIR_APPLICATION')) {
	header('Location: ../install/index.php');
	exit;
}

// Startup
require_once(DIR_SYSTEM . 'startup.php');

start('admin');