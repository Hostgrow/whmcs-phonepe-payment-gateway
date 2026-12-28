<?php
/** PhonePe: create the payment and send the customer to the PhonePe page. */
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';
require_once __DIR__ . '/../phonepe.php';

$module = 'phonepe';
$gw = getGatewayVariables($module);
if (empty($gw['type'])) {
    die('Module Not Activated');
}
$invoiceId = (int) (isset($_POST['invoiceid']) ? $_POST['invoiceid'] : (isset($_GET['invoiceid']) ? $_GET['invoiceid'] : 0));
$ctx = PgHelper::startContext($gw, $module, $invoiceId, array('INR'));

if (!PgHelper::setting($gw, 'clientId') || !PgHelper::setting($gw, 'clientSecret')) {
    PgHelper::errorPage($gw, $invoiceId, 'This payment method is not configured yet. Please contact support.',
        'PhonePe Client ID / Client Secret is not set in Payment Gateways settings.');
}
list($token, $err) = phonepe_token($gw);
if (!$token) {
    PgHelper::errorPage($gw, $invoiceId, $err);
}

$orderId = PgHelper::makeOrderId($invoiceId);
$r = PgHelper::http('POST', phonepe_urls($gw)['pay'], json_encode(array(
    'merchantOrderId' => $orderId,
    'amount' => PgHelper::toMinor($ctx['amount'], 'INR'),         // paise
    'expireAfter' => 1200,
    'metaInfo' => array('udf1' => (string) $invoiceId),
    'paymentFlow' => array(
        'type' => 'PG_CHECKOUT',
        'message' => $ctx['description'],
        'merchantUrls' => array('redirectUrl' => PgHelper::callbackUrl($gw, $module, array('order' => $orderId))),
    ),
)), array('Content-Type: application/json', 'Authorization: O-Bearer ' . $token), null, array($module, 'create_payment', array($token)));

if (!in_array($r['code'], array(200, 201), true) || empty($r['json']['redirectUrl'])) {
    PgHelper::errorPage($gw, $invoiceId, PgHelper::apiError($r, 'Unable to start the PhonePe payment'));
}
PgHelper::redirect($r['json']['redirectUrl']);
