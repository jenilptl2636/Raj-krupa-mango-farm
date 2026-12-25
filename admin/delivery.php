<?php
/**
 * admin/delivery.php
 * Tables used: `delivery_areas`, `activity_logs`
 * Delivery Cities, PIN Codes, Transit Days & Shipping Charge Manager (Admin+).
 */
require_once __DIR__ . '/auth.php';
require_admin();

$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'admin');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $act = $_POST['action'] ?? '';
    if ($act === 'add_area') {
        $city = trim((string)($_POST['city_name'] ?? ''));
        $pin = trim((string)($_POST['pincode'] ?? ''));
        $days = trim((string)($_POST['estimated_days'] ?? '2-3 Days'));
        $chg = floatval($_POST['delivery_charge'] ?? 0);
        $notes = trim((string)($_POST['notes'] ?? ''));
        $st = $conn->prepare("INSERT INTO `delivery_areas` (`city_name`,`pincode`,`estimated_days`,`delivery_charge`,`is_active`,`notes`) VALUES (?,?,?,?,1,?)");
        $st->bind_param('sssds', $city, $pin, $days, $chg, $notes);
        $st->execute();
        $st->close();
        log_activity('Delivery Area Added', "Added {$city} ({$pin})");
        $msg = "Added delivery area {$city}.";
    } elseif ($act === 'update_area') {
        $id = intval($_POST['id'] ?? 0);
        $days = trim((string)($_POST['estimated_days'] ?? ''));
        $chg = floatval($_POST['delivery_charge'] ?? 0);
        $active = !empty($_POST['is_active']) ? 1 : 0;
        $st = $conn->prepare("UPDATE `delivery_areas` SET `estimated_days` = ?, `delivery_charge` = ?, `is_active` = ? WHERE `id` = ?");
        $st->bind_param('sdii', $days, $chg, $active, $id);
        $st->execute();
        $st->close();
        log_activity('Delivery Area Updated', "Updated Area ID #{$id}");
        $msg = "Delivery area #{$id} updated.";
    } elseif ($act === 'delete_area') {
        $id = intval($_POST['id'] ?? 0);
        mysqli_query($conn, "DELETE FROM `delivery_areas` WHERE `id` = {$id}");
        log_activity('Delivery Area Deleted', "Deleted Area ID #{$id}");
        $msg = "Delivery area removed.";
    }
}

$areas = [];
if ($conn) {
    $res = mysqli_query($conn, "SELECT * FROM `delivery_areas` ORDER BY `id` ASC");
    if ($res) while ($r = mysqli_fetch_assoc($res)) $areas[] = $r;
}

render_admin_header('Delivery Areas & Pincodes', 'delivery');
?>

<div class="space-y-6">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>

    <div class="glass-card rounded-3xl p-6 space-y-4">
        <h2 class="text-base font-black text-white">Add Delivery City / PIN Code</h2>
        <form method="POST" action="delivery.php<?= e($as_param); ?>" class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-xs">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="add_area">
            <input type="text" name="city_name" required placeholder="City Name *" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="pincode" required maxlength="10" placeholder="PIN Code *" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="estimated_days" required value="1-2 Days" placeholder="Transit Time" class="rkm-input px-3.5 py-2.5">
            <input type="number" step="0.01" name="delivery_charge" value="0" placeholder="Charge (₹)" class="rkm-input px-3.5 py-2.5">
            <button type="submit" class="gold-btn py-2.5 text-xs">Add Area</button>
        </form>
    </div>

    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-stone-800 text-stone-400 uppercase">
                    <th class="py-2.5 pr-4">City</th>
                    <th class="py-2.5 pr-4">PIN Code</th>
                    <th class="py-2.5 pr-4">Transit Time &amp; Charge</th>
                    <th class="py-2.5 text-right">Remove</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800/70">
                <?php foreach ($areas as $a): ?>
                <tr>
                    <td class="py-3 pr-4 font-bold text-white"><?= e($a['city_name']); ?></td>
                    <td class="py-3 pr-4 font-mono text-gold-400"><?= e($a['pincode']); ?></td>
                    <td class="py-3 pr-4">
                        <form method="POST" action="delivery.php<?= e($as_param); ?>" class="flex flex-wrap items-center gap-2">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="action" value="update_area">
                            <input type="hidden" name="id" value="<?= intval($a['id']); ?>">
                            <input type="text" name="estimated_days" value="<?= e($a['estimated_days']); ?>" class="rkm-input px-2.5 py-1.5 w-32 text-xs">
                            <input type="number" step="0.01" name="delivery_charge" value="<?= e($a['delivery_charge']); ?>" class="rkm-input px-2.5 py-1.5 w-24 text-xs">
                            <label class="flex items-center gap-1"><input type="checkbox" name="is_active" value="1" <?= intval($a['is_active']) === 1 ? 'checked' : ''; ?>> Active</label>
                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-gold-500 text-onyx-950 font-bold text-[11px]">Save</button>
                        </form>
                    </td>
                    <td class="py-3 text-right">
                        <form method="POST" action="delivery.php<?= e($as_param); ?>" onsubmit="return confirm('Delete area?');">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="action" value="delete_area">
                            <input type="hidden" name="id" value="<?= intval($a['id']); ?>">
                            <button type="submit" class="text-red-400 hover:underline">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php render_admin_footer(); ?>
