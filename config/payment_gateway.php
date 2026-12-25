<?php
/**
 * config/payment_gateway.php
 * Tables used: `settings`, `payments`, `orders`
 * Secure UPI / Payment Gateway Integration Layer:
 * Supports Direct Merchant UPI (`jenilpatel9089@oksbi` / 9904200283) AND signature verification
 * for Razorpay / Webhook providers. Payments remain `Pending` until gateway signature succeeds
 * or verified against the actual bank statement by Owner/Admin.
 */
require_once __DIR__ . '/database.php';

function get_payment_gateway_config($conn = null) {
    $db = $conn ?: get_db_connection();
    return [
        'provider' => strtolower(trim((string)get_setting_value('pg_provider', 'upi_direct', $db))),
        'key_id' => trim((string)get_setting_value('pg_key_id', '', $db)),
        'key_secret' => trim((string)get_setting_value('pg_key_secret', '', $db)),
        'upi_id' => trim((string)get_setting_value('upi_id', 'jenilpatel9089@oksbi', $db)),
        'upi_qr_image_url' => trim((string)get_setting_value('upi_qr_image_url', '', $db))
    ];
}

/**
 * Verifies an online Payment Gateway signature (e.g. Razorpay HMAC SHA256 or Webhook token).
 * Never auto-approves unverified manual UTR entries without provider verification or Admin audit.
 */
function verify_gateway_payment_signature($provider_order_id, $provider_payment_id, $signature, $conn = null) {
    $cfg = get_payment_gateway_config($conn);
    if ($cfg['provider'] === 'razorpay' && $cfg['key_secret'] !== '' && $signature !== '') {
        $expected = hash_hmac('sha256', $provider_order_id . '|' . $provider_payment_id, $cfg['key_secret']);
        return hash_equals($expected, (string)$signature);
    }
    if ($cfg['provider'] === 'webhook' && $cfg['key_secret'] !== '' && $signature !== '') {
        $expected = hash_hmac('sha256', $provider_payment_id, $cfg['key_secret']);
        return hash_equals($expected, (string)$signature);
    }
    return false;
}
