<?php
/**
 * api/verify_payment.php
 * Tables used: `payments`, `orders`
 * Records a UPI reference, checks duplicate reuse, optionally accepts payment proof,
 * and binds the submitted reference to the session. Bank settlement is verified manually.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';

if (!is_customer_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'submitted' => false, 'message_en' => 'Please sign in before submitting a UPI reference.', 'message_gu' => 'UPI રેફરન્સ મોકલતાં પહેલાં લોગિન કરો.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$phone = current_customer_phone();
$verified_phone = $_SESSION['verified_phone_' . $phone] ?? null;
if (!$verified_phone || (time() - intval($verified_phone['timestamp'] ?? 0)) > 1800) {
    http_response_code(403);
    echo json_encode(['success' => false, 'submitted' => false, 'message_en' => 'Verify your mobile OTP before submitting a UPI reference.', 'message_gu' => 'UPI રેફરન્સ મોકલતાં પહેલાં મોબાઈલ OTP ચકાસો.'], JSON_UNESCAPED_UNICODE);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'submitted' => false, 'message_en' => 'Invalid security token. Refresh the page and try again.', 'message_gu' => 'સુરક્ષા ટોકન અમાન્ય છે. પેજ રિફ્રેશ કરીને ફરી પ્રયાસ કરો.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$utr = trim((string)($data['utr_number'] ?? $data['transaction_ref'] ?? ''));
$amount = floatval($data['amount'] ?? 0);
$clean_utr = preg_replace('/\s+/', '', strtoupper($utr));

if ($clean_utr === '' || !preg_match('/^[0-9A-Z]{10,22}$/', $clean_utr) || !is_finite($amount) || $amount <= 0) {
    echo json_encode([
        'success' => false,
        'submitted' => false,
        'message_en' => 'Please enter a valid UPI reference using 10-22 letters or digits.',
        'message_gu' => 'કૃપા કરીને ૧૦થી ૨૨ અક્ષર અથવા અંકનો સાચો UPI રેફરન્સ દાખલ કરો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Reject obviously fake sequential/repeated digits (e.g., 111111111111, 123456789012)
if (preg_match('/^(\d)\1{9,}$/', $clean_utr) || in_array($clean_utr, ['123456789012', '012345678901', '987654321098'], true)) {
    echo json_encode([
        'success' => false,
        'submitted' => false,
        'message_en' => 'Rejected invalid test UTR pattern. Enter the real UTR from your UPI payment app.',
        'message_gu' => 'અમાન્ય UTR નંબર. કૃપા કરીને તમારી UPI એપમાંથી સાચો UTR નંબર દાખલ કરો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$conn = get_db_connection();
if (!$conn) {
    http_response_code(503);
    echo json_encode(['success' => false, 'submitted' => false, 'message_en' => 'Payment reference service is temporarily unavailable.', 'message_gu' => 'પેમેન્ટ રેફરન્સ સેવા હાલમાં ઉપલબ્ધ નથી.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$duplicate = false;
$stmt = $conn->prepare("SELECT `id` FROM `payments` WHERE `transaction_ref` = ? AND `payment_status` != 'Failed' LIMIT 1");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'submitted' => false, 'message_en' => 'Could not check this payment reference.', 'message_gu' => 'આ પેમેન્ટ રેફરન્સ તપાસી શકાયો નથી.'], JSON_UNESCAPED_UNICODE);
    exit();
}
$stmt->bind_param('s', $clean_utr);
if (!$stmt->execute()) {
    $stmt->close();
    http_response_code(500);
    echo json_encode(['success' => false, 'submitted' => false, 'message_en' => 'Could not check this payment reference.', 'message_gu' => 'આ પેમેન્ટ રેફરન્સ તપાસી શકાયો નથી.'], JSON_UNESCAPED_UNICODE);
    exit();
}
$duplicate = (bool)$stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$duplicate) {
    $like = '%' . $clean_utr . '%';
    $stmt2 = $conn->prepare("SELECT `id` FROM `orders` WHERE `notes` LIKE ? AND `is_deleted` = 0 LIMIT 1");
    if (!$stmt2) {
        http_response_code(500);
        echo json_encode(['success' => false, 'submitted' => false, 'message_en' => 'Could not check this payment reference.', 'message_gu' => 'આ પેમેન્ટ રેફરન્સ તપાસી શકાયો નથી.'], JSON_UNESCAPED_UNICODE);
        exit();
    }
    $stmt2->bind_param('s', $like);
    if (!$stmt2->execute()) {
        $stmt2->close();
        http_response_code(500);
        echo json_encode(['success' => false, 'submitted' => false, 'message_en' => 'Could not check this payment reference.', 'message_gu' => 'આ પેમેન્ટ રેફરન્સ તપાસી શકાયો નથી.'], JSON_UNESCAPED_UNICODE);
        exit();
    }
    $duplicate = (bool)$stmt2->get_result()->fetch_assoc();
    $stmt2->close();
}

if ($duplicate) {
    echo json_encode([
        'success' => false,
        'submitted' => false,
        'duplicate' => true,
        'message_en' => 'This UTR reference has already been submitted for another order.',
        'message_gu' => 'આ UTR નંબર અગાઉ બીજા ઓર્ડર માટે નોંધાઈ ચૂક્યો છે.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$proof_path = '';
if (!empty($_FILES['proof_image'])) {
    $up = secure_save_uploaded_image($_FILES['proof_image'], 'payments');
    if ($up['ok']) {
        $proof_path = $up['path'];
    } elseif (empty($up['empty'])) {
        echo json_encode([
            'success' => false,
            'submitted' => false,
            'message_en' => $up['error'],
            'message_gu' => 'પેમેન્ટ સ્ક્રીનશોટ અપલોડમાં ભૂલ: માત્ર JPG/PNG/WEBP (૩ MB સુધી) માન્ય છે.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

$_SESSION['submitted_utr_' . $clean_utr] = [
    'utr' => $clean_utr,
    'amount' => $amount,
    'phone' => $phone,
    'proof_image' => $proof_path,
    'timestamp' => time(),
    'submitted' => true
];

$amt_en = number_format($amount, 2);
$amt_gu = to_gu_digits($amt_en);

echo json_encode([
    'success' => true,
    'submitted' => true,
    'utr' => $clean_utr,
    'proof_image' => $proof_path,
    'message_en' => "UTR ({$clean_utr}) recorded for ₹{$amt_en}. Farm team will verify settlement upon receipt.",
    'message_gu' => "₹{$amt_gu} માટે UTR ({$clean_utr}) નોંધાઈ ગયો છે. હવે ઓર્ડર સબમિટ કરો."
], JSON_UNESCAPED_UNICODE);
