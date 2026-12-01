<?php
// Run: php tests/sslcommerz_payment_test.php  (CLI only; exits silently if requested over the web)
if (PHP_SAPI !== 'cli') exit;

class Controller {}
require __DIR__ . '/../catalog/controller/extension/payment/SSLCommerce.php';

$check = new ReflectionMethod('ControllerExtensionPaymentSSLCommerce', 'paymentMatchesOrder');
$check->setAccessible(true);
$paid = function ($result, $order_id = 1001, $total = 42000.0, $currency = 'BDT') use ($check) {
	return $check->invoke(null, $result, $order_id, $total, $currency);
};
$valid = function (array $override = array()) {
	return (object)array_merge(array('status' => 'VALID', 'tran_id' => '1001', 'currency_type' => 'BDT', 'currency_amount' => '42000.00'), $override);
};

$cases = array(
	'full payment for this order'       => array($paid($valid()), true),
	'VALIDATED status also counts'      => array($paid($valid(array('status' => 'VALIDATED'))), true),
	'underpaid (form amount edited)'    => array($paid($valid(array('currency_amount' => '1.00'))), false),
	'valid payment of another order'    => array($paid($valid(array('tran_id' => '999'))), false),
	'other currency'                    => array($paid($valid(array('currency_type' => 'USD'))), false),
	'gateway says FAILED'               => array($paid($valid(array('status' => 'FAILED'))), false),
	'gateway unreachable / bad JSON'    => array($paid(null), false),
	'raw string instead of object'      => array($paid('{"status":"VALID"}'), false),
	'missing fields'                    => array($paid((object)array('status' => 'VALID')), false),
);

$clean = new ReflectionMethod('ControllerExtensionPaymentSSLCommerce', 'cleanValId');
$clean->setAccessible(true);
$cases += array(
	'real val_id kept'                  => array($clean->invoke(null, '2311301234567AbCdEf'), '2311301234567AbCdEf'),
	'url-encoded val_id kept'           => array($clean->invoke(null, '%32%33ab'), '23ab'),
	'own Store_Id smuggled in dropped'  => array($clean->invoke(null, 'XYZ&Store_Id=evil&Store_Passwd=x#'), ''),
	'encoded smuggling dropped'         => array($clean->invoke(null, 'XYZ%26Store_Id%3Devil'), ''),
	'array instead of string dropped'   => array($clean->invoke(null, array('x')), ''),
);

$failed = 0;
foreach ($cases as $name => list($got, $want)) {
	$ok = $got === $want;
	$failed += !$ok;
	echo ($ok ? 'ok   ' : 'FAIL ') . $name . PHP_EOL;
}
exit($failed ? 1 : 0);
