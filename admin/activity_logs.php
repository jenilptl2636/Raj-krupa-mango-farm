<?php
/**
 * admin/activity_logs.php
 * Tables used: `activity_logs`
 * Administrative Activity Trail Viewer (Admin+).
 */
require_once __DIR__ . '/auth.php';
require_owner();

$conn = get_db_connection();
$logs = [];
if ($conn) {
    $res = mysqli_query($conn, "SELECT * FROM `activity_logs` ORDER BY `id` DESC LIMIT 150");
    if ($res) while ($r = mysqli_fetch_assoc($res)) $logs[] = $r;
}

render_admin_header('System Activity Logs', 'activity_logs');
?>

<div class="glass-card rounded-3xl p-5 overflow-x-auto">
    <table class="w-full text-xs text-left">
        <thead>
            <tr class="border-b border-stone-800 text-stone-400 uppercase">
                <th class="py-2.5 pr-4">Actor</th>
                <th class="py-2.5 pr-4">Action</th>
                <th class="py-2.5 pr-4">Details</th>
                <th class="py-2.5 pr-4">IP</th>
                <th class="py-2.5 text-right">Timestamp</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-800/70">
            <?php foreach ($logs as $l): ?>
            <tr>
                <td class="py-2.5 pr-4">
                    <strong class="text-white"><?= e($l['username']); ?></strong>
                    <div class="text-[10px] text-gold-400 uppercase"><?= e($l['role']); ?></div>
                </td>
                <td class="py-2.5 pr-4 font-bold text-gold-300"><?= e($l['action']); ?></td>
                <td class="py-2.5 pr-4 text-stone-300"><?= e($l['details']); ?></td>
                <td class="py-2.5 pr-4 font-mono text-stone-400"><?= e($l['ip_address']); ?></td>
                <td class="py-2.5 text-right text-stone-400"><?= e($l['created_at']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php render_admin_footer(); ?>
