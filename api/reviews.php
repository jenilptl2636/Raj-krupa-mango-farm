<?php
/**
 * api/reviews.php
 * Tables used: `product_reviews`, `orders`
 * Verified Buyer Reviews API:
 * - Only logged-in customers who actually purchased `product_id` (in `orders`) can submit.
 * - Supports Star Rating (1-5), Comment, and safe Photo Upload (`uploads/reviews/`).
 * - Requires Admin Approval (`status = 'pending'`) before appearing publicly.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';

if (!is_customer_logged_in()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'requires_login' => true,
        'message_en' => 'Please login first to submit a product review.',
        'message_gu' => 'રિવ્યુ આપવા માટે પહેલાં લોગિન કરો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message_en' => 'Invalid security request.',
        'message_gu' => 'અમાન્ય સુરક્ષા વિનંતી.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$cid = current_customer_id();
$phone = current_customer_phone();
$cname = current_customer_name();
$pid = intval($_POST['product_id'] ?? 0);
$rating = max(1, min(5, intval($_POST['rating'] ?? 5)));
$comment = trim((string)($_POST['review_text'] ?? ''));

if ($pid <= 0 || strlen($comment) < 5) {
    echo json_encode([
        'success' => false,
        'message_en' => 'Select a valid product and write at least 5 characters.',
        'message_gu' => 'માન્ય ઉત્પાદન પસંદ કરો અને ઓછામાં ઓછા ૫ અક્ષરનો રિવ્યુ લખો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$conn = get_db_connection();
if (!$conn) {
    echo json_encode(['success' => false, 'message_en' => 'Database offline.', 'message_gu' => 'ડેટાબેઝ ઓફલાઇન છે.'], JSON_UNESCAPED_UNICODE);
    exit();
}

// Verify that this customer purchased this product in `orders`
$matched_order_id = 0;
$o_stmt = $conn->prepare("SELECT `id`, `order_items`, `order_status` FROM `orders` WHERE `customer_phone` = ? AND `is_deleted` = 0 AND `order_status` != 'Cancelled' ORDER BY `id` DESC");
$o_stmt->bind_param('s', $phone);
$o_stmt->execute();
$ores = $o_stmt->get_result();
while ($orow = $ores->fetch_assoc()) {
    $items = json_decode((string)$orow['order_items'], true) ?: [];
    foreach ($items as $it) {
        if (intval($it['id'] ?? 0) === $pid) {
            $matched_order_id = intval($orow['id']);
            break 2;
        }
    }
}
$o_stmt->close();

if ($matched_order_id <= 0) {
    echo json_encode([
        'success' => false,
        'message_en' => 'Only verified customers who purchased this product can submit a review.',
        'message_gu' => 'ફક્ત આ વસ્તુ ખરીદનાર વેરિફાઈડ ગ્રાહકો જ રિવ્યુ આપી શકે છે.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Handle optional review photo securely
$photo_path = null;
if (!empty($_FILES['photo'])) {
    $up = secure_save_uploaded_image($_FILES['photo'], 'reviews');
    if ($up['ok']) {
        $photo_path = $up['path'];
    } elseif (empty($up['empty'])) {
        echo json_encode([
            'success' => false,
            'message_en' => $up['error'],
            'message_gu' => 'ફોટો અપલોડ ભૂલ: માત્ર JPG/PNG/WEBP (૩ MB સુધી) માન્ય છે.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

$ins = $conn->prepare("INSERT INTO `product_reviews` (`product_id`, `customer_id`, `order_id`, `customer_name`, `rating`, `review_text`, `photo_url`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
$ins->bind_param('iiisiss', $pid, $cid, $matched_order_id, $cname, $rating, $comment, $photo_path);
$ok = $ins->execute();
$ins->close();
if ($ok) log_customer_activity('review_added', 'Verified-buyer product review submitted for moderation.', $cid, null, ['product_id' => $pid, 'order_id' => $matched_order_id, 'rating' => $rating]);

echo json_encode([
    'success' => $ok,
    'message_en' => $ok ? 'Thank you! Your review has been submitted and is awaiting Admin approval.' : 'Failed to save review.',
    'message_gu' => $ok ? 'આભાર! તમારો રિવ્યુ સબમિટ થયો છે અને એડમિન મંજૂરી બાદ પ્રકાશિત થશે.' : 'રિવ્યુ સેવ થઈ શક્યો નથી.'
], JSON_UNESCAPED_UNICODE);
