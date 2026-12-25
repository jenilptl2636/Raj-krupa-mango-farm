<?php
/**
 * admin/security_logs.php
 * Tables used: `security_logs`, `login_attempts`
 * Cyber Security Events, Lockouts & Brute-Force Monitor (Super Admin and Farm Owner only).
 */
require_once __DIR__ . '/auth.php';
require_owner();

$conn = get_db_connection();
$logs = [];
if ($conn) {
    $res = mysqli_query($conn, "SELECT * FROM `security_logs` ORDER BY `id` DESC LIMIT 150");
    if ($res) while ($r = mysqli_fetch_assoc($res)) $logs[] = $r;
}

render_admin_header('Security & Threat Logs', 'security_logs');
?>

<div class="glass-card rounded-3xl p-5 overflow-x-auto">
    <table class="w-full text-xs text-left">
        <thead>
            <tr class="border-b border-stone-800 text-stone-400 uppercase">
                <th class="py-2.5 pr-4">Severity</th>
                <th class="py-2.5 pr-4">Event Type</th>
                <th class="py-2.5 pr-4">Attempted ID / Actor</th>
                <th class="py-2.5 pr-4">Details</th>
                <th class="py-2.5 pr-4">IP Address</th>
                <th class="py-2.5 text-right">Time</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-800/70">
            <?php foreach ($logs as $s):
                $sev_cls = $s['severity'] === 'Critical' ? 'bg-red-600/30 text-red-300' : ($s['severity'] === 'High' ? 'bg-orange-500/20 text-orange-300' : 'bg-amber-500/20 text-amber-300');
            ?>
            <tr>
                <td class="py-3 pr-4"><span class="px-2.5 py-0.5 rounded-full text-[10px] font-black <?= $sev_cls; ?>"><?= e($s['severity']); ?></span></td>
                <td class="py-3 pr-4 font-bold text-white"><?= e($s['event_type']); ?></td>
                <td class="py-3 pr-4 font-mono text-gold-400"><?= e($s['username_attempted'] ?: '-'); ?></td>
                <td class="py-3 pr-4 text-stone-300"><?= e($s['details']); ?></td>
                <td class="py-3 pr-4 font-mono text-stone-400"><?= e($s['ip_address']); ?></td>
                <td class="py-3 text-right text-stone-400"><?= e($s['created_at']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php render_admin_footer(); ?>
