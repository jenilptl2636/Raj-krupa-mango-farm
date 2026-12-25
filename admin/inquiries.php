<?php
/**
 * admin/inquiries.php
 * Tables used: `contact_messages`, `newsletter_subscribers`
 * Support Inquiries & Newsletter Subscribers Manager (Admin+).
 */
require_once __DIR__ . '/auth.php';
require_admin();

$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'admin');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $id = intval($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($id > 0 && $action === 'resolve_inquiry') {
        $lookup = $conn->prepare("SELECT `customer_id`,`status` FROM `contact_messages` WHERE `id` = ? LIMIT 1");
        $lookup->bind_param('i', $id);
        $lookup->execute();
        $inquiry = $lookup->get_result()->fetch_assoc();
        $lookup->close();
        $st = $conn->prepare("UPDATE `contact_messages` SET `status` = 'Resolved' WHERE `id` = ?");
        if ($st) {
            $st->bind_param('i', $id);
            $resolved = $st->execute();
            $msg = $resolved ? 'Support inquiry marked resolved.' : 'Unable to update support inquiry.';
            $st->close();
            if ($resolved && $inquiry && !empty($inquiry['customer_id'])) {
                log_customer_activity('support_ticket_resolved', 'Administrator resolved a customer support inquiry.', intval($inquiry['customer_id']), ['status' => $inquiry['status']], ['status' => 'Resolved'], 'admin');
            }
        }
    } elseif ($id > 0 && $action === 'delete_subscriber') {
        $st = $conn->prepare("DELETE FROM `newsletter_subscribers` WHERE `id` = ?");
        if ($st) {
            $st->bind_param('i', $id);
            $msg = $st->execute() ? 'Newsletter subscriber removed.' : 'Unable to remove newsletter subscriber.';
            $st->close();
        }
    }
}

$messages = [];
$subs = [];
if ($conn) {
    $r1 = mysqli_query($conn, "SELECT * FROM `contact_messages` ORDER BY FIELD(`status`,'Open','Resolved'), `id` DESC");
    if ($r1) while ($row = mysqli_fetch_assoc($r1)) $messages[] = $row;
    $r2 = mysqli_query($conn, "SELECT * FROM `newsletter_subscribers` ORDER BY `id` DESC");
    if ($r2) while ($row = mysqli_fetch_assoc($r2)) $subs[] = $row;
}

render_admin_header('Support & Newsletter', 'inquiries');
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 text-xs">
    <?php if ($msg !== ''): ?><div class="lg:col-span-12 p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200"><?= e($msg); ?></div><?php endif; ?>
    <div class="lg:col-span-8 glass-card rounded-3xl p-5 space-y-3">
        <h2 class="text-base font-black text-white">Customer Support Inquiries</h2>
        <?php if (empty($messages)): ?>
            <p class="text-stone-400">No support messages received yet.</p>
        <?php else: foreach ($messages as $m): ?>
            <div class="p-4 rounded-2xl bg-onyx-900 border border-stone-800 space-y-1.5">
                <div class="flex justify-between">
                    <strong class="text-white"><?= e($m['name']); ?> &bull; <?= e($m['phone']); ?></strong>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $m['status'] === 'Open' ? 'bg-amber-500/20 text-amber-300' : 'bg-emerald-500/20 text-emerald-300'; ?>"><?= e($m['status']); ?></span>
                </div>
                <div class="text-gold-300 font-semibold"><?= e($m['subject']); ?></div>
                <p class="text-stone-300"><?= e($m['message']); ?></p>
                <div class="flex flex-wrap gap-2 pt-1">
                    <?php
                    $reply_phone = preg_replace('/\D/', '', (string)$m['phone']);
                    if (strlen($reply_phone) === 10) $reply_phone = '91' . $reply_phone;
                    $reply_text = 'Hello ' . $m['name'] . ', we received your inquiry about: ' . $m['subject'];
                    ?>
                    <?php if (preg_match('/^91[6-9]\d{9}$/', $reply_phone)): ?>
                        <a href="https://wa.me/<?= e($reply_phone); ?>?text=<?= e(rawurlencode($reply_text)); ?>" target="_blank" rel="noopener noreferrer" class="px-3 py-1 rounded-lg bg-emerald-700 text-white font-bold text-[11px]">Reply on WhatsApp</a>
                    <?php endif; ?>
                    <?php if (!empty($m['email']) && filter_var($m['email'], FILTER_VALIDATE_EMAIL)): ?>
                        <a href="mailto:<?= e($m['email']); ?>?subject=<?= e(rawurlencode('Re: ' . $m['subject'])); ?>" class="px-3 py-1 rounded-lg bg-sky-700 text-white font-bold text-[11px]">Reply by Email</a>
                    <?php endif; ?>
                </div>
                <?php if ($m['status'] === 'Open'): ?>
                    <form method="POST" action="inquiries.php<?= e($as_param); ?>" class="pt-1">
                        <?= csrf_field(); ?><input type="hidden" name="id" value="<?= intval($m['id']); ?>">
                        <input type="hidden" name="action" value="resolve_inquiry">
                        <button type="submit" class="px-3 py-1 rounded-lg bg-emerald-600 text-white font-bold text-[11px]">Mark Resolved</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; endif; ?>
    </div>

    <div class="lg:col-span-4 glass-card rounded-3xl p-5 space-y-3">
        <h2 class="text-base font-black text-white">Newsletter Subscribers (<?= count($subs); ?>)</h2>
        <div class="space-y-1.5 max-h-96 overflow-y-auto">
            <?php foreach ($subs as $s): ?>
                <div class="p-2.5 rounded-xl bg-onyx-900 border border-stone-800 flex items-center justify-between gap-2">
                    <div class="min-w-0"><span class="text-stone-200 break-all"><?= e($s['email']); ?></span><span class="block text-[10px] text-stone-500"><?= e(date('d M Y', strtotime($s['created_at']))); ?></span></div>
                    <form method="POST" action="inquiries.php<?= e($as_param); ?>" onsubmit="return confirm('Remove this email from the newsletter list?');">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="id" value="<?= intval($s['id']); ?>">
                        <input type="hidden" name="action" value="delete_subscriber">
                        <button type="submit" class="text-red-400 hover:underline shrink-0">Remove</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php render_admin_footer(); ?>
