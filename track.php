<?php
/**
 * track.php
 * Tables used: `orders`, `order_tracking_logs`, `products`, `settings`
 * Professional Customer Order Tracking Page with Live Timeline,
 * Shareable Tracking Link, and Strict EN/GU Isolation.
 */
require_once __DIR__ . '/config/app.php';
$conn = get_db_connection();
$search_id = trim((string)($_POST['id'] ?? $_GET['id'] ?? $_GET['tracking_id'] ?? ''));
$search_phone = trim((string)($_POST['phone'] ?? ''));
$search_error = '';
$order = null;
$logs = [];
$products_map = [];

if ($conn) {
    $pres = mysqli_query($conn, "SELECT `id`, `name_en`, `name_gu`, `weight` FROM `products`");
    if ($pres) while ($pr = mysqli_fetch_assoc($pres)) $products_map[intval($pr['id'])] = $pr;

    $customer_phone = current_customer_phone();
    $verified_phone = (string)($_SESSION['customer_verified_phone'] ?? '');
    $phone_verified = is_customer_logged_in()
        && $customer_phone !== ''
        && hash_equals($customer_phone, $verified_phone);

    $stmt = null;
    if ($search_phone !== '') {
        if (!$phone_verified || !preg_match('/^\d{10}$/', $search_phone) || !hash_equals($customer_phone, $search_phone)) {
            $search_error = 'Mobile-number tracking is available only for your signed-in, verified phone number.';
        } else {
            $stmt = $conn->prepare("SELECT * FROM `orders` WHERE `customer_phone` = ? AND `is_deleted` = 0 ORDER BY `created_at` DESC,`id` DESC LIMIT 1");
            if ($stmt) $stmt->bind_param('s', $search_phone);
        }
    } elseif ($search_id !== '' && ctype_digit($search_id)) {
        if (!$phone_verified) {
            $search_error = 'Search by order number requires the signed-in customer account that placed it.';
        } else {
            $stmt = $conn->prepare("SELECT * FROM `orders` WHERE `id` = ? AND `customer_phone` = ? AND `is_deleted` = 0 LIMIT 1");
            $order_id = intval($search_id);
            if ($stmt) $stmt->bind_param('is', $order_id, $customer_phone);
        }
    } elseif ($search_id !== '') {
        $stmt = $conn->prepare("SELECT * FROM `orders` WHERE (`tracking_id` = ? OR `invoice_no` = ?) AND `is_deleted` = 0 LIMIT 1");
        if ($stmt) $stmt->bind_param('ss', $search_id, $search_id);
    } else {
        $stmt = null;
    }

    if (!$stmt && ($search_id !== '' || $search_phone !== '') && $search_error === '') {
        $search_error = 'The order search could not be prepared. Please retry.';
    } elseif ($stmt) {
        if ($stmt->execute()) {
            $order = $stmt->get_result()->fetch_assoc();
        } else {
            $search_error = 'The order search could not be completed. Please retry.';
        }
        $stmt->close();

        if ($order) {
            if (is_customer_logged_in() && hash_equals(current_customer_phone(), (string)$order['customer_phone'])) {
                log_customer_activity('tracking_view', 'Customer viewed their order tracking timeline.', current_customer_id(), null, [
                    'order_id' => intval($order['id']),
                    'tracking_id' => (string)$order['tracking_id']
                ]);
            }
            $ls = $conn->prepare("SELECT * FROM `order_tracking_logs` WHERE `order_id` = ? ORDER BY `created_at` ASC, `id` ASC");
            if (!$ls) {
                $search_error = 'Order found, but its tracking history could not be prepared.';
            } else {
                $ls->bind_param('i', $order['id']);
                if ($ls->execute()) {
                    $lres = $ls->get_result();
                    while ($lr = $lres->fetch_assoc()) $logs[] = $lr;
                } else {
                    $search_error = 'Order found, but its tracking history could not be loaded.';
                }
                $ls->close();
            }
        }
    }
}

$status_map_gu = [
    'New' => 'નવો ઓર્ડર',
    'Order Placed' => 'ઓર્ડર નોંધાયેલ',
    'Payment Verified' => 'પેમેન્ટ વેરિફાઈડ',
    'Confirmed' => 'કન્ફર્મ થયેલ',
    'Processing' => 'પ્રક્રિયામાં',
    'Packed' => 'પાર્સલ પેક',
    'Quality Checked' => 'ગુણવત્તા તપાસેલ',
    'Ready To Dispatch' => 'મોકલવા તૈયાર',
    'Shipped' => 'રવાના કરેલ',
    'Dispatched' => 'રવાના કરેલ',
    'In Transit' => 'રવાના કરેલ',
    'Out For Delivery' => 'ડિલિવરી માટે રવાના',
    'Out for Delivery' => 'ડિલિવરી માટે રવાના',
    'Delivered' => 'સફળતાપૂર્વક ડિલિવર',
    'Cancelled' => 'રદ થયેલ',
    'Returned' => 'પરત આવેલ',
    'Refunded' => 'રિફંડ પૂર્ણ'
];

// Normalize legacy and current statuses onto the shipment timeline.
$normalized_idx_map = [
    'New' => 0, 'Order Placed' => 0,
    'Payment Verified' => 1, 'Confirmed' => 1,
    'Processing' => 2,
    'Packed' => 3,
    'Quality Checked' => 4,
    'Ready To Dispatch' => 5,
    'Shipped' => 6, 'Dispatched' => 6, 'In Transit' => 6,
    'Out For Delivery' => 7, 'Out for Delivery' => 7,
    'Delivered' => 8, 'Returned' => 8, 'Refunded' => 8
];

$page_title_en = 'Track Order | Raj Krupa Mango Farm';
$active_nav = 'track';
require_once __DIR__ . '/includes/header.php';
?>

<main class="max-w-4xl mx-auto w-full px-4 sm:px-6 py-8 space-y-6">
    <section class="glass-card rounded-3xl p-6 sm:p-8 space-y-4">
        <div class="text-center space-y-1">
            <h1 class="text-2xl sm:text-3xl font-black text-white lang-el" data-en="Live Order Tracking" data-gu="લાઇવ ઓર્ડર ટ્રેકિંગ">Live Order Tracking</h1>
            <p class="text-xs text-stone-400 lang-el" data-en="Enter your Tracking ID (e.g. RKM-2026-7657) or Invoice Number (RK-2026-000001)" data-gu="તમારો ટ્રેકિંગ આઈડી અથવા બિલ નંબર દાખલ કરો">Enter your Tracking ID (e.g. RKM-2026-7657) or Invoice Number (RK-2026-000001)</p>
        </div>

        <form method="POST" action="<?= e(app_url('track.php')); ?>" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <input type="text" name="id" value="<?= e($search_id); ?>"
                   data-ph-en="Enter Tracking ID or Invoice No..." data-ph-gu="ટ્રેકિંગ આઈડી અથવા બિલ નંબર લખો..."
                   placeholder="Enter Tracking ID or Invoice No..." class="rkm-input flex-1 px-4 py-3 text-sm font-mono">
            <input type="tel" name="phone" value="<?= e($search_phone); ?>" inputmode="numeric" pattern="[0-9]{10}" maxlength="10"
                   placeholder="Or your verified mobile number" aria-label="Verified customer mobile number"
                   class="rkm-input px-4 py-3 text-sm font-mono">
            <button type="submit" class="gold-btn px-6 py-3 text-sm shrink-0">
                <i class="fa-solid fa-magnifying-glass mr-1.5"></i><span class="lang-el" data-en="Track Now" data-gu="ટ્રેક કરો">Track Now</span>
            </button>
        </form>
        <?php if ($search_error !== ''): ?><p class="text-xs text-amber-300"><?= e($search_error); ?></p><?php endif; ?>
    </section>

    <?php if (($search_id !== '' || $search_phone !== '') && !$order): ?>
        <div class="glass-card rounded-2xl p-6 border border-red-500/40 text-center text-sm text-red-200 lang-el"
             data-en="No active order found for that tracking, invoice, order number, or verified phone."
             data-gu="આ ટ્રેકિંગ, બિલ, ઓર્ડર નંબર અથવા ચકાસેલા ફોન માટે ઓર્ડર મળ્યો નથી.">No active order found for that tracking, invoice, order number, or verified phone.</div>
    <?php elseif ($order):
        $steps = get_order_workflow_steps();
        $curr_idx = $normalized_idx_map[$order['order_status']] ?? 0;
        $is_cod_order = ($order['payment_method'] ?? '') === 'COD';
        if ($is_cod_order) {
            array_splice($steps, 1, 1);
            $curr_idx = $curr_idx >= 2 ? $curr_idx - 1 : 0;
        }
        $items = json_decode((string)$order['order_items'], true) ?: [];
        $st_gu = $status_map_gu[$order['order_status']] ?? $order['order_status'];
        $share_url = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . app_url('track.php?id=' . urlencode($order['tracking_id']));
    ?>
        <section class="glass-card rounded-3xl p-6 sm:p-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-stone-800 pb-4">
                <div>
                    <div class="text-xs text-stone-400 lang-el" data-en="Tracking ID" data-gu="ટ્રેકિંગ આઈડી">Tracking ID</div>
                    <div class="text-xl font-black font-mono text-gold-400"><?= e($order['tracking_id']); ?></div>
                    <div class="text-xs text-stone-400 mt-1">
                        <span class="lang-el" data-en="Invoice:" data-gu="બિલ:">Invoice:</span>
                        <strong class="text-white font-mono"><?= e($order['invoice_no']); ?></strong>
                    </div>
                </div>
                <div class="text-right space-y-2">
                    <span class="inline-block px-4 py-1.5 rounded-full bg-gold-500/20 border border-gold-500/40 text-gold-300 text-xs font-black lang-el"
                          data-en="<?= e($order['order_status']); ?>" data-gu="<?= e($st_gu); ?>"><?= e($order['order_status']); ?></span>
                    <div class="flex items-center justify-end gap-3 text-xs">
                        <button type="button" onclick="navigator.clipboard?.writeText(<?= json_encode($share_url); ?>); alert(window.RKM.t('Tracking link copied!','ટ્રેકિંગ લિંક કોપી થઈ!'));" class="text-stone-300 hover:text-gold-400 font-bold">
                            <i class="fa-solid fa-link mr-1"></i><span class="lang-el" data-en="Copy Track Link" data-gu="લિંક કોપી">Copy Track Link</span>
                        </button>
                        <a href="<?= e(app_url('invoice.php?id=' . urlencode($order['tracking_id']))); ?>" data-lang-link target="_blank" class="text-emerald-400 hover:underline font-bold">
                            <i class="fa-solid fa-file-pdf mr-1"></i><span class="lang-el" data-en="PDF Invoice" data-gu="PDF બિલ">PDF Invoice</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Payment verification is not a shipment milestone for COD orders. -->
            <div class="grid grid-cols-2 sm:grid-cols-4 <?= $is_cod_order ? 'lg:grid-cols-8' : 'lg:grid-cols-9'; ?> gap-2.5">
                <?php foreach ($steps as $i => $step_name):
                    $done = $order['order_status'] !== 'Cancelled' && $i <= $curr_idx;
                ?>
                <div class="p-3 rounded-2xl border <?= $done ? 'bg-emerald-950/45 border-emerald-500/45 text-emerald-300' : 'bg-onyx-900 border-stone-800 text-stone-500'; ?> text-[11px] flex flex-col items-center text-center gap-1.5">
                    <i class="fa-solid <?= $done ? 'fa-circle-check text-emerald-400 text-base' : 'fa-circle text-stone-700 text-base'; ?>"></i>
                    <span class="font-bold lang-el" data-en="<?= e($step_name); ?>" data-gu="<?= e($status_map_gu[$step_name] ?? $step_name); ?>"><?= e($step_name); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if ($is_cod_order && ($order['payment_status'] ?? '') !== 'Verified'): ?>
                <p class="text-xs text-amber-300 lang-el" data-en="Cash on Delivery: payment is due when your order arrives." data-gu="કેશ ઓન ડિલિવરી: ઓર્ડર પહોંચે ત્યારે ચુકવણી કરવાની રહેશે.">Cash on Delivery: payment is due when your order arrives.</p>
            <?php endif; ?>

            <!-- Shipment Logs -->
            <div class="space-y-3">
                <h3 class="text-sm font-black text-white lang-el" data-en="Tracking Activity Timeline" data-gu="શિપમેન્ટ સમયરેખા">Tracking Activity Timeline</h3>
                <div class="space-y-2.5">
                    <?php foreach ($logs as $lg): ?>
                    <div class="p-3.5 rounded-2xl bg-onyx-900 border border-stone-800 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <strong class="text-gold-300 lang-el" data-en="<?= e($lg['status']); ?>" data-gu="<?= e($status_map_gu[$lg['status']] ?? $lg['status']); ?>"><?= e($lg['status']); ?></strong>
                            <span class="text-stone-400 ml-2">&bull; <?= e($lg['location']); ?></span>
                            <?php if (!empty($lg['notes'])): ?><p class="text-stone-400 mt-0.5"><?= e($lg['notes']); ?></p><?php endif; ?>
                        </div>
                        <span class="text-[11px] text-stone-500 font-mono num-fmt" data-num="<?= e(date('d M Y, h:i A', strtotime($lg['created_at']))); ?>"><?= e(date('d M Y, h:i A', strtotime($lg['created_at']))); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
