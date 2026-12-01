<?php
// Run: php tests/order_source_test.php  (CLI only)
if (PHP_SAPI !== 'cli') exit;

define('DIR_SYSTEM', __DIR__ . '/../system/');
require DIR_SYSTEM . 'helper/utf8.php';
require DIR_SYSTEM . 'library/bx_order_source.php';

$host = 'brotherselectronicsbd.com';
$fb_app = 'Mozilla/5.0 (Linux; Android 10; SM-A207F; wv) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36 [FB_IAB/FB4A;FBAV/450.0.0.43.109;]';
$ig_app = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Instagram 300.0.0.0';
$tt_app = 'Mozilla/5.0 (Linux; Android 12) AppleWebKit/537.36 Chrome/110 Mobile Safari/537.36 musical_ly_2023';
$chrome = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36';

$visit = function ($get, $referer = '', $ua = '') use ($host) {
	$r = BxOrderSource::fromVisit($get, $referer, $host, $ua);
	return $r ? $r['source'] . ($r['detail'] !== '' ? '|' . $r['detail'] : '') : null;
};

$cases = array(
	'facebook ad click'               => array($visit(array('fbclid' => 'IwAR0abc')), 'facebook|Ad / post link'),
	'fbclid inside Instagram app'     => array($visit(array('fbclid' => 'x'), '', $ig_app), 'instagram|Ad / post link'),
	'tiktok ad click'                 => array($visit(array('ttclid' => 'E.C.P.abc')), 'tiktok|Ad'),
	'google ad click'                 => array($visit(array('gclid' => 'Cj0K')), 'google|Google Ads'),
	'utm_source wins over click id'   => array($visit(array('utm_source' => 'facebook', 'utm_campaign' => 'Eid Sale', 'gclid' => 'x')), 'facebook|Eid Sale'),
	'utm ig'                          => array($visit(array('utm_source' => 'IG')), 'instagram'),
	'utm unknown kept as other'       => array($visit(array('utm_source' => 'newsletter', 'utm_campaign' => 'dec')), 'other|newsletter · dec'),
	'google search referrer'          => array($visit(array(), 'https://www.google.com.bd/'), 'google|Search'),
	'facebook link referrer'          => array($visit(array(), 'https://l.facebook.com/l.php?u=x'), 'facebook'),
	'messenger link referrer'         => array($visit(array(), 'https://lm.facebook.com/l.php?u=x'), 'messenger'),
	'youtube referrer'                => array($visit(array(), 'https://youtu.be/abc'), 'youtube'),
	'other site referrer'             => array($visit(array(), 'https://www.priyoshop.com/x'), 'other|priyoshop.com'),
	'own site referrer is not a visit'=> array($visit(array(), 'https://www.brotherselectronicsbd.com/cart'), null),
	'no referrer, no params'          => array($visit(array()), null),
	'own host with a port'            => array(BxOrderSource::fromVisit(array(), 'http://localhost/x', 'localhost:8000'), null),
	'fake host containing google'     => array($visit(array(), 'https://google.evil.com/'), 'other|google.evil.com'),
	'array param ignored'             => array($visit(array('utm_source' => array('x'))), null),
	'UA: Facebook app'                => array(BxOrderSource::fromUserAgent($fb_app), 'facebook'),
	'UA: Instagram app'               => array(BxOrderSource::fromUserAgent($ig_app), 'instagram'),
	'UA: TikTok app'                  => array(BxOrderSource::fromUserAgent($tt_app), 'tiktok'),
	'UA: Messenger app'               => array(BxOrderSource::fromUserAgent('Mozilla/5.0 ... [FBAN/MessengerForiOS;FBAV/400]'), 'messenger'),
	'UA: normal browser'              => array(BxOrderSource::fromUserAgent($chrome), ''),
	'linkedin ad click'               => array($visit(array('li_fat_id' => 'abc')), 'linkedin|Ad'),
	'snapchat ad click'               => array($visit(array('ScCid' => 'abc')), 'snapchat|Ad'),
	'pinterest ad click'              => array($visit(array('epik' => 'dj0y')), 'pinterest|Ad'),
	'utm linkedin / snapchat / pin'   => array(array($visit(array('utm_source' => 'LinkedIn')), $visit(array('utm_source' => 'snapchat')), $visit(array('utm_source' => 'pinterest'))), array('linkedin', 'snapchat', 'pinterest')),
	'utm "school" is not snapchat'    => array($visit(array('utm_source' => 'school')), 'other|school'),
	'linkedin short link referrer'    => array($visit(array(), 'https://lnkd.in/gXyz'), 'linkedin'),
	'snapchat referrer'               => array($visit(array(), 'https://www.snapchat.com/'), 'snapchat'),
	'pinterest referrers'             => array(array($visit(array(), 'https://pin.it/abc'), $visit(array(), 'https://www.pinterest.co.uk/pin/1')), array('pinterest', 'pinterest')),
	'UA: LinkedIn app'                => array(BxOrderSource::fromUserAgent('Mozilla/5.0 (iPhone) Mobile/15E148 [LinkedInApp]/9.29'), 'linkedin'),
	'UA: Snapchat app'                => array(BxOrderSource::fromUserAgent('Mozilla/5.0 (Linux; Android 13; wv) Chrome/119 Mobile Safari/537.36 Snapchat/12.60.0.43'), 'snapchat'),
	'UA: Pinterest app'               => array(BxOrderSource::fromUserAgent('Mozilla/5.0 (iPhone) Mobile/15E148 [Pinterest/iOS]'), 'pinterest'),
);

$failed = 0;
foreach ($cases as $name => list($got, $want)) {
	$ok = $got === $want;
	$failed += !$ok;
	echo ($ok ? 'ok   ' : 'FAIL ') . $name . ($ok ? '' : ' (got ' . var_export($got, true) . ')') . PHP_EOL;
}
foreach (array_keys(BxOrderSource::$labels) as $code) {
	$ok = is_file(__DIR__ . '/../admin/view/image/order-source/' . $code . '.svg');
	$failed += !$ok;
	echo ($ok ? 'ok   ' : 'FAIL ') . "icon for $code" . PHP_EOL;
}
exit($failed ? 1 : 0);
