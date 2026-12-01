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

// which orders a payment notice may still confirm (1 = Pending in this shop's settings)
$awaiting = new ReflectionMethod('ControllerExtensionPaymentSSLCommerce', 'awaitingPayment');
$awaiting->setAccessible(true);
$cases += array(
	'unconfirmed order (0) awaits payment'      => array($awaiting->invoke(null, '0', '1'), true),
	'old Pending card order awaits payment'     => array($awaiting->invoke(null, 1, 1), true),
	'Processing order is not touched again'     => array($awaiting->invoke(null, 2, 1), false),
	'Canceled order is not reopened'            => array($awaiting->invoke(null, 7, 1), false),
);

// risky payments go to review, others to paid (2 = paid status, 10 = risk status)
$status = new ReflectionMethod('ControllerExtensionPaymentSSLCommerce', 'paidStatusFor');
$status->setAccessible(true);
$cases += array(
	'normal payment -> paid status'             => array($status->invoke(null, '0', 2, 10), 2),
	'risky payment (string 1) -> review status' => array($status->invoke(null, '1', 2, 10), 10),
	'risky payment (int 1) -> review status'    => array($status->invoke(null, 1, 2, 10), 10),
	'missing risk level -> paid status'         => array($status->invoke(null, null, 2, 10), 2),
);

// the checkout form must not carry the store password or anything derived from it
$form = file_get_contents(__DIR__ . '/../catalog/view/theme/default/template/extension/payment/SSLCommerce.twig');
$page = file_get_contents(__DIR__ . '/../catalog/controller/extension/payment/SSLCommerce.php');
$index = substr($page, strpos($page, 'function index()'), strpos($page, 'function sendrequest()') - strpos($page, 'function index()'));
$cases += array(
	'form has no verify_sign / verify_key'      => array(preg_match('/verify_(sign|key)|passw/i', $form), 0),
	'index() does not read the password'        => array(strpos($index, 'payment_SSLCommerce_password'), false),
);

$failed = 0;
foreach ($cases as $name => list($got, $want)) {
	$ok = $got === $want;
	$failed += !$ok;
	echo ($ok ? 'ok   ' : 'FAIL ') . $name . PHP_EOL;
}
exit($failed ? 1 : 0);
