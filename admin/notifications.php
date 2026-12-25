<?php
/**
 * admin/notifications.php
 * Tables used: `notifications`, `activity_logs`
 * Admin+ Customer & Team Notification Dispatcher.
 */
require_once __DIR__ . '/auth.php';
require_super_admin();

$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'admin');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $act = $_POST['action'] ?? '';
    if ($act === 'send_notif') {
        $role = trim((string)($_POST['target_role'] ?? 'all_customers'));
        $phone = preg_replace('/\D/', '', (string)($_POST['target_phone'] ?? ''));
        $t_en = trim((string)($_POST['title_en'] ?? ''));
        $t_gu = trim((string)($_POST['title_gu'] ?? $t_en));
        $m_en = trim((string)($_POST['message_en'] ?? ''));
        $m_gu = trim((string)($_POST['message_gu'] ?? $m_en));
        if ($t_en !== '' && $m_en !== '') {
            $st = $conn->prepare("INSERT INTO `notifications` (`target_role`,`target_phone`,`title_en`,`title_gu`,`message_en`,`message_gu`) VALUES (?,?,?,?,?,?)");
            $tp = $phone !== '' ? $phone : null;
            $st->bind_param('ssssss', $role, $tp, $t_en, $t_gu, $m_en, $m_gu);
            $st->execute();
            $st->close();
            log_activity('Notification Dispatched', "Sent notification '{$t_en}' to {$role}");
            $msg = 'Notification sent successfully.';
        }
    } elseif ($act === 'delete_notif') {
        $id = intval($_POST['id'] ?? 0);
        mysqli_query($conn, "DELETE FROM `notifications` WHERE `id` = {$id}");
        $msg = 'Notification deleted.';
    }
}

$list = [];
if ($conn) {
    $res = mysqli_query($conn, "SELECT * FROM `notifications` ORDER BY `id` DESC LIMIT 50");
    if ($res) while ($r = mysqli_fetch_assoc($res)) $list[] = $r;
}

render_admin_header('Notifications Broadcast', 'notifications');
?>

<div class="space-y-6">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>

    <div class="glass-card rounded-3xl p-6 space-y-4">
        <h2 class="text-base font-black text-white">Send New Notification</h2>
        <form method="POST" action="notifications.php<?= e($as_param); ?>" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <?= csrf_field(); ?><input type="hidden" name="action" value="send_notif">
            <select name="target_role" class="rkm-input px-3.5 py-2.5"><option value="all_customers">All Customers</option><option value="customer">Specific Customer Phone</option></select>
            <input type="text" name="target_phone" placeholder="Customer Phone (Optional)" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="title_en" required placeholder="English Title *" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="title_gu" required placeholder="Gujarati Title *" class="rkm-input px-3.5 py-2.5">
            <textarea name="message_en" rows="2" required placeholder="English Message *" class="rkm-input px-3.5 py-2.5"></textarea>
            <textarea name="message_gu" rows="2" required placeholder="Gujarati Message *" class="rkm-input px-3.5 py-2.5"></textarea>
            <div class="md:col-span-2 flex justify-end"><button type="submit" class="gold-btn px-6 py-2.5 text-xs">Send Notification</button></div>
        </form>
    </div>

    <div class="space-y-2.5 text-xs">
        <?php foreach ($list as $n): ?>
        <div class="glass-card rounded-2xl p-4 flex justify-between items-center gap-3">
            <div><strong class="text-gold-300"><?= e($n['title_en']); ?></strong> <span class="text-stone-400">(&rarr; <?= e($n['target_role']); ?> <?= e($n['target_phone']); ?>)</span><p class="text-stone-300 mt-0.5"><?= e($n['message_en']); ?></p></div>
            <form method="POST" action="notifications.php<?= e($as_param); ?>"><?= csrf_field(); ?><input type="hidden" name="action" value="delete_notif"><input type="hidden" name="id" value="<?= intval($n['id']); ?>"><button type="submit" class="text-red-400 hover:underline">Delete</button></form>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php render_admin_footer(); ?>
