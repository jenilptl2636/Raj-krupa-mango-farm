<?php
/**
 * api/mobile_v1.php
 * Enterprise Cross-Platform Mobile REST API (Android & Future iOS Clients)
 * Features:
 * - HMAC-SHA256 Signed Bearer Token Authentication (Customer, Staff, Admin, Super Admin, Owner)
 * - IP Brute-Force Rate Limiting + Prepared Statements + Role-Based Authorization
 * - Zero Exposure of Owner Financials/Customers/Security Logs to Non-Owner Tokens
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/notifications_helper.php';

$conn = get_db_connection();
if (!$conn) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Database connection unavailable.']);
    exit();
}

function rkm_mobile_secret($conn) {
    $sec = trim((string)get_setting_value('mobile_api_secret', '', $conn));
    if ($sec === '') {
        $sec = bin2hex(random_bytes(32));
        update_setting('mobile_api_secret', $sec, $conn);
    }
    return $sec;
}

function rkm_b64u_enc($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function rkm_b64u_dec($str) {
    $pad = strlen($str) % 4;
    if ($pad) $str .= str_repeat('=', 4 - $pad);
    return base64_decode(strtr($str, '-_', '+/'));
}

function issue_mobile_token($claims, $conn) {
    $claims['iat'] = time();
    $claims['exp'] = time() + 86400; // 24-hour signed token
    $payload = rkm_b64u_enc(json_encode($claims));
    $sig = rkm_b64u_enc(hash_hmac('sha256', $payload, rkm_mobile_secret($conn), true));
    return $payload . '.' . $sig;
}

function verify_mobile_token($conn) {
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/Bearer\s+([A-Za-z0-9\-_]+\.[A-Za-z0-9\-_]+)/', $hdr, $m)) {
        return null;
    }
    $parts = explode('.', $m[1], 2);
    if (count($parts) !== 2) return null;
    $expected = rkm_b64u_enc(hash_hmac('sha256', $parts[0], rkm_mobile_secret($conn), true));
    if (!hash_equals($expected, $parts[1])) return null;
    $claims = json_decode((string)rkm_b64u_dec($parts[0]), true);
    if (!is_array($claims) || time() > intval($claims['exp'] ?? 0)) return null;
    return $claims;
}

function mobile_fail($code, $msg) {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
    exit();
}

$raw = file_get_contents('php://input');
$input = json_decode($raw, true);
if (!is_array($input)) $input = $_POST;
$action = trim((string)($_GET['action'] ?? ($input['action'] ?? 'ping')));
$client_ip = get_client_ip();

if ($action === 'ping') {
    echo json_encode([
        'success' => true,
        'app' => 'Raj Krupa Mango Farm Enterprise API',
        'version' => '1.0',
        'platforms' => ['android', 'ios_future'],
        'upi_id' => get_setting_value('upi_id', 'jenilpatel9089@oksbi', $conn)
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

if ($action === 'products') {
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $st = $conn->prepare("SELECT `id`,`name_en`,`name_gu`,`category`,`weight`,`price`,`original_price`,`stock`,`image_url`,`badge_en`,`is_available` FROM `products` WHERE `is_deleted` = 0 AND (`name_en` LIKE ? OR `name_gu` LIKE ?) ORDER BY `sold_count` DESC");
        $st->bind_param('ss', $like, $like);
    } else {
        $st = $conn->prepare("SELECT `id`,`name_en`,`name_gu`,`category`,`weight`,`price`,`original_price`,`stock`,`image_url`,`badge_en`,`is_available` FROM `products` WHERE `is_deleted` = 0 ORDER BY `sold_count` DESC");
    }
    $st->execute();
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
    echo json_encode(['success' => true, 'products' => $rows], JSON_UNESCAPED_UNICODE);
    exit();
}

if ($action === 'offers') {
    $coupons = [];
    $banners = [];
    $cr = mysqli_query($conn, "SELECT `code`,`discount_type`,`discount_value`,`min_order_amount`,`expires_at` FROM `coupons` WHERE `is_active` = 1 AND (`expires_at` IS NULL OR `expires_at` >= CURDATE())");
    if ($cr) while ($r = mysqli_fetch_assoc($cr)) $coupons[] = $r;
    $br = mysqli_query($conn, "SELECT `banner_type`,`title`,`subtitle`,`image_url` FROM `banners` WHERE `is_active` = 1 ORDER BY `id` DESC");
    if ($br) while ($r = mysqli_fetch_assoc($br)) $banners[] = $r;
    echo json_encode(['success' => true, 'coupons' => $coupons, 'banners' => $banners], JSON_UNESCAPED_UNICODE);
    exit();
}

if ($action === 'track_order') {
    $tid = trim((string)($_GET['id'] ?? $input['id'] ?? ''));
    if ($tid === '') mobile_fail(400, 'Tracking ID or Invoice No required.');
    $lid = intval($tid);
    $st = $conn->prepare("SELECT `id`,`tracking_id`,`invoice_no`,`customer_name`,`city`,`total_amount`,`payment_status`,`order_status`,`created_at` FROM `orders` WHERE (`tracking_id` = ? OR `invoice_no` = ? OR `id` = ?) AND `is_deleted` = 0 LIMIT 1");
    $st->bind_param('ssi', $tid, $tid, $lid);
    $st->execute();
    $ord = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$ord) mobile_fail(404, 'Order not found.');

    $logs = [];
    $lt = $conn->prepare("SELECT `status`,`location`,`notes`,`created_at` FROM `order_tracking_logs` WHERE `order_id` = ? ORDER BY `id` ASC");
    $lt->bind_param('i', $ord['id']);
    $lt->execute();
    $logs = $lt->get_result()->fetch_all(MYSQLI_ASSOC);
    $lt->close();

    echo json_encode(['success' => true, 'order' => $ord, 'timeline' => $logs], JSON_UNESCAPED_UNICODE);
    exit();
}

// Customer Mobile Login -> Issue Token
if ($action === 'auth_login_customer') {
    $login_id = trim((string)($input['login_id'] ?? ''));
    $pwd = trim((string)($input['password'] ?? ''));
    if (is_login_locked($client_ip, $login_id)) mobile_fail(429, 'Too many failed attempts. Wait 15 minutes.');

    $cp = preg_replace('/\D/', '', $login_id);
    if (strlen($cp) > 10 && substr($cp, 0, 2) === '91') $cp = substr($cp, 2);

    $st = $conn->prepare("SELECT * FROM `customers` WHERE (`phone` = ? OR `email` = ?) LIMIT 1");
    $st->bind_param('ss', $cp, $login_id);
    $st->execute();
    $cust = $st->get_result()->fetch_assoc();
    $st->close();

    if (!$cust || $cust['status'] !== 'active' || empty($cust['password']) || !password_verify($pwd, $cust['password'])) {
        record_failed_login($client_ip, $login_id);
        mobile_fail(401, 'Invalid customer credentials.');
    }
    clear_failed_logins($client_ip, $login_id);
    $token = issue_mobile_token([
        'sub_type' => 'customer',
        'id' => intval($cust['id']),
        'phone' => $cust['phone'],
        'name' => $cust['name']
    ], $conn);
    echo json_encode(['success' => true, 'token' => $token, 'role' => 'customer', 'name' => $cust['name']], JSON_UNESCAPED_UNICODE);
    exit();
}

// Staff / Admin / Super Admin / Owner Mobile Login -> Issue Role Token
if ($action === 'auth_login_role') {
    $login_id = trim((string)($input['login_id'] ?? ''));
    $pwd = trim((string)($input['password'] ?? ''));
    if (is_login_locked($client_ip, $login_id)) mobile_fail(429, 'Account locked for 15 minutes due to failed attempts.');

    $cp = preg_replace('/\D/', '', $login_id);
    $st = $conn->prepare("SELECT * FROM `admin_users` WHERE (`username` = ? OR `email` = ? OR `phone` = ?) AND `status` = 'active' LIMIT 1");
    $st->bind_param('sss', $login_id, $login_id, $cp);
    $st->execute();
    $user = $st->get_result()->fetch_assoc();
    $st->close();

    if (!$user || !password_verify($pwd, $user['password'])) {
        record_failed_login($client_ip, $login_id);
        log_security('Mobile API Failed Login', 'Medium', "Failed mobile auth for {$login_id}", $login_id);
        mobile_fail(401, 'Invalid credentials or inactive account.');
    }
    clear_failed_logins($client_ip, $login_id);
    $token = issue_mobile_token([
        'sub_type' => 'team',
        'id' => intval($user['id']),
        'username' => $user['username'],
        'role' => $user['role'],
        'name' => $user['name']
    ], $conn);
    echo json_encode([
        'success' => true,
        'token' => $token,
        'role' => $user['role'],
        'name' => $user['name']
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Authenticated Endpoints Below
$claims = verify_mobile_token($conn);
if (!$claims) mobile_fail(401, 'Valid Bearer token required.');

if ($claims['sub_type'] === 'customer') {
    $cid = intval($claims['id']);
    $cphone = (string)$claims['phone'];

    if ($action === 'customer_profile') {
        $st = $conn->prepare("SELECT `id`,`name`,`phone`,`email`,`city`,`pincode`,`address`,`referral_code`,`created_at` FROM `customers` WHERE `id` = ? LIMIT 1");
        $st->bind_param('i', $cid);
        $st->execute();
        $prof = $st->get_result()->fetch_assoc();
        $st->close();
        echo json_encode(['success' => true, 'profile' => $prof], JSON_UNESCAPED_UNICODE);
        exit();
    }
    if ($action === 'customer_orders') {
        $st = $conn->prepare("SELECT `id`,`tracking_id`,`invoice_no`,`total_amount`,`payment_method`,`payment_status`,`order_status`,`created_at` FROM `orders` WHERE `customer_phone` = ? AND `is_deleted` = 0 ORDER BY `id` DESC LIMIT 25");
        $st->bind_param('s', $cphone);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        echo json_encode(['success' => true, 'orders' => $rows], JSON_UNESCAPED_UNICODE);
        exit();
    }
    if ($action === 'customer_notifications') {
        $st = $conn->prepare("SELECT `id`,`title_en`,`title_gu`,`message_en`,`message_gu`,`is_read`,`created_at` FROM `notifications` WHERE `target_role` = 'all_customers' OR (`target_role` = 'customer' AND `target_phone` = ?) ORDER BY `id` DESC LIMIT 20");
        $st->bind_param('s', $cphone);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        echo json_encode(['success' => true, 'notifications' => $rows], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

if ($claims['sub_type'] === 'team') {
    $account_id = intval($claims['id'] ?? 0);
    $account_stmt = $conn->prepare("SELECT `role`, `status` FROM `admin_users` WHERE `id` = ? LIMIT 1");
    if (!$account_stmt) mobile_fail(503, 'Could not verify the team account.');
    $account_stmt->bind_param('i', $account_id);
    $account_stmt->execute();
    $current_account = $account_stmt->get_result()->fetch_assoc();
    $account_stmt->close();
    if (!$current_account || $current_account['status'] !== 'active' || $current_account['role'] !== ($claims['role'] ?? '')) {
        mobile_fail(403, 'Team account is inactive or its role has changed. Sign in again.');
    }
    $role = $current_account['role'];
    $rank = ['staff' => 1, 'admin' => 2, 'super_admin' => 3, 'owner' => 4][$role] ?? 1;

    if ($action === 'staff_queue') {
        if ($role === 'staff') {
            $queue_stmt = $conn->prepare("SELECT o.`id`,o.`tracking_id`,o.`customer_name`,o.`customer_phone`,o.`city`,o.`pincode`,o.`order_items`,o.`order_status` FROM `orders` o INNER JOIN `order_staff_assignments` osa ON osa.`order_id` = o.`id` WHERE osa.`staff_id` = ? AND o.`is_deleted` = 0 AND o.`order_status` NOT IN ('Delivered','Cancelled') ORDER BY o.`id` ASC");
            if (!$queue_stmt) mobile_fail(500, 'Could not load the assigned-order queue.');
            $queue_stmt->bind_param('i', $account_id);
            if (!$queue_stmt->execute()) {
                $queue_stmt->close();
                mobile_fail(500, 'Could not load the assigned-order queue.');
            }
            $queue_result = $queue_stmt->get_result();
            $queue = [];
            while ($queue_order = $queue_result->fetch_assoc()) {
                $items = json_decode((string)$queue_order['order_items'], true);
                $queue_order['order_items'] = [];
                if (is_array($items)) {
                    foreach ($items as $item) {
                        if (!is_array($item)) continue;
                        $queue_order['order_items'][] = [
                            'name_en' => (string)($item['name_en'] ?? 'Item'),
                            'quantity' => max(1, intval($item['quantity'] ?? 1))
                        ];
                    }
                }
                $queue[] = $queue_order;
            }
            $queue_stmt->close();
        } else {
            $res = mysqli_query($conn, "SELECT `id`,`tracking_id`,`customer_name`,`customer_phone`,`city`,`pincode`,`order_items`,`order_status` FROM `orders` WHERE `is_deleted` = 0 AND `order_status` NOT IN ('Delivered','Cancelled') ORDER BY `id` ASC");
            $queue = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
        }
        echo json_encode(['success' => true, 'queue' => $queue], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($action === 'staff_update_order') {
        $oid = intval($input['order_id'] ?? 0);
        $st_val = trim((string)($input['order_status'] ?? ''));
        if ($oid <= 0 || !in_array($st_val, get_all_valid_order_statuses(), true)) mobile_fail(400, 'Invalid order ID or status.');
        if ($role === 'staff') {
            if (!is_order_assigned_to_staff($oid, $account_id, $conn)) mobile_fail(403, 'This order is not assigned to your Staff account.');
            if (!in_array($st_val, ['Processing', 'Packed', 'Quality Checked', 'Ready To Dispatch', 'Dispatched', 'Out For Delivery', 'Delivered'], true)) {
                mobile_fail(403, 'Staff can only update operational order stages.');
            }
        }
        $prev_stmt = $conn->prepare("SELECT `tracking_id`,`order_status`,`customer_name`,`customer_phone`,`customer_email`,`payment_method`,`payment_status` FROM `orders` WHERE `id` = ? AND `is_deleted` = 0 LIMIT 1");
        if (!$prev_stmt) mobile_fail(500, 'Could not load the order before update.');
        $prev_stmt->bind_param('i', $oid);
        if (!$prev_stmt->execute()) {
            $prev_stmt->close();
            mobile_fail(500, 'Could not load the order before update.');
        }
        $prev = $prev_stmt->get_result()->fetch_assoc();
        $prev_stmt->close();
        if (!$prev) mobile_fail(404, 'Order not found.');
        if ($st_val === 'Payment Verified') mobile_fail(403, 'Verify payment from the Payments section; order status cannot verify funds.');
        if (($prev['payment_method'] ?? '') === 'UPI_QR'
            && ($prev['payment_status'] ?? '') !== 'Verified'
            && !in_array($st_val, ['New', 'Order Placed', 'Cancelled'], true)) {
            mobile_fail(409, 'Verify the UPI payment before advancing this order.');
        }

        if ($st_val === 'Cancelled') {
            if (!cancel_order_and_restore_stock($oid, $conn, $claims['username'] ?? 'MobileTeam')) {
                mobile_fail(500, 'Order cancellation and stock restoration failed. Please retry.');
            }
        } else {
            $up = $conn->prepare("UPDATE `orders` SET `order_status` = ? WHERE `id` = ?");
            if (!$up) mobile_fail(500, 'Could not prepare the order status update.');
            $up->bind_param('si', $st_val, $oid);
            if (!$up->execute()) {
                $up->close();
                mobile_fail(500, 'Could not update the order status.');
            }
            $up->close();
        }
        $loc = 'Mobile App Update';
        $note = 'Status updated via Mobile API (' . ($claims['username'] ?? $role) . ')';
        $lt = $conn->prepare("INSERT INTO `order_tracking_logs` (`order_id`,`tracking_id`,`status`,`location`,`notes`) VALUES (?,?,?,?,?)");
        $lt->bind_param('issss', $oid, $prev['tracking_id'], $st_val, $loc, $note);
        $lt->execute();
        $lt->close();

        notify_customer_event($st_val === 'Delivered' ? 'order_delivered' : 'order_updated', [
            'name' => $prev['customer_name'], 'phone' => $prev['customer_phone'],
            'email' => $prev['customer_email'], 'tracking_id' => $prev['tracking_id'], 'status' => $st_val
        ]);
        echo json_encode(['success' => true, 'order_status' => $st_val]);
        exit();
    }

    if ($action === 'admin_dashboard' && $rank >= 2) {
        $revenue_select = $rank === 4 ? "COALESCE(SUM(total_amount),0)" : "0";
        $r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total_orders, SUM(CASE WHEN order_status NOT IN ('Delivered','Cancelled') THEN 1 ELSE 0 END) AS pending, SUM(CASE WHEN order_status='Delivered' THEN 1 ELSE 0 END) AS delivered, {$revenue_select} AS revenue FROM `orders` WHERE `is_deleted` = 0"));
        $data = [
            'total_orders' => intval($r['total_orders'] ?? 0),
            'pending_orders' => intval($r['pending'] ?? 0),
            'delivered_orders' => intval($r['delivered'] ?? 0)
        ];
        if ($rank === 4) {
            $data['revenue'] = floatval($r['revenue'] ?? 0);
        }
        echo json_encode(['success' => true, 'dashboard' => $data]);
        exit();
    }

    if ($action === 'owner_security_logs' && $rank === 4) {
        $res = mysqli_query($conn, "SELECT * FROM `security_logs` ORDER BY `id` DESC LIMIT 50");
        echo json_encode(['success' => true, 'logs' => $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : []], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

mobile_fail(403, 'Action not allowed for this token or endpoint.');
