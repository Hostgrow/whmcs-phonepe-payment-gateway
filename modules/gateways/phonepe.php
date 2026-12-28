<?php
/**
 * PhonePe Standard Checkout v2 (hosted page) — WHMCS payment gateway module.
 * Flow: Pay Now -> pay.php (OAuth token + pay API) -> PhonePe page -> callback/phonepe.php (order status API) -> invoice paid.
 *
 * @author Hostgrow
 */
if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}
require_once __DIR__ . '/phonepe/pg_helper.php';

function phonepe_MetaData()
{
    return array('DisplayName' => 'PhonePe', 'APIVersion' => '1.1', 'DisableLocalCreditCardInput' => true, 'TokenisedStorage' => false);
}

function phonepe_config()
{
    return array(
        'FriendlyName' => array('Type' => 'System', 'Value' => 'PhonePe'),
        'clientId' => array('FriendlyName' => 'Client ID', 'Type' => 'text', 'Size' => '40',
            'Description' => 'PhonePe Business Dashboard → Developer Settings. Sandbox and Live credentials are different.'),
        'clientSecret' => array('FriendlyName' => 'Client Secret', 'Type' => 'password', 'Size' => '50'),
        'clientVersion' => array('FriendlyName' => 'Client Version', 'Type' => 'text', 'Size' => '5', 'Default' => '1'),
        'testMode' => array('FriendlyName' => 'Test Mode (Sandbox)', 'Type' => 'yesno',
            'Description' => 'Tick to use the api-preprod sandbox. Untick and enter Live credentials to go live.'),
        'note' => array('FriendlyName' => 'Note', 'Type' => 'System',
            'Value' => 'INR only. Ask PhonePe to whitelist your WHMCS domain before going live.'),
    );
}

function phonepe_link($params)
{
    return PgHelper::linkForm($params, 'phonepe', 'Pay Now (PhonePe / UPI)');
}

/** Sandbox / Live URLs */
function phonepe_urls(array $gw)
{
    if (PgHelper::isTest($gw)) {
        return array(
            'auth' => 'https://api-preprod.phonepe.com/apis/pg-sandbox/v1/oauth/token',
            'pay' => 'https://api-preprod.phonepe.com/apis/pg-sandbox/checkout/v2/pay',
            'status' => 'https://api-preprod.phonepe.com/apis/pg-sandbox/checkout/v2/order/%s/status',
        );
    }
    return array(
        'auth' => 'https://api.phonepe.com/apis/identity-manager/v1/oauth/token',
        'pay' => 'https://api.phonepe.com/apis/pg/checkout/v2/pay',
        'status' => 'https://api.phonepe.com/apis/pg/checkout/v2/order/%s/status',
    );
}

/** OAuth access token. Returns array(token, errorMessage) */
function phonepe_token(array $gw)
{
    $secret = PgHelper::setting($gw, 'clientSecret');
    $r = PgHelper::http('POST', phonepe_urls($gw)['auth'], http_build_query(array(
        'grant_type' => 'client_credentials',
        'client_id' => PgHelper::setting($gw, 'clientId'),
        'client_secret' => $secret,
        'client_version' => PgHelper::setting($gw, 'clientVersion', '1'),
    )), array('Content-Type: application/x-www-form-urlencoded'), null, array('phonepe', 'oauth_token', array($secret)));
    if ($r['code'] === 200 && !empty($r['json']['access_token'])) {
        return array($r['json']['access_token'], '');
    }
    return array('', PgHelper::apiError($r, 'PhonePe authentication failed'));
}
