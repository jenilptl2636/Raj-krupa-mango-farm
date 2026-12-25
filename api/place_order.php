<?php
/**
 * api/place_order.php
 * Tables used: `orders`, `payments`, `order_tracking_logs`, `products`, `stock_logs`,
 * `inventory_batches`, `inventory_movements`, `order_inventory_reservations`, `warehouses`, `delivery_areas`, `settings`
 * Requires authenticated Customer Account + Phone OTP Verification + Non-Duplicate UTR for UPI QR
 * (Payment stays Pending Verification until confirmed by Admin/Owner — no fake auto-confirmation).
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/notifications_helper.php';

if (!is_customer_logged_in()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'requires_login' => true,
        'message_en' => 'Please login to your customer account before placing an order.',
        'message_gu' => 'ઓર્ડર કરતા પહેલાં કૃપા કરીને તમારા ગ્રાહક ખાતામાં લોગિન કરો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message_en' => 'Invalid security token. Refresh the page and try again.',
        'message_gu' => 'સુરક્ષા ટોકન અમાન્ય છે. પેજ રિફ્રેશ કરીને ફરી પ્રયાસ કરો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    echo json_encode([
        'success' => false,
        'message_en' => 'Invalid JSON request payload.',
        'message_gu' => 'અમાન્ય ઓર્ડર વિગત.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$name = trim((string)($data['name'] ?? current_customer_name()));
$phone = current_customer_phone();
$email = trim((string)($data['email'] ?? ($_SESSION['customer_email'] ?? '')));
$city = trim((string)($data['city'] ?? ''));
$pincode = trim((string)($data['pincode'] ?? ''));
$address = trim((string)($data['address'] ?? ''));
$payment_method = strtoupper(trim((string)($data['payment_method'] ?? 'UPI_QR')));
if (!in_array($payment_method, ['UPI_QR', 'COD'], true)) {
    $payment_method = 'UPI_QR';
}
$utr_ref = preg_replace('/\s+/', '', strtoupper(trim((string)($data['transaction_ref'] ?? ''))));
$items = is_array($data['items'] ?? null) ? $data['items'] : [];
$lang = ($data['lang'] ?? 'en') === 'gu' ? 'gu' : 'en';

if ($name === '' || strlen($phone) !== 10 || $city === '' || !preg_match('/^\d{6}$/', $pincode) || $address === '' || empty($items)) {
    echo json_encode([
        'success' => false,
        'message_en' => 'Please complete your name, city, valid 6-digit PIN code, delivery address, and basket.',
        'message_gu' => 'કૃપા કરીને નામ, શહેર, ૬ અંકનો સાચો પિન કોડ, સરનામું અને બાસ્કેટની વિગતો ભરો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Require verified phone OTP
$sess_phone = $_SESSION['verified_phone_' . $phone] ?? null;
if (!$sess_phone || ($sess_phone['action_type'] ?? '') !== 'checkout' || (time() - intval($sess_phone['timestamp'] ?? 0)) > 1800) {
    echo json_encode([
        'success' => false,
        'requires_otp' => true,
        'message_en' => 'Mobile OTP verification is required to confirm your order.',
        'message_gu' => 'ઓર્ડર કન્ફર્મ કરવા માટે મોબાઈલ OTP ચકાસણી જરૂરી છે.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$proof_image = null;
if ($payment_method === 'UPI_QR') {
    $sess_utr = $_SESSION['submitted_utr_' . $utr_ref] ?? null;
    if ($utr_ref === '' || !$sess_utr || empty($sess_utr['submitted']) || (time() - intval($sess_utr['timestamp'] ?? 0)) > 1800 || ($sess_utr['phone'] ?? '') !== $phone) {
        echo json_encode([
            'success' => false,
            'message_en' => 'Please pay using the Raj Krupa UPI QR and submit your UPI reference first.',
            'message_gu' => 'પહેલાં UPI QR પર પેમેન્ટ કરીને UPI રેફરન્સ દાખલ કરો.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    $proof_image = !empty($sess_utr['proof_image']) ? $sess_utr['proof_image'] : null;
}

$conn = get_db_connection();
if (!$conn) {
    echo json_encode([
        'success' => false,
        'message_en' => 'Database connection offline.',
        'message_gu' => 'ડેટાબેઝ કનેક્શન ઉપલબ્ધ નથી.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$validated_items = [];
$subtotal = 0.00;
foreach ($items as $it) {
    $pid = intval($it['id'] ?? 0);
    $qty = max(1, intval($it['quantity'] ?? 1));
    $p_stmt = $conn->prepare("SELECT `id`, `name_en`, `name_gu`, `weight`, `price`, `stock`, `image_url`, `is_available`, `is_deleted` FROM `products` WHERE `id` = ? LIMIT 1");
    $p_stmt->bind_param('i', $pid);
    $p_stmt->execute();
    $p_row = $p_stmt->get_result()->fetch_assoc();
    $p_stmt->close();

    if (!$p_row || intval($p_row['is_deleted']) === 1 || intval($p_row['is_available']) === 0) {
        echo json_encode([
            'success' => false,
            'message_en' => 'One of your basket items is no longer available.',
            'message_gu' => 'તમારી એક વસ્તુ હાલમાં ઉપલબ્ધ નથી.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    if (intval($p_row['stock']) < $qty) {
        echo json_encode([
            'success' => false,
            'message_en' => "Insufficient stock for {$p_row['name_en']} ({$p_row['stock']} boxes remaining).",
            'message_gu' => "{$p_row['name_gu']} માટે પૂરતો સ્ટોક ઉપલબ્ધ નથી."
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    $price = floatval($p_row['price']);
    $subtotal += $price * $qty;
    $validated_items[] = [
        'id' => intval($p_row['id']),
        'name' => $p_row['name_en'],
        'name_en' => $p_row['name_en'],
        'name_gu' => $p_row['name_gu'],
        'price' => $price,
        'weight' => $p_row['weight'],
        'image' => $p_row['image_url'],
        'quantity' => $qty,
        'stock_before' => intval($p_row['stock'])
    ];
}

$d_stmt = $conn->prepare("SELECT `city_name`, `delivery_charge` FROM `delivery_areas` WHERE `pincode` = ? AND `is_active` = 1 LIMIT 1");
if (!$d_stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message_en' => 'Could not confirm delivery availability.', 'message_gu' => 'ડિલિવરી ઉપલબ્ધતા ચકાસી શકાઈ નથી.'], JSON_UNESCAPED_UNICODE);
    exit();
}
$d_stmt->bind_param('s', $pincode);
$d_stmt->execute();
$d_row = $d_stmt->get_result()->fetch_assoc();
$d_stmt->close();
if (!$d_row) {
    echo json_encode([
        'success' => false,
        'message_en' => 'Delivery is not available for this PIN code. Contact farm support before ordering.',
        'message_gu' => 'આ પિન કોડ પર ડિલિવરી ઉપલબ્ધ નથી. ઓર્ડર કરતાં પહેલાં ફાર્મનો સંપર્ક કરો.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}
$delivery_charge = floatval($d_row['delivery_charge']);
$city = (string)$d_row['city_name'];

$gst_enabled = get_setting_value('gst_enabled', '0', $conn) === '1';
$gst_rate = $gst_enabled ? max(0, floatval(get_setting_value('gst_rate', '0', $conn))) : 0;
$gst_amount = round($subtotal * ($gst_rate / 100), 2);
$discount_amount = 0.00;
$coupon_code = '';
$sess_coupon = $_SESSION['applied_coupon'] ?? null;
if (is_array($sess_coupon) && !empty($sess_coupon['code'])) {
    $coupon_code = strtoupper(trim((string)$sess_coupon['code']));
    $coupon_stmt = $conn->prepare("SELECT `code`,`discount_type`,`discount_value`,`min_order_amount`,`max_uses`,`used_count`,`expires_at` FROM `coupons` WHERE `code` = ? AND `is_active` = 1 LIMIT 1");
    if (!$coupon_stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message_en' => 'Could not validate the coupon. Please retry.', 'message_gu' => 'કૂપન ચકાસી શકાયું નથી. કૃપા કરીને ફરી પ્રયાસ કરો.'], JSON_UNESCAPED_UNICODE);
        exit();
    }
    $coupon_stmt->bind_param('s', $coupon_code);
    if (!$coupon_stmt->execute()) {
        $coupon_stmt->close();
        http_response_code(500);
        echo json_encode(['success' => false, 'message_en' => 'Could not validate the coupon. Please retry.', 'message_gu' => 'કૂપન ચકાસી શકાયું નથી. કૃપા કરીને ફરી પ્રયાસ કરો.'], JSON_UNESCAPED_UNICODE);
        exit();
    }
    $coupon = $coupon_stmt->get_result()->fetch_assoc();
    $coupon_stmt->close();

    $coupon_expired = $coupon && !empty($coupon['expires_at']) && strtotime($coupon['expires_at'] . ' 23:59:59') < time();
    $coupon_used_up = $coupon && intval($coupon['used_count']) >= intval($coupon['max_uses']);
    $coupon_minimum_not_met = $coupon && $subtotal < floatval($coupon['min_order_amount']);
    if (!$coupon || $coupon_expired || $coupon_used_up || $coupon_minimum_not_met) {
        unset($_SESSION['applied_coupon']);
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'coupon_invalid' => true,
            'message_en' => 'Your coupon is no longer available for this order. Recheck the basket and apply a valid coupon again.',
            'message_gu' => 'આ ઓર્ડર માટે કૂપન હવે ઉપલબ્ધ નથી. બાસ્કેટ તપાસીને માન્ય કૂપન ફરી લાગુ કરો.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $coupon_code = $coupon['code'];
    $discount_amount = ($coupon['discount_type'] === 'percent')
        ? round($subtotal * (floatval($coupon['discount_value']) / 100), 2)
        : min($subtotal, floatval($coupon['discount_value']));
}
$grand_total = max(0, $subtotal + $gst_amount - $discount_amount + $delivery_charge);

if ($payment_method === 'UPI_QR') {
    if (abs(floatval($sess_utr['amount'] ?? 0) - $grand_total) > 0.01) {
        echo json_encode([
            'success' => false,
            'message_en' => 'Your order total changed after the UPI reference was submitted. Recheck delivery, pay the updated total, and submit the reference again.',
            'message_gu' => 'UPI રેફરન્સ મોકલ્યા પછી ઓર્ડરની રકમ બદલાઈ છે. ડિલિવરી ફરી તપાસી, નવી રકમ ચૂકવી અને રેફરન્સ ફરી મોકલો.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    $dup_stmt = $conn->prepare("SELECT `id` FROM `payments` WHERE `transaction_ref` = ? AND `payment_status` != 'Failed' LIMIT 1");
    $dup_stmt->bind_param('s', $utr_ref);
    $dup_stmt->execute();
    $dup = $dup_stmt->get_result()->fetch_assoc();
    $dup_stmt->close();
    if ($dup) {
        echo json_encode([
            'success' => false,
            'message_en' => 'This UTR number has already been used.',
            'message_gu' => 'આ UTR નંબર અગાઉ વપરાઈ ચૂક્યો છે.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

mysqli_begin_transaction($conn);

try {
    if ($coupon_code !== '') {
        $customer_lock = $conn->prepare("SELECT `id` FROM `customers` WHERE `phone` = ? FOR UPDATE");
        if (!$customer_lock) {
            throw new RuntimeException('Could not lock the customer account for coupon validation.');
        }
        $customer_lock->bind_param('s', $phone);
        if (!$customer_lock->execute() || !$customer_lock->get_result()->fetch_assoc()) {
            $customer_lock->close();
            throw new RuntimeException('Could not confirm the customer account for coupon validation.');
        }
        $customer_lock->close();

        $redemption_check = $conn->prepare("SELECT COUNT(*) AS redemption_count FROM `orders` WHERE `coupon_code` = ? AND `customer_phone` = ?");
        if (!$redemption_check) {
            throw new RuntimeException('Could not check the customer coupon limit.');
        }
        $redemption_check->bind_param('ss', $coupon_code, $phone);
        if (!$redemption_check->execute()) {
            $redemption_check->close();
            throw new RuntimeException('Could not check the customer coupon limit.');
        }
        $redemption = $redemption_check->get_result()->fetch_assoc();
        $redemption_check->close();
        if (intval($redemption['redemption_count'] ?? 0) > 0) {
            mysqli_rollback($conn);
            unset($_SESSION['applied_coupon']);
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'coupon_invalid' => true,
                'message_en' => 'You have already used this coupon.',
                'message_gu' => 'તમે આ કૂપનનો અગાઉ ઉપયોગ કરી લીધો છે.'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }
    }

    $tracking_id = 'RKM-' . date('Y') . '-' . random_int(1000, 9999);
    for ($i = 0; $i < 5; $i++) {
        $chk = $conn->prepare("SELECT `id` FROM `orders` WHERE `tracking_id` = ? LIMIT 1");
        $chk->bind_param('s', $tracking_id);
        $chk->execute();
        $ex = $chk->get_result()->fetch_assoc();
        $chk->close();
        if (!$ex) break;
        $tracking_id = 'RKM-' . date('Y') . '-' . random_int(1000, 9999);
    }

    $items_json = json_encode($validated_items, JSON_UNESCAPED_UNICODE);
    // UTR submission is not bank verification; payment stays pending for manual settlement checks.
    $pay_status = 'Pending';
    $ord_status = 'Order Placed';
    $notes = ($payment_method === 'UPI_QR') ? ("UPI UTR: {$utr_ref} (Awaiting Bank Verification)") : 'Cash on Delivery';

    $o_stmt = $conn->prepare("INSERT INTO `orders` (`tracking_id`, `customer_name`, `customer_phone`, `customer_email`, `delivery_address`, `city`, `pincode`, `order_items`, `total_amount`, `discount_amount`, `coupon_code`, `delivery_charge`, `payment_method`, `payment_status`, `order_status`, `notes`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $o_stmt->bind_param('ssssssssddsdssss', $tracking_id, $name, $phone, $email, $address, $city, $pincode, $items_json, $grand_total, $discount_amount, $coupon_code, $delivery_charge, $payment_method, $pay_status, $ord_status, $notes);
    $o_stmt->execute();
    $order_id = $o_stmt->insert_id;
    $o_stmt->close();

    $invoice_no = 'RK-' . date('Y') . '-' . str_pad(strval($order_id), 6, '0', STR_PAD_LEFT);
    $iu = $conn->prepare("UPDATE `orders` SET `invoice_no` = ? WHERE `id` = ?");
    $iu->bind_param('si', $invoice_no, $order_id);
    $iu->execute();
    $iu->close();

    $p_ins = $conn->prepare("INSERT INTO `payments` (`order_id`, `tracking_id`, `payment_method`, `transaction_ref`, `amount`, `payment_status`, `proof_image`) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $p_ins->bind_param('isssdss', $order_id, $tracking_id, $payment_method, $utr_ref, $grand_total, $pay_status, $proof_image);
    $p_ins->execute();
    $p_ins->close();

    $loc = 'Raj Krupa Web Portal';
    $t_note = "Order placed by {$name} (+91-{$phone}) for {$city}. Invoice No: {$invoice_no}." . ($payment_method === 'UPI_QR' ? " UTR {$utr_ref} submitted for verification." : '');
    $t_ins = $conn->prepare("INSERT INTO `order_tracking_logs` (`order_id`, `tracking_id`, `status`, `location`, `notes`) VALUES (?, ?, ?, ?, ?)");
    $t_ins->bind_param('issss', $order_id, $tracking_id, $ord_status, $loc, $t_note);
    $t_ins->execute();
    $t_ins->close();

    $stk_lock = $conn->prepare("SELECT `stock`, `is_available`, `is_deleted` FROM `products` WHERE `id` = ? FOR UPDATE");
    $stk_upd = $conn->prepare("UPDATE `products` SET `stock` = `stock` - ?, `sold_count` = `sold_count` + ? WHERE `id` = ? AND `stock` >= ?");
    $log_stk = $conn->prepare("INSERT INTO `stock_logs` (`product_id`, `change_type`, `quantity_change`, `stock_before`, `stock_after`, `reference_note`, `created_by`) VALUES (?, 'sale', ?, ?, ?, ?, ?)");
    if (!$stk_lock || !$stk_upd || !$log_stk) {
        throw new RuntimeException('Could not prepare inventory updates.');
    }
    foreach ($validated_items as $vi) {
        $stk_lock->bind_param('i', $vi['id']);
        if (!$stk_lock->execute()) {
            throw new RuntimeException('Could not lock product inventory.');
        }
        $locked_product = $stk_lock->get_result()->fetch_assoc();
        $stock_before = intval($locked_product['stock'] ?? 0);
        if (!$locked_product || intval($locked_product['is_available']) !== 1 || intval($locked_product['is_deleted']) === 1 || $stock_before < $vi['quantity']) {
            $stk_lock->close();
            $stk_upd->close();
            $log_stk->close();
            mysqli_rollback($conn);
            echo json_encode([
                'success' => false,
                'message_en' => 'Stock changed while you were checking out. Please refresh your basket and try again.',
                'message_gu' => 'ચેકઆઉટ દરમિયાન સ્ટોક બદલાયો છે. કૃપા કરીને બાસ્કેટ ફરી તપાસીને પ્રયાસ કરો.'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $stk_upd->bind_param('iiii', $vi['quantity'], $vi['quantity'], $vi['id'], $vi['quantity']);
        if (!$stk_upd->execute() || $stk_upd->affected_rows !== 1) {
            $stk_lock->close();
            $stk_upd->close();
            $log_stk->close();
            mysqli_rollback($conn);
            echo json_encode([
                'success' => false,
                'message_en' => 'Could not reserve product stock. Please try again.',
                'message_gu' => 'ઉત્પાદનનો સ્ટોક અનામત રાખી શકાયો નથી. કૃપા કરીને ફરી પ્રયાસ કરો.'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $neg = -intval($vi['quantity']);
        $after = $stock_before - intval($vi['quantity']);
        $ref_note = "Order {$tracking_id}";
        $log_stk->bind_param('iiiiss', $vi['id'], $neg, $stock_before, $after, $ref_note, $phone);
        if (!$log_stk->execute()) {
            throw new RuntimeException('Could not record inventory changes.');
        }
        if (!reserve_order_inventory($order_id, intval($vi['id']), intval($vi['quantity']), $conn, $phone)) {
            $stk_lock->close();
            $stk_upd->close();
            $log_stk->close();
            mysqli_rollback($conn);
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message_en' => 'Available warehouse batches do not cover this order. Please refresh the basket and try again.',
                'message_gu' => 'વેરહાઉસમાં આ ઓર્ડર માટે પૂરતો સ્ટોક નથી. બાસ્કેટ રિફ્રેશ કરીને ફરી પ્રયાસ કરો.'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }
    }
    $stk_lock->close();
    $stk_upd->close();
    $log_stk->close();

    // Update customer default city/address
    $cu = $conn->prepare("UPDATE `customers` SET `city` = ?, `pincode` = ?, `address` = ? WHERE `phone` = ?");
    if ($cu) {
        $cu->bind_param('ssss', $city, $pincode, $address, $phone);
        $cu->execute();
        $cu->close();
    }

    if ($coupon_code !== '') {
        $cup = $conn->prepare("UPDATE `coupons` SET `used_count` = `used_count` + 1 WHERE `code` = ? AND `is_active` = 1 AND `used_count` < `max_uses` AND (`expires_at` IS NULL OR `expires_at` >= CURDATE())");
        if (!$cup) {
            throw new RuntimeException('Could not reserve coupon usage.');
        }
        $cup->bind_param('s', $coupon_code);
        if (!$cup->execute() || $cup->affected_rows !== 1) {
            $cup->close();
            mysqli_rollback($conn);
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'coupon_invalid' => true,
                'message_en' => 'This coupon was just used or expired. Please check the basket and try again.',
                'message_gu' => 'આ કૂપન હમણાં જ વપરાયું અથવા તેની મુદત પૂરી થઈ. બાસ્કેટ તપાસીને ફરી પ્રયાસ કરો.'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }
        $cup->close();
        unset($_SESSION['applied_coupon']);
    }

    mysqli_commit($conn);
    log_customer_activity('checkout', 'Customer placed an order; payment verification remains subject to the existing workflow.', current_customer_id(), null, [
        'order_id' => intval($order_id),
        'invoice_no' => $invoice_no,
        'tracking_id' => $tracking_id,
        'amount' => number_format((float)$grand_total, 2, '.', ''),
        'payment_method' => $payment_method,
        'coupon_code' => $coupon_code
    ]);

    notify_customer_event('order_confirmed', [
        'name' => $name,
        'phone' => $phone,
        'email' => $email,
        'tracking_id' => $tracking_id,
        'invoice_no' => $invoice_no
    ]);

    unset($_SESSION['verified_phone_' . $phone]);
    if ($utr_ref !== '') unset($_SESSION['submitted_utr_' . $utr_ref]);

    $wa_num = preg_replace('/\D/', '', (string)get_setting_value('whatsapp', '9904200283', $conn));
    if (strlen($wa_num) === 10) $wa_num = '91' . $wa_num;

    if ($lang === 'gu') {
        $wa_msg = "નમસ્તે રાજ કૃપા મેંગો ફાર્મ,\nમારો ઓર્ડર નોંધાઈ ગયો છે:\nબિલ નં: {$invoice_no}\nટ્રેકિંગ આઈડી: {$tracking_id}\nરકમ: ₹" . to_gu_digits(number_format($grand_total, 2)) . "\nPDF બિલ: " . app_absolute_url('invoice.php?id=' . urlencode($tracking_id)) . ($utr_ref ? "\nUTR: {$utr_ref}" : '');
    } else {
        $wa_msg = "Hello Raj Krupa Mango Farm,\nMy order has been submitted:\nInvoice No: {$invoice_no}\nTracking ID: {$tracking_id}\nAmount: ₹" . number_format($grand_total, 2) . "\nPDF Invoice: " . app_absolute_url('invoice.php?id=' . urlencode($tracking_id)) . ($utr_ref ? "\nUTR: {$utr_ref}" : '');
    }

    echo json_encode([
        'success' => true,
        'order_id' => $order_id,
        'tracking_id' => $tracking_id,
        'invoice_no' => $invoice_no,
        'total_amount' => $grand_total,
        'tracking_url' => app_url('track.php?id=' . urlencode($tracking_id)),
        'invoice_url' => app_url('invoice.php?id=' . urlencode($tracking_id)),
        'whatsapp_url' => 'https://wa.me/' . $wa_num . '?text=' . rawurlencode($wa_msg),
        'message_en' => $payment_method === 'UPI_QR'
            ? 'Order placed! Payment verification pending against UPI statement.'
            : 'Order placed with Cash on Delivery!',
        'message_gu' => $payment_method === 'UPI_QR'
            ? 'ઓર્ડર નોંધાયો છે! પેમેન્ટ ચકાસણી બાદ કન્ફર્મ થશે.'
            : 'કેશ ઓન ડિલિવરી સાથે ઓર્ડર નોંધાઈ ગયો છે!'
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $ex) {
    mysqli_rollback($conn);
    error_log('Order placement failed: ' . $ex->getMessage());
    echo json_encode([
        'success' => false,
        'message_en' => 'Could not complete order. Please try again.',
        'message_gu' => 'ઓર્ડર નોંધવામાં ખામી થઈ. ફરી પ્રયાસ કરો.'
    ], JSON_UNESCAPED_UNICODE);
}
