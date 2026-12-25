<?php
/**
 * admin/banners.php
 * Tables used: `banners`, `activity_logs`
 * Promotional Banner Manager (Admin and above).
 */
require_once __DIR__ . '/auth.php';
require_admin();

$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'admin');
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $act = $_POST['action'] ?? '';
    if ($act === 'add_banner') {
        $type = trim((string)($_POST['banner_type'] ?? 'homepage'));
        $title = trim((string)($_POST['title'] ?? ''));
        $sub = trim((string)($_POST['subtitle'] ?? ''));
        $img = trim((string)($_POST['image_url'] ?? ''));
        $link = trim((string)($_POST['link_url'] ?? ''));
        if (isset($_FILES['banner_image']) && intval($_FILES['banner_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = secure_save_uploaded_image($_FILES['banner_image'], 'banners');
            if ($up['ok']) $img = $up['path'];
            else $err = $up['error'];
        }
        if ($err === '' && ($title === '' || $img === '')) {
            $err = 'Enter an image URL or choose an image file.';
        }
        if ($err === '') {
            $st = $conn->prepare("INSERT INTO `banners` (`banner_type`,`title`,`subtitle`,`image_url`,`link_url`,`is_active`) VALUES (?,?,?,?,?,1)");
            $st->bind_param('sssss', $type, $title, $sub, $img, $link);
            $st->execute();
            $st->close();
            log_activity('Banner Added', "Added banner: {$title}");
            $msg = 'Banner added successfully.';
        }
    } elseif ($act === 'toggle_banner') {
        $id = intval($_POST['id'] ?? 0);
        mysqli_query($conn, "UPDATE `banners` SET `is_active` = IF(`is_active`=1, 0, 1) WHERE `id` = {$id}");
        log_activity('Banner Toggled', "Toggled Banner #{$id}");
        $msg = 'Banner status updated.';
    } elseif ($act === 'delete_banner') {
        $id = intval($_POST['id'] ?? 0);
        mysqli_query($conn, "DELETE FROM `banners` WHERE `id` = {$id}");
        log_activity('Banner Deleted', "Deleted Banner #{$id}");
        $msg = 'Banner deleted.';
    }
}

$banners = [];
if ($conn) {
    $res = mysqli_query($conn, "SELECT * FROM `banners` ORDER BY `id` DESC");
    if ($res) while ($r = mysqli_fetch_assoc($res)) $banners[] = $r;
}

render_admin_header('Promotional Banners', 'banners');
?>

<div class="space-y-6">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs"><?= e($err); ?></div><?php endif; ?>

    <div class="glass-card rounded-3xl p-6 space-y-4">
        <h2 class="text-base font-black text-white">Create Banner</h2>
        <form method="POST" enctype="multipart/form-data" action="banners.php<?= e($as_param); ?>" class="grid grid-cols-1 sm:grid-cols-5 gap-3 text-xs">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="add_banner">
            <select name="banner_type" class="rkm-input px-3.5 py-2.5">
                <option value="homepage">Homepage</option>
                <option value="offer">Offer</option>
                <option value="festival">Festival</option>
            </select>
            <input type="text" name="title" required placeholder="Banner Title *" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="subtitle" placeholder="Subtitle" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="image_url" placeholder="Image URL (optional if choosing a file)" class="rkm-input px-3.5 py-2.5">
            <input type="file" name="banner_image" accept="image/jpeg,image/png,image/webp" class="rkm-input px-3.5 py-2.5 text-stone-300">
            <button type="submit" class="gold-btn py-2.5 text-xs">Publish Banner</button>
        </form>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php if (empty($banners)): ?>
            <div class="glass-card rounded-2xl p-6 text-xs text-stone-400 md:col-span-2 text-center">No banners in `banners` table yet. Storefront falls back to `settings.banner_homepage`.</div>
        <?php else: foreach ($banners as $b): ?>
            <div class="glass-card rounded-2xl p-4 flex items-center justify-between gap-4 text-xs">
                <div class="flex items-center gap-3 min-w-0">
                    <img src="<?= e(resolve_media_url($b['image_url'], 'banner')); ?>" class="w-20 h-14 rounded-xl object-cover bg-onyx-900 shrink-0"
                         onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/banner-placeholder.svg')); ?>';">
                    <div class="min-w-0">
                        <span class="text-[10px] font-bold uppercase text-gold-400"><?= e($b['banner_type']); ?></span>
                        <div class="font-bold text-white truncate"><?= e($b['title']); ?></div>
                        <div class="text-stone-400 truncate"><?= e($b['subtitle']); ?></div>
                    </div>
                </div>
                <div class="flex gap-2 shrink-0">
                    <form method="POST" action="banners.php<?= e($as_param); ?>">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="action" value="toggle_banner">
                        <input type="hidden" name="id" value="<?= intval($b['id']); ?>">
                        <button type="submit" class="px-3 py-1.5 rounded-xl font-bold <?= intval($b['is_active']) === 1 ? 'bg-emerald-600/20 text-emerald-300' : 'bg-stone-800 text-stone-400'; ?>">
                            <?= intval($b['is_active']) === 1 ? 'Active' : 'Hidden'; ?>
                        </button>
                    </form>
                    <form method="POST" action="banners.php<?= e($as_param); ?>" onsubmit="return confirm('Delete banner?');">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="action" value="delete_banner">
                        <input type="hidden" name="id" value="<?= intval($b['id']); ?>">
                        <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-red-950/70 text-red-300"><i class="fa-solid fa-trash"></i></button>
                    </form>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<?php render_admin_footer(); ?>
