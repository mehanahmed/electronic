<?php
// Run: php tests/admin_permission_method_test.php  (CLI only; exits silently if requested over the web)
if (PHP_SAPI !== 'cli') exit;

class Controller {}
require __DIR__ . '/../admin/controller/startup/permission.php';

$name = new ReflectionMethod('ControllerStartupPermission', 'methodName');
$name->setAccessible(true);

// spellings that PHP runs as delete()/add()/copy() must be checked as those methods
$cases = array(
	'delete'   => 'delete',
	'Delete'   => 'delete',
	'DELETE'   => 'delete',
	'de.lete'  => 'delete',
	'de-lete'  => 'delete',
	'ADD'      => 'add',
	'Co%py'    => 'copy',
	'edit'     => 'edit',
	''         => '',
);

$failed = 0;
foreach ($cases as $in => $want) {
	$got = $name->invoke(null, $in);
	$ok = $got === $want;
	$failed += !$ok;
	echo ($ok ? 'ok   ' : 'FAIL ') . var_export($in, true) . ' -> ' . var_export($got, true) . PHP_EOL;
}
exit($failed ? 1 : 0);
