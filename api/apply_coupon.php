<?php
/**
 * api/apply_coupon.php
 * Tables used: `coupons`
 * Validates and binds a promotional coupon code to the authenticated customer's checkout session.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';

if (!is_customer_logged_in()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'requires_login' => true,
        'message_en' => 'Please sign in first to apply coupon codes.',
        'message_gu' => 'કૂપન કોડ વાપરવા માટે પહેલાં લોગિન કરો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message_en' => 'Invalid security token. Refresh the page and try again.', 'message_gu' => 'સુરક્ષા ટોકન અમાન્ય છે. પેજ રિફ્રેશ કરીને ફરી પ્રયાસ કરો.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) $data = $_POST;

$restore = ($data['action'] ?? '') === 'restore';
$code = strtoupper(trim((string)($data['code'] ?? '')));
$subtotal = max(0, floatval($data['subtotal'] ?? 0));

if ($restore) {
    $session_coupon = $_SESSION['applied_coupon'] ?? null;
    if (!is_array($session_coupon) || empty($session_coupon['code'])) {
        echo json_encode(['success' => true, 'applied' => false, 'discount_amount' => 0, 'code' => ''], JSON_UNESCAPED_UNICODE);
        exit();
    }
    $code = strtoupper(trim((string)$session_coupon['code']));
} elseif ($code === '') {
    $removed_code = (string)(($_SESSION['applied_coupon']['code'] ?? ''));
    unset($_SESSION['applied_coupon']);
    if ($removed_code !== '') log_customer_activity('coupon_removed', 'Customer removed an applied coupon.', current_customer_id(), ['code' => $removed_code], null);
    echo json_encode(['success' => true, 'applied' => false, 'discount_amount' => 0, 'code' => '', 'message_en' => 'Coupon cleared.', 'message_gu' => 'કૂપન દૂર કર્યું.'], JSON_UNESCAPED_UNICODE);
    exit();
} else {
    unset($_SESSION['applied_coupon']);
}

$conn = get_db_connection();
if (!$conn) {
    echo json_encode(['success' => false, 'message_en' => 'Database offline.', 'message_gu' => 'ડેટાબેઝ ઓફલાઇન છે.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$st = $conn->prepare("SELECT * FROM `coupons` WHERE `code` = ? AND `is_active` = 1 LIMIT 1");
$st->bind_param('s', $code);
$st->execute();
$c = $st->get_result()->fetch_assoc();
$st->close();

if (!$c) {
    if ($restore) unset($_SESSION['applied_coupon']);
    echo json_encode(['success' => false, 'message_en' => 'Invalid or inactive coupon code.', 'message_gu' => 'અમાન્ય અથવા નિષ્ક્રિય કૂપન કોડ.'], JSON_UNESCAPED_UNICODE);
    exit();
}
$used_stmt = $conn->prepare("SELECT COUNT(*) AS redemption_count FROM `orders` WHERE `coupon_code` = ? AND `customer_phone` = ?");
if (!$used_stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message_en' => 'Could not check this coupon. Please retry.', 'message_gu' => 'આ કૂપન ચકાસી શકાયું નથી. કૃપા કરીને ફરી પ્રયાસ કરો.'], JSON_UNESCAPED_UNICODE);
    exit();
}
$customer_phone = current_customer_phone();
$coupon_code = (string)$c['code'];
$used_stmt->bind_param('ss', $coupon_code, $customer_phone);
if (!$used_stmt->execute()) {
    $used_stmt->close();
    http_response_code(500);
    echo json_encode(['success' => false, 'message_en' => 'Could not check this coupon. Please retry.', 'message_gu' => 'આ કૂપન ચકાસી શકાયું નથી. કૃપા કરીને ફરી પ્રયાસ કરો.'], JSON_UNESCAPED_UNICODE);
    exit();
}
$redemption = $used_stmt->get_result()->fetch_assoc();
$used_stmt->close();
if (intval($redemption['redemption_count'] ?? 0) > 0) {
    unset($_SESSION['applied_coupon']);
    http_response_code(409);
    echo json_encode([
        'success' => false,
        'message_en' => 'You have already used this coupon.',
        'message_gu' => 'તમે આ કૂપનનો અગાઉ ઉપયોગ કરી લીધો છે.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}
if (!empty($c['expires_at']) && strtotime($c['expires_at'] . ' 23:59:59') < time()) {
    if ($restore) unset($_SESSION['applied_coupon']);
    echo json_encode(['success' => false, 'message_en' => 'This coupon has expired.', 'message_gu' => 'આ કૂપન ની મુદત પૂરી થઈ ગઈ છે.'], JSON_UNESCAPED_UNICODE);
    exit();
}
if (intval($c['used_count']) >= intval($c['max_uses'])) {
    if ($restore) unset($_SESSION['applied_coupon']);
    echo json_encode(['success' => false, 'message_en' => 'This coupon usage limit has been reached.', 'message_gu' => 'આ કૂપન ની મર્યાદા પૂરી થઈ ગઈ છે.'], JSON_UNESCAPED_UNICODE);
    exit();
}
if ($subtotal < floatval($c['min_order_amount'])) {
    if ($restore) unset($_SESSION['applied_coupon']);
    $min = number_format(floatval($c['min_order_amount']), 0);
    echo json_encode([
        'success' => false,
        'message_en' => "Minimum order ₹{$min} required for {$code}.",
        'message_gu' => "{$code} માટે ઓછામાં ઓછો ₹" . to_gu_digits($min) . " નો ઓર્ડર જરૂરી છે."
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$discount = ($c['discount_type'] === 'percent')
    ? round($subtotal * (floatval($c['discount_value']) / 100), 2)
    : min($subtotal, floatval($c['discount_value']));

$_SESSION['applied_coupon'] = [
    'id' => intval($c['id']),
    'code' => $c['code'],
    'discount_type' => $c['discount_type'],
    'discount_value' => floatval($c['discount_value']),
    'min_order_amount' => floatval($c['min_order_amount'])
];
if ($restore) {
    log_customer_activity('coupon_viewed', 'Customer restored an applied coupon during checkout.', current_customer_id(), null, ['code' => $coupon_code]);
} else {
    log_customer_activity('coupon_applied', 'Customer applied a coupon during checkout.', current_customer_id(), null, ['code' => $coupon_code]);
}

echo json_encode([
    'success' => true,
    'applied' => true,
    'code' => $c['code'],
    'discount_amount' => $discount,
    'message_en' => "Coupon {$c['code']} applied! Saved ₹" . number_format($discount, 2),
    'message_gu' => "કૂપન {$c['code']} લાગુ પડ્યું! ₹" . to_gu_digits(number_format($discount, 2)) . " બચત!"
], JSON_UNESCAPED_UNICODE);
