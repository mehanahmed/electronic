<?php
// Dev router for `php -S` (local only, never deployed):
// - emulates OpenCart's .htaccess SEO rewrite
// - makes `require_once('config.php')` load .claude/local/{catalog|admin}/config.php, so the real config.php files stay production-ready
// - refuses what Apache's .htaccess files refuse on the live server (php -S ignores them), because this dev server may be
//   reachable from outside through a Cloudflare tunnel: the database dump, logs, dot-folders, system/ files, templates
// - behind the tunnel (https at Cloudflare, http to here) tells OpenCart the page is https, so links and images match
$root = $_SERVER['DOCUMENT_ROOT'];
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$file = $root . $path;

$denied = '#(^|/)\.(?!well-known/)'                                   // dot files and folders (.claude, .htaccess, .user.ini)
	. '|^/(system|storage)/(?!.*\.(js|css)$)'                          // system/: only js and css, like system/.htaccess
	. '|(^|/)error_log$|\.(sql|log|txt|ini|tpl|twig|bak|py|sh|md|json)$#i'; // dumps, logs, config, templates, scripts

if (preg_match($denied, str_replace('\\', '/', $path)) && !in_array(strtolower($path), array('/robots.txt', '/manifest.json'))) {
	http_response_code(403);
	exit('Forbidden');
}

if ((isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) == 'https') || (isset($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false)) {
	$_SERVER['HTTPS'] = 'on';
}

if (is_dir($file)) {
	$file = rtrim($file, '/') . '/index.php';
}

$rewrites = array('/sitemap.xml' => 'extension/feed/google_sitemap', '/robots.txt' => 'common/robots', '/manifest.json' => 'common/manifest'); // same as .htaccess

if (isset($rewrites[strtolower($path)])) {
	$_GET['route'] = $rewrites[strtolower($path)];
	$file = $root . '/index.php';
} elseif (!is_file($file)) {
	$_GET['_route_'] = ltrim($path, '/');
	$file = $root . '/index.php';
} elseif (substr($file, -4) !== '.php') {
	return false; // static file: let the built-in server send it
}

$app = strpos(str_replace('\\', '/', realpath($file)), str_replace('\\', '/', realpath($root . '/admin')) . '/') === 0 ? 'admin' : 'catalog';
set_include_path(__DIR__ . '/local/' . $app . PATH_SEPARATOR . get_include_path());
chdir(dirname($file));
require $file;
