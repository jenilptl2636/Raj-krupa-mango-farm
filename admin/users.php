<?php
/**
 * admin/users.php
 * Tables used: `admin_users`, `activity_logs`, `security_logs`
 * RBAC User Management enforcing:
 * - Farm Owner: manages everyone (cannot delete self)
 * - Super Admin: cannot modify/delete/edit Farm Owner or create Farm Owners
 * - Admin: can only manage Staff accounts
 */
require_once __DIR__ . '/auth.php';
require_owner();

$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'admin');
$my_role = $_SESSION['admin_role'] ?? 'admin';
$my_id = intval($_SESSION['admin_id'] ?? 0);
$msg = '';
$err = '';

function can_manage_target_role($actor_role, $target_role) {
    if ($actor_role === 'owner') return true;
    if ($actor_role === 'super_admin') return in_array($target_role, ['super_admin', 'admin', 'staff'], true);
    if ($actor_role === 'admin') return ($target_role === 'staff');
    return false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid CSRF security token.';
    } else {
        $act = $_POST['action'] ?? '';

        if ($act === 'add_user') {
            $uname = trim((string)($_POST['username'] ?? ''));
            $name = trim((string)($_POST['name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $phone = trim((string)($_POST['phone'] ?? ''));
            $role = trim((string)($_POST['role'] ?? 'staff'));
            $pwd = trim((string)($_POST['password'] ?? ''));

            if (!can_manage_target_role($my_role, $role)) {
                $err = 'Permission Denied: You cannot assign the role "' . get_role_display_name($role) . '".';
            } elseif ($uname === '' || $name === '' || strlen($pwd) < 6) {
                $err = 'Username, Full Name, and Password (min 6 chars) are required.';
            } else {
                $chk = $conn->prepare("SELECT `id` FROM `admin_users` WHERE `username` = ? LIMIT 1");
                $chk->bind_param('s', $uname);
                $chk->execute();
                $exists = $chk->get_result()->fetch_assoc();
                $chk->close();

                if ($exists) {
                    $err = "Username '{$uname}' already exists.";
                } else {
                    $hash = password_hash($pwd, PASSWORD_BCRYPT);
                    $ins = $conn->prepare("INSERT INTO `admin_users` (`username`,`password`,`name`,`role`,`email`,`phone`,`status`) VALUES (?,?,?,?,?,?,'active')");
                    $ins->bind_param('ssssss', $uname, $hash, $name, $role, $email, $phone);
                    if ($ins->execute()) {
                        log_activity('User Created', "Created {$role} user: {$uname}");
                        $msg = get_role_display_name($role) . ' Added Successfully!';
                    } else {
                        $err = 'Could not create user.';
                    }
                    $ins->close();
                }
            }
        } elseif ($act === 'edit_user') {
            $uid = intval($_POST['user_id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $phone = trim((string)($_POST['phone'] ?? ''));
            $new_role = trim((string)($_POST['role'] ?? 'staff'));
            $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
            $new_pwd = trim((string)($_POST['new_password'] ?? ''));

            $t_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT `role` FROM `admin_users` WHERE `id` = {$uid} LIMIT 1"));
            $cur_role = $t_res['role'] ?? '';

            if (!$t_res || !can_manage_target_role($my_role, $cur_role) || !can_manage_target_role($my_role, $new_role)) {
                log_security('Unauthorized Role Edit', 'High', "Attempted restricted edit on User #{$uid}", $_SESSION['admin_user'] ?? '');
                $err = 'Permission Denied: Cannot modify this account or assign that role.';
            } else {
                if ($new_pwd !== '') {
                    $hash = password_hash($new_pwd, PASSWORD_BCRYPT);
                    $up = $conn->prepare("UPDATE `admin_users` SET `name`=?, `email`=?, `phone`=?, `role`=?, `status`=?, `password`=? WHERE `id`=?");
                    $up->bind_param('ssssssi', $name, $email, $phone, $new_role, $status, $hash, $uid);
                } else {
                    $up = $conn->prepare("UPDATE `admin_users` SET `name`=?, `email`=?, `phone`=?, `role`=?, `status`=? WHERE `id`=?");
                    $up->bind_param('sssssi', $name, $email, $phone, $new_role, $status, $uid);
                }
                $up->execute();
                $up->close();
                log_activity('User Updated', "Updated details for User ID #{$uid}");
                $msg = "User #{$uid} updated successfully.";
            }
        } elseif ($act === 'toggle_status') {
            $uid = intval($_POST['user_id'] ?? 0);
            $t_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT `role`, `status` FROM `admin_users` WHERE `id` = {$uid} LIMIT 1"));
            if (!$t_res || !can_manage_target_role($my_role, $t_res['role']) || $uid === $my_id) {
                $err = 'Cannot change status for that user.';
            } else {
                $nxt = ($t_res['status'] === 'active') ? 'inactive' : 'active';
                $up = $conn->prepare("UPDATE `admin_users` SET `status` = ? WHERE `id` = ?");
                $up->bind_param('si', $nxt, $uid);
                $up->execute();
                $up->close();
                log_activity('User Status Toggled', "User #{$uid} status changed to {$nxt}");
                $msg = "User #{$uid} is now {$nxt}.";
            }
        } elseif ($act === 'delete_user') {
            $uid = intval($_POST['user_id'] ?? 0);
            $t_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT `username`, `role` FROM `admin_users` WHERE `id` = {$uid} LIMIT 1"));
            if (!$t_res || $uid === $my_id || $t_res['role'] === 'owner' || !can_manage_target_role($my_role, $t_res['role'])) {
                $err = 'Cannot delete Farm Owner or your own active account.';
            } else {
                mysqli_query($conn, "DELETE FROM `admin_users` WHERE `id` = {$uid}");
                log_activity('User Deleted', "Deleted user {$t_res['username']} ({$t_res['role']})");
                $msg = "User '{$t_res['username']}' deleted.";
            }
        }
    }
}

$search = trim((string)($_GET['search'] ?? ''));
$f_role = trim((string)($_GET['role'] ?? ''));
$f_status = trim((string)($_GET['status'] ?? ''));
$where = ['1=1'];
if ($my_role === 'super_admin') {
    // Super Admin cannot see Farm Owner account or Owner personal contact info
    $where[] = "`role` != 'owner'";
} elseif ($my_role === 'admin') {
    // Admin cannot see Owner or Super Admin accounts or personal details
    $where[] = "`role` IN ('admin', 'staff')";
}
$params = [];
$types = '';
if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = "(`username` LIKE ? OR `name` LIKE ? OR `email` LIKE ? OR `phone` LIKE ?)";
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}
if ($f_role !== '') { $where[] = "`role` = ?"; $params[] = $f_role; $types .= 's'; }
if ($f_status !== '') { $where[] = "`status` = ?"; $params[] = $f_status; $types .= 's'; }

$users = [];
if ($conn) {
    $sql = "SELECT `id`,`username`,`name`,`role`,`email`,`phone`,`status`,`last_login` FROM `admin_users` WHERE " . implode(' AND ', $where) . " ORDER BY FIELD(`role`,'owner','super_admin','admin','staff'), `id` ASC";
    $st = $conn->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    $res = $st->get_result();
    while ($r = $res->fetch_assoc()) $users[] = $r;
    $st->close();
}

render_admin_header('User & Role Management', 'users');
?>

<div class="space-y-6">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs"><?= e($err); ?></div><?php endif; ?>

    <!-- Create User Form -->
    <div class="glass-card rounded-3xl p-6 space-y-4">
        <h2 class="text-base font-black text-white">Add Staff / Admin / Super Admin</h2>
        <form method="POST" action="users.php<?= e($as_param); ?>" class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="add_user">
            <input type="text" name="username" required placeholder="Username *" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="name" required placeholder="Full Name *" class="rkm-input px-3.5 py-2.5">
            <select name="role" class="rkm-input px-3.5 py-2.5">
                <option value="staff">Staff Member</option>
                <?php if (is_super_admin()): ?><option value="admin">Admin</option><?php endif; ?>
                <?php if (is_super_admin()): ?><option value="super_admin">Super Admin</option><?php endif; ?>
                <?php if (is_owner()): ?><option value="owner">Farm Owner</option><?php endif; ?>
            </select>
            <input type="email" name="email" placeholder="Email Address" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="phone" placeholder="Mobile Number" class="rkm-input px-3.5 py-2.5">
            <input type="password" name="password" required minlength="6" placeholder="Password (min 6 chars) *" class="rkm-input px-3.5 py-2.5">
            <div class="md:col-span-3 flex justify-end">
                <button type="submit" class="gold-btn px-6 py-2.5 text-xs">Add User</button>
            </div>
        </form>
    </div>

    <!-- Search & Filter -->
    <div class="glass-card rounded-2xl p-4">
        <form method="GET" action="users.php" class="flex flex-wrap gap-2 text-xs">
            <input type="hidden" name="as_role" value="<?= e($my_role); ?>">
            <input type="text" name="search" value="<?= e($search); ?>" placeholder="Search username, name, email, phone..." class="rkm-input px-3.5 py-2 w-64">
            <select name="role" class="rkm-input px-3 py-2">
                <option value="">All Roles</option>
                <option value="owner" <?= $f_role === 'owner' ? 'selected' : ''; ?>>Farm Owner</option>
                <option value="super_admin" <?= $f_role === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                <option value="admin" <?= $f_role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                <option value="staff" <?= $f_role === 'staff' ? 'selected' : ''; ?>>Staff Member</option>
            </select>
            <select name="status" class="rkm-input px-3 py-2">
                <option value="">All Status</option>
                <option value="active" <?= $f_status === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?= $f_status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
            <button type="submit" class="gold-btn px-4 py-2">Filter</button>
        </form>
    </div>

    <!-- User Table -->
    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-stone-800 text-stone-400 uppercase">
                    <th class="py-2.5 pr-4">User</th>
                    <th class="py-2.5 pr-4">Role</th>
                    <th class="py-2.5 pr-4">Contact</th>
                    <th class="py-2.5 pr-4">Status</th>
                    <th class="py-2.5 pr-4">Last Login</th>
                    <th class="py-2.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800/70">
                <?php foreach ($users as $u): $editable = can_manage_target_role($my_role, $u['role']); ?>
                <tr>
                    <td class="py-3 pr-4">
                        <div class="font-bold text-white"><?= e($u['name']); ?></div>
                        <div class="text-[11px] font-mono text-gold-400">@<?= e($u['username']); ?></div>
                    </td>
                    <td class="py-3 pr-4"><span class="px-2.5 py-0.5 rounded-full bg-onyx-850 border border-gold-500/30 text-gold-300 text-[10px] font-bold uppercase"><?= e(get_role_display_name($u['role'])); ?></span></td>
                    <td class="py-3 pr-4 text-stone-300">
                        <div><?= e($u['email'] ?: '-'); ?></div>
                        <div class="text-[11px] text-stone-400"><?= e($u['phone'] ?: '-'); ?></div>
                    </td>
                    <td class="py-3 pr-4">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $u['status'] === 'active' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-red-500/20 text-red-300'; ?>"><?= e(ucfirst($u['status'])); ?></span>
                    </td>
                    <td class="py-3 pr-4 text-stone-400"><?= e($u['last_login'] ?: 'Never'); ?></td>
                    <td class="py-3 text-right space-x-2">
                        <?php if ($editable): ?>
                            <button type="button" onclick='openEditUser(<?= htmlspecialchars(json_encode($u), ENT_QUOTES, "UTF-8"); ?>)' class="text-gold-400 font-bold hover:underline">Edit</button>
                            <?php if (intval($u['id']) !== $my_id): ?>
                            <form method="POST" action="users.php<?= e($as_param); ?>" class="inline">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="user_id" value="<?= intval($u['id']); ?>">
                                <button type="submit" class="text-stone-300 hover:text-white underline"><?= $u['status'] === 'active' ? 'Deactivate' : 'Activate'; ?></button>
                            </form>
                            <?php if ($u['role'] !== 'owner'): ?>
                            <form method="POST" action="users.php<?= e($as_param); ?>" class="inline" onsubmit="return confirm('Delete this user?');">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?= intval($u['id']); ?>">
                                <button type="submit" class="text-red-400 hover:underline">Delete</button>
                            </form>
                            <?php endif; endif; ?>
                        <?php else: ?>
                            <span class="text-stone-500 text-[11px]">Protected</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
    <div class="glass-card rounded-3xl max-w-md w-full p-6 space-y-4 text-xs">
        <div class="flex justify-between items-center border-b border-stone-800 pb-3">
            <h3 class="text-base font-black text-white">Edit User Account</h3>
            <button type="button" onclick="document.getElementById('editUserModal').classList.add('hidden')" class="text-stone-400"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="users.php<?= e($as_param); ?>" class="space-y-3">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="edit_user">
            <input type="hidden" name="user_id" id="eu_id">
            <input type="text" name="name" id="eu_name" required placeholder="Full Name" class="rkm-input w-full px-3.5 py-2.5">
            <input type="email" name="email" id="eu_email" placeholder="Email" class="rkm-input w-full px-3.5 py-2.5">
            <input type="text" name="phone" id="eu_phone" placeholder="Mobile" class="rkm-input w-full px-3.5 py-2.5">
            <select name="role" id="eu_role" class="rkm-input w-full px-3.5 py-2.5">
                <option value="staff">Staff Member</option>
                <?php if (is_super_admin()): ?><option value="admin">Admin</option><option value="super_admin">Super Admin</option><?php endif; ?>
                <?php if (is_owner()): ?><option value="owner">Farm Owner</option><?php endif; ?>
            </select>
            <select name="status" id="eu_status" class="rkm-input w-full px-3.5 py-2.5">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <input type="password" name="new_password" minlength="6" placeholder="New Password (leave blank to keep current)" class="rkm-input w-full px-3.5 py-2.5">
            <button type="submit" class="gold-btn w-full py-3 text-xs">Save User</button>
        </form>
    </div>
</div>
<script>
function openEditUser(u) {
    document.getElementById('eu_id').value = u.id;
    document.getElementById('eu_name').value = u.name;
    document.getElementById('eu_email').value = u.email || '';
    document.getElementById('eu_phone').value = u.phone || '';
    document.getElementById('eu_role').value = u.role;
    document.getElementById('eu_status').value = u.status;
    document.getElementById('editUserModal').classList.remove('hidden');
}
</script>

<?php render_admin_footer(); ?>
