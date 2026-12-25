<?php
/**
 * admin/coupons.php
 * Tables used: `coupons`, `activity_logs`
 * Admin+ Promotional Coupon Code Manager.
 */
require_once __DIR__ . '/auth.php';
require_admin();

$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'admin');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $act = $_POST['action'] ?? '';
    if ($act === 'add_coupon') {
        $code = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', (string)($_POST['code'] ?? '')));
        $dtype = ($_POST['discount_type'] ?? 'flat') === 'percent' ? 'percent' : 'flat';
        $dval = max(1, floatval($_POST['discount_value'] ?? 0));
        $min = max(0, floatval($_POST['min_order_amount'] ?? 0));
        $max = max(1, intval($_POST['max_uses'] ?? 100));
        $exp = trim((string)($_POST['expires_at'] ?? '')) ?: null;

        if ($code !== '') {
            $st = $conn->prepare("INSERT INTO `coupons` (`code`,`discount_type`,`discount_value`,`min_order_amount`,`max_uses`,`expires_at`,`is_active`) VALUES (?,?,?,?,?,?,1)");
            $st->bind_param('ssddis', $code, $dtype, $dval, $min, $max, $exp);
            $st->execute();
            $st->close();
            log_activity('Coupon Added', "Created coupon {$code}");
            $msg = "Coupon '{$code}' added.";
        }
    } elseif ($act === 'toggle_coupon') {
        $id = intval($_POST['id'] ?? 0);
        mysqli_query($conn, "UPDATE `coupons` SET `is_active` = IF(`is_active`=1, 0, 1) WHERE `id` = {$id}");
        $msg = "Coupon status toggled.";
    } elseif ($act === 'delete_coupon') {
        $id = intval($_POST['id'] ?? 0);
        mysqli_query($conn, "DELETE FROM `coupons` WHERE `id` = {$id}");
        log_activity('Coupon Deleted', "Deleted Coupon #{$id}");
        $msg = "Coupon removed.";
    }
}

$coupons = [];
if ($conn) {
    $res = mysqli_query($conn, "SELECT * FROM `coupons` ORDER BY `id` DESC");
    if ($res) while ($r = mysqli_fetch_assoc($res)) $coupons[] = $r;
}

render_admin_header('Coupons & Promo Codes', 'coupons');
?>

<div class="space-y-6">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>

    <div class="glass-card rounded-3xl p-6 space-y-4">
        <h2 class="text-base font-black text-white">Create Discount Coupon</h2>
        <p class="text-xs text-stone-400">Each customer account can redeem a coupon once. The Uses column shows the total-use limit.</p>
        <form method="POST" action="coupons.php<?= e($as_param); ?>" class="grid grid-cols-1 sm:grid-cols-6 gap-3 text-xs">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="add_coupon">
            <input type="text" name="code" required placeholder="CODE (e.g. MANGO50)" class="rkm-input px-3.5 py-2.5 font-mono uppercase">
            <select name="discount_type" class="rkm-input px-3.5 py-2.5"><option value="flat">Flat ₹ Off</option><option value="percent">% Off</option></select>
            <input type="number" step="0.01" name="discount_value" required placeholder="Discount Value *" class="rkm-input px-3.5 py-2.5">
            <input type="number" step="0.01" name="min_order_amount" value="500" placeholder="Min Order (₹)" class="rkm-input px-3.5 py-2.5">
            <input type="date" name="expires_at" class="rkm-input px-3.5 py-2.5">
            <button type="submit" class="gold-btn py-2.5 text-xs">Add Coupon</button>
        </form>
    </div>

    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead><tr class="border-b border-stone-800 text-stone-400 uppercase"><th class="py-2 pr-4">Code</th><th class="py-2 pr-4">Discount</th><th class="py-2 pr-4">Min Order</th><th class="py-2 pr-4">Uses</th><th class="py-2 pr-4">Expiry</th><th class="py-2 text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-stone-800/70">
                <?php foreach ($coupons as $c): ?>
                <tr>
                    <td class="py-3 pr-4 font-mono font-black text-gold-400">
                        <?= e($c['code']); ?>
                        <button type="button" data-code="<?= e($c['code']); ?>" onclick="copyCouponCode(this)" class="ml-2 rounded-lg border border-stone-700 px-2 py-1 text-[10px] text-stone-300 hover:border-gold-500 hover:text-gold-300">Copy</button>
                    </td>
                    <td class="py-3 pr-4 font-bold text-white"><?= $c['discount_type'] === 'percent' ? e($c['discount_value'] . '%') : e('₹' . number_format(floatval($c['discount_value']), 2)); ?></td>
                    <td class="py-3 pr-4">₹<?= e(number_format(floatval($c['min_order_amount']), 0)); ?></td>
                    <td class="py-3 pr-4"><?= intval($c['used_count']); ?> / <?= intval($c['max_uses']); ?></td>
                    <td class="py-3 pr-4 text-stone-400"><?= e($c['expires_at'] ?: 'No Expiry'); ?></td>
                    <td class="py-3 text-right space-x-2">
                        <form method="POST" action="coupons.php<?= e($as_param); ?>" class="inline">
                            <?= csrf_field(); ?><input type="hidden" name="id" value="<?= intval($c['id']); ?>">
                            <button type="submit" name="action" value="toggle_coupon" class="px-2.5 py-1 rounded-lg font-bold <?= intval($c['is_active']) ? 'bg-emerald-600/20 text-emerald-300' : 'bg-stone-800 text-stone-400'; ?>"><?= intval($c['is_active']) ? 'Active' : 'Disabled'; ?></button>
                            <button type="submit" name="action" value="delete_coupon" onclick="return confirm('Delete coupon?');" class="text-red-400 hover:underline ml-2">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
async function copyCouponCode(button) {
    const code = button.getAttribute('data-code') || '';
    const originalText = button.textContent;
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(code);
        } else {
            const field = document.createElement('textarea');
            field.value = code;
            field.setAttribute('readonly', '');
            field.style.position = 'fixed';
            field.style.opacity = '0';
            document.body.appendChild(field);
            field.select();
            const copied = document.execCommand('copy');
            field.remove();
            if (!copied) throw new Error('Clipboard copy was rejected.');
        }
        button.textContent = 'Copied';
    } catch (error) {
        button.textContent = 'Copy failed';
    }
    window.setTimeout(() => { button.textContent = originalText; }, 1800);
}
</script>

<?php render_admin_footer(); ?>
