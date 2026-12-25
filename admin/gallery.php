<?php
/**
 * admin/gallery.php
 * Tables used: `gallery`, `activity_logs`
 * Orchard Photo Gallery Manager (Admin+).
 */
require_once __DIR__ . '/auth.php';
require_super_admin();

$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'admin');
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $act = $_POST['action'] ?? '';
    if ($act === 'add_photo') {
        $t_en = trim((string)($_POST['title_en'] ?? ''));
        $t_gu = trim((string)($_POST['title_gu'] ?? $t_en));
        $cat = trim((string)($_POST['category'] ?? 'Farm'));
        $mtype = ($_POST['media_type'] ?? 'photo') === 'video' ? 'video' : 'photo';
        $img_url = trim((string)($_POST['image_url'] ?? ''));
        $vid_url = trim((string)($_POST['video_url'] ?? ''));

        if (!empty($_FILES['photo']) && intval($_FILES['photo']['error']) === UPLOAD_ERR_OK) {
            $up = secure_save_uploaded_image($_FILES['photo'], 'gallery');
            if ($up['ok']) $img_url = $up['path'];
            else $err = $up['error'];
        }

        if ($err === '' && $t_en !== '' && ($img_url !== '' || $vid_url !== '')) {
            $st = $conn->prepare("INSERT INTO `gallery` (`title_en`,`title_gu`,`category`,`media_type`,`image_url`,`video_url`,`is_active`) VALUES (?,?,?,?,?,?,1)");
            $st->bind_param('ssssss', $t_en, $t_gu, $cat, $mtype, $img_url, $vid_url);
            $st->execute();
            $st->close();
            log_activity('Gallery Added', "Added gallery {$mtype} ({$cat}): {$t_en}");
            $msg = 'Gallery media published.';
        }
    } elseif ($act === 'edit_photo') {
        $id = intval($_POST['id'] ?? 0);
        $t_en = trim((string)($_POST['title_en'] ?? ''));
        $t_gu = trim((string)($_POST['title_gu'] ?? $t_en));
        $cat = trim((string)($_POST['category'] ?? 'Farm'));
        $mtype = ($_POST['media_type'] ?? 'photo') === 'video' ? 'video' : 'photo';
        $img_url = trim((string)($_POST['image_url'] ?? ''));
        $vid_url = trim((string)($_POST['video_url'] ?? ''));

        if (!empty($_FILES['photo']) && intval($_FILES['photo']['error']) === UPLOAD_ERR_OK) {
            $up = secure_save_uploaded_image($_FILES['photo'], 'gallery');
            if ($up['ok']) $img_url = $up['path'];
            else $err = $up['error'];
        }

        if ($err === '' && $id > 0 && $t_en !== '' && ($img_url !== '' || $vid_url !== '')) {
            $st = $conn->prepare("UPDATE `gallery` SET `title_en`=?, `title_gu`=?, `category`=?, `media_type`=?, `image_url`=?, `video_url`=? WHERE `id`=?");
            $st->bind_param('ssssssi', $t_en, $t_gu, $cat, $mtype, $img_url, $vid_url, $id);
            if ($st->execute()) {
                log_activity('Gallery Updated', "Updated gallery item #{$id}: {$t_en}");
                $msg = 'Gallery media updated.';
            } else {
                $err = 'Failed to update gallery media.';
            }
            $st->close();
        } elseif ($err === '') {
            $err = 'Add a title and an image or video URL.';
        }
    } elseif ($act === 'delete_photo') {
        $id = intval($_POST['id'] ?? 0);
        mysqli_query($conn, "DELETE FROM `gallery` WHERE `id` = {$id}");
        $msg = 'Gallery media removed.';
    }
}

$items = [];
if ($conn) {
    $res = mysqli_query($conn, "SELECT * FROM `gallery` ORDER BY `id` DESC");
    if ($res) while ($r = mysqli_fetch_assoc($res)) $items[] = $r;
}

render_admin_header('Orchard Gallery Manager', 'gallery');
?>

<div class="space-y-6">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs"><?= e($err); ?></div><?php endif; ?>

    <div class="glass-card rounded-3xl p-6 space-y-4">
        <h2 class="text-base font-black text-white">Add Orchard Photo or Video</h2>
        <form method="POST" enctype="multipart/form-data" action="gallery.php<?= e($as_param); ?>" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="add_photo">
            <input type="text" name="title_en" required placeholder="English Caption *" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="title_gu" required placeholder="Gujarati Caption *" class="rkm-input px-3.5 py-2.5">
            <select name="category" class="rkm-input px-3.5 py-2.5">
                <option value="Farm">Farm Photos</option>
                <option value="Harvest">Mango Harvest Photos</option>
                <option value="Packing">Packing Photos</option>
                <option value="Delivery">Delivery Photos</option>
                <option value="Video">Orchard Video</option>
            </select>
            <select name="media_type" class="rkm-input px-3.5 py-2.5">
                <option value="photo">Photo</option>
                <option value="video">Video</option>
            </select>
            <input type="text" name="image_url" placeholder="Photo URL (or upload file below)" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="video_url" placeholder="Video URL (YouTube/MP4 link for videos)" class="rkm-input px-3.5 py-2.5">
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="text-stone-300 md:col-span-2">
            <div class="md:col-span-2 flex justify-end"><button type="submit" class="gold-btn px-6 py-2.5 text-xs">Publish Media</button></div>
        </form>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <?php foreach ($items as $g): ?>
        <div class="glass-card rounded-2xl overflow-hidden text-xs">
            <img src="<?= e(resolve_media_url($g['image_url'], 'banner')); ?>" class="w-full h-44 object-cover">
            <div class="p-4 space-y-3">
                <div><strong class="text-white"><?= e($g['title_en']); ?></strong><div class="text-stone-400"><?= e($g['title_gu']); ?></div></div>
                <details>
                    <summary class="text-gold-300 cursor-pointer font-bold">Edit media</summary>
                    <form method="POST" enctype="multipart/form-data" action="gallery.php<?= e($as_param); ?>" class="grid grid-cols-1 gap-2 pt-3">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="action" value="edit_photo">
                        <input type="hidden" name="id" value="<?= intval($g['id']); ?>">
                        <input type="text" name="title_en" value="<?= e($g['title_en']); ?>" required class="rkm-input px-3 py-2">
                        <input type="text" name="title_gu" value="<?= e($g['title_gu']); ?>" required class="rkm-input px-3 py-2">
                        <select name="category" class="rkm-input px-3 py-2">
                            <?php foreach (['Farm', 'Harvest', 'Packing', 'Delivery', 'Video'] as $category): ?>
                                <option value="<?= e($category); ?>" <?= $g['category'] === $category ? 'selected' : ''; ?>><?= e($category); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="media_type" class="rkm-input px-3 py-2">
                            <option value="photo" <?= ($g['media_type'] ?? 'photo') === 'photo' ? 'selected' : ''; ?>>Photo</option>
                            <option value="video" <?= ($g['media_type'] ?? 'photo') === 'video' ? 'selected' : ''; ?>>Video</option>
                        </select>
                        <input type="text" name="image_url" value="<?= e($g['image_url']); ?>" placeholder="Image URL" class="rkm-input px-3 py-2">
                        <input type="text" name="video_url" value="<?= e($g['video_url']); ?>" placeholder="Video URL" class="rkm-input px-3 py-2">
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="text-stone-300">
                        <button type="submit" class="gold-btn px-4 py-2 font-bold">Save Media</button>
                    </form>
                </details>
                <form method="POST" action="gallery.php<?= e($as_param); ?>" onsubmit="return confirm('Remove this gallery item?');">
                    <?= csrf_field(); ?><input type="hidden" name="action" value="delete_photo"><input type="hidden" name="id" value="<?= intval($g['id']); ?>">
                    <button type="submit" class="text-red-400 hover:underline">Delete</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php render_admin_footer(); ?>
