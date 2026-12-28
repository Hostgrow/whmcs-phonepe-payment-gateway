<?php
/**
 * PhonePe return URL: the customer comes back here (?order=INV..).
 * The URL is not trusted: state and amount are confirmed with the PhonePe Order Status API.
 */
require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';
require_once __DIR__ . '/../phonepe.php';

$module = 'phonepe';
$gw = getGatewayVariables($module);
if (empty($gw['type'])) {
    die('Module Not Activated');
}
$orderId = isset($_GET['order']) ? trim($_GET['order']) : (isset($_POST['order']) ? trim($_POST['order']) : '');
$invoiceId = PgHelper::invoiceFromOrderId($orderId);
if (!$invoiceId) {
    logTransaction($gw['name'], $_REQUEST, 'Error: invalid order id');
    PgHelper::finish($gw, 0, 'failed');
}

list($token, $err) = phonepe_token($gw);
if (!$token) {
    logTransaction($gw['name'], array('order' => $orderId, 'error' => $err), 'Error: auth');
    PgHelper::finish($gw, $invoiceId, null);
}
$r = PgHelper::http('GET', sprintf(phonepe_urls($gw)['status'], rawurlencode($orderId)) . '?details=false', null,
    array('Accept: application/json', 'Authorization: O-Bearer ' . $token), null, array($module, 'order_status', array($token)));
$d = $r['json'];
$state = isset($d['state']) ? $d['state'] : '';

if ($state === 'COMPLETED') {
    $txn = '';
    $mode = '';
    if (!empty($d['paymentDetails']) && is_array($d['paymentDetails'])) {
        foreach ($d['paymentDetails'] as $pd) {
            if (isset($pd['state']) && $pd['state'] === 'COMPLETED') {
                $txn = isset($pd['transactionId']) ? $pd['transactionId'] : '';
                $mode = isset($pd['paymentMode']) ? $pd['paymentMode'] : '';
                break;
            }
        }
    }
    $txn = $txn ?: (isset($d['orderId']) ? $d['orderId'] : $orderId);
    $res = PgHelper::applyPayment($module, $gw, $invoiceId, $txn, PgHelper::fromMinor($d['amount'], 'INR'), 'INR',
        array('merchantOrderId' => $orderId, 'state' => $state, 'transactionId' => $txn, 'paymentMode' => $mode, 'amount' => $d['amount']));
    PgHelper::finish($gw, $invoiceId, $res['ok'] ? 'success' : 'failed');
}
if ($state === 'PENDING') {
    logTransaction($gw['name'], array('merchantOrderId' => $orderId, 'state' => $state), 'Pending');
    PgHelper::finish($gw, $invoiceId, null);
}
logTransaction($gw['name'], array('merchantOrderId' => $orderId, 'response' => $d ?: $r['body']), 'Failure: ' . ($state ?: 'unknown'));
PgHelper::finish($gw, $invoiceId, 'failed');
