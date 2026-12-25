<?php
/**
 * admin/reviews.php
 * Tables used: `product_reviews`, `products`, `activity_logs`
 * Admin+ Verified Customer Reviews Moderation Queue (Approve / Reject / Delete).
 */
require_once __DIR__ . '/auth.php';
require_admin();

$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'admin');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $rid = intval($_POST['review_id'] ?? 0);
    $act = $_POST['action'] ?? '';
    $actor = $_SESSION['admin_user'] ?? 'admin';
    if ($rid > 0 && in_array($act, ['approved', 'rejected'], true)) {
        $st = $conn->prepare("UPDATE `product_reviews` SET `status` = ?, `reviewed_by` = ? WHERE `id` = ?");
        $st->bind_param('ssi', $act, $actor, $rid);
        $st->execute();
        $st->close();
        log_activity('Review Moderated', "Review #{$rid} marked {$act}");
        $msg = "Review #{$rid} updated to {$act}.";
    } elseif ($rid > 0 && $act === 'delete') {
        mysqli_query($conn, "DELETE FROM `product_reviews` WHERE `id` = {$rid}");
        log_activity('Review Deleted', "Review #{$rid} deleted");
        $msg = "Review #{$rid} deleted.";
    }
}

$reviews = [];
if ($conn) {
    $res = mysqli_query($conn, "SELECT r.*, p.name_en, o.tracking_id FROM `product_reviews` r LEFT JOIN `products` p ON p.id = r.product_id LEFT JOIN `orders` o ON o.id = r.order_id ORDER BY FIELD(r.status,'pending','approved','rejected'), r.id DESC");
    if ($res) while ($r = mysqli_fetch_assoc($res)) $reviews[] = $r;
}

render_admin_header('Customer Reviews Moderation', 'reviews');
?>

<div class="space-y-5">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>

    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-stone-800 text-stone-400 uppercase">
                    <th class="py-2.5 pr-4">Customer &amp; Order</th>
                    <th class="py-2.5 pr-4">Product &amp; Rating</th>
                    <th class="py-2.5 pr-4">Review &amp; Photo</th>
                    <th class="py-2.5 pr-4">Status</th>
                    <th class="py-2.5 text-right">Moderation</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800/70">
                <?php if (empty($reviews)): ?>
                    <tr><td colspan="5" class="py-8 text-center text-stone-500">No customer reviews submitted yet.</td></tr>
                <?php else: foreach ($reviews as $rv): ?>
                <tr>
                    <td class="py-3 pr-4">
                        <strong class="text-white"><?= e($rv['customer_name']); ?></strong>
                        <div class="text-[10px] font-mono text-gold-400"><?= e($rv['tracking_id'] ?: ('Order #' . $rv['order_id'])); ?></div>
                        <div class="text-[10px] text-stone-500"><?= e($rv['created_at']); ?></div>
                    </td>
                    <td class="py-3 pr-4">
                        <div class="font-bold text-stone-200"><?= e($rv['name_en'] ?? 'Mango'); ?></div>
                        <div class="text-gold-400 font-bold"><?= str_repeat('★', intval($rv['rating'])); ?></div>
                    </td>
                    <td class="py-3 pr-4 max-w-sm">
                        <p class="text-stone-300"><?= e($rv['review_text']); ?></p>
                        <?php if (!empty($rv['photo_url'])): ?>
                            <a href="<?= e(app_url($rv['photo_url'])); ?>" target="_blank" class="text-[11px] text-gold-400 underline mt-1 inline-block">View Attached Photo</a>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 pr-4">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $rv['status'] === 'approved' ? 'bg-emerald-500/20 text-emerald-300' : ($rv['status'] === 'rejected' ? 'bg-red-500/20 text-red-300' : 'bg-amber-500/20 text-amber-300'); ?>"><?= e($rv['status']); ?></span>
                    </td>
                    <td class="py-3 text-right space-x-1.5">
                        <form method="POST" action="reviews.php<?= e($as_param); ?>" class="inline">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="review_id" value="<?= intval($rv['id']); ?>">
                            <button type="submit" name="action" value="approved" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold text-[11px]">Approve</button>
                            <button type="submit" name="action" value="rejected" class="px-2.5 py-1 rounded-lg bg-amber-600 text-white font-bold text-[11px]">Reject</button>
                            <button type="submit" name="action" value="delete" onclick="return confirm('Delete review?');" class="px-2.5 py-1 rounded-lg bg-red-800 text-white font-bold text-[11px]">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_admin_footer(); ?>
