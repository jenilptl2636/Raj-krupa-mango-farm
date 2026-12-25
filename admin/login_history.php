<?php
/**
 * admin/login_history.php
 * Tables used: `login_history`
 * Complete Login Activity Audit Viewer (Admin+).
 */
require_once __DIR__ . '/auth.php';
require_owner();

$conn = get_db_connection();
$rows = [];
if ($conn) {
    $res = mysqli_query($conn, "SELECT * FROM `login_history` ORDER BY `id` DESC LIMIT 150");
    if ($res) while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
}

render_admin_header('Login Activity History', 'login_history');
?>

<div class="glass-card rounded-3xl p-5 overflow-x-auto">
    <table class="w-full text-xs text-left">
        <thead>
            <tr class="border-b border-stone-800 text-stone-400 uppercase">
                <th class="py-2.5 pr-4">User &amp; Role</th>
                <th class="py-2.5 pr-4">IP Address</th>
                <th class="py-2.5 pr-4">Device / Browser</th>
                <th class="py-2.5 pr-4">Login Time</th>
                <th class="py-2.5 pr-4">Logout / Duration</th>
                <th class="py-2.5 text-right">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-800/70">
            <?php foreach ($rows as $r): ?>
            <tr>
                <td class="py-3 pr-4">
                    <strong class="text-white"><?= e($r['username']); ?></strong>
                    <div class="text-[10px] text-gold-400 uppercase"><?= e(get_role_display_name($r['role'])); ?></div>
                </td>
                <td class="py-3 pr-4 font-mono text-stone-300"><?= e($r['ip_address']); ?></td>
                <td class="py-3 pr-4 text-stone-300">
                    <div><?= e($r['browser']); ?> &bull; <?= e($r['os']); ?></div>
                    <div class="text-[10px] text-stone-500"><?= e($r['device']); ?></div>
                </td>
                <td class="py-3 pr-4 text-stone-300"><?= e($r['login_time']); ?></td>
                <td class="py-3 pr-4 text-stone-400"><?= e($r['logout_time'] ?: 'Active / Unclosed'); ?> <?= $r['session_duration'] ? '(' . e($r['session_duration']) . ')' : ''; ?></td>
                <td class="py-3 text-right">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $r['status'] === 'Success' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-red-500/20 text-red-300'; ?>"><?= e($r['status']); ?> (<?= e($r['otp_status']); ?>)</span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php render_admin_footer(); ?>
