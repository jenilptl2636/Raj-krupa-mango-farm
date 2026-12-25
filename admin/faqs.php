<?php
/**
 * admin/faqs.php
 * Tables used: `faqs`, `activity_logs`
 * Help Center FAQ Management (Create, Edit, Reorder, Toggle Active, Delete, Upload FAQ Image).
 */
require_once __DIR__ . '/auth.php';
require_admin();

$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'admin');
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid CSRF security token.';
    } else {
        $act = $_POST['action'] ?? '';
        if ($act === 'add_faq') {
            $etype = ($_POST['entry_type'] ?? 'faq') === 'article' ? 'article' : 'faq';
            $qe = trim((string)($_POST['question_en'] ?? ''));
            $qg = trim((string)($_POST['question_gu'] ?? $qe));
            $ae = trim((string)($_POST['answer_en'] ?? ''));
            $ag = trim((string)($_POST['answer_gu'] ?? $ae));
            $ord = intval($_POST['sort_order'] ?? 0);
            $img = trim((string)($_POST['image_url'] ?? ''));

            if (!empty($_FILES['faq_image']) && intval($_FILES['faq_image']['error']) === UPLOAD_ERR_OK) {
                $up = secure_save_uploaded_image($_FILES['faq_image'], 'faqs');
                if ($up['ok']) $img = $up['path'];
                else $err = $up['error'];
            }

            if ($err === '' && $qe !== '' && $ae !== '') {
                $st = $conn->prepare("INSERT INTO `faqs` (`entry_type`,`question_en`,`question_gu`,`answer_en`,`answer_gu`,`image_url`,`sort_order`,`is_active`) VALUES (?,?,?,?,?,?,?,1)");
                $st->bind_param('ssssssi', $etype, $qe, $qg, $ae, $ag, $img, $ord);
                $st->execute();
                $st->close();
                log_activity('Help Entry Added', "Added {$etype}: {$qe}");
                $msg = 'Help Center entry added successfully.';
            }
        } elseif ($act === 'edit_faq') {
            $id = intval($_POST['id'] ?? 0);
            $etype = ($_POST['entry_type'] ?? 'faq') === 'article' ? 'article' : 'faq';
            $qe = trim((string)($_POST['question_en'] ?? ''));
            $qg = trim((string)($_POST['question_gu'] ?? $qe));
            $ae = trim((string)($_POST['answer_en'] ?? ''));
            $ag = trim((string)($_POST['answer_gu'] ?? $ae));
            $ord = intval($_POST['sort_order'] ?? 0);
            $active = !empty($_POST['is_active']) ? 1 : 0;
            $img = trim((string)($_POST['existing_image'] ?? ''));

            if (!empty($_FILES['faq_image']) && intval($_FILES['faq_image']['error']) === UPLOAD_ERR_OK) {
                $up = secure_save_uploaded_image($_FILES['faq_image'], 'faqs');
                if ($up['ok']) $img = $up['path'];
                else $err = $up['error'];
            }

            if ($err === '' && $id > 0 && $qe !== '') {
                $st = $conn->prepare("UPDATE `faqs` SET `entry_type`=?, `question_en`=?, `question_gu`=?, `answer_en`=?, `answer_gu`=?, `image_url`=?, `sort_order`=?, `is_active`=? WHERE `id`=?");
                $st->bind_param('ssssssiii', $etype, $qe, $qg, $ae, $ag, $img, $ord, $active, $id);
                $st->execute();
                $st->close();
                log_activity('Help Entry Updated', "Updated Help Entry #{$id}");
                $msg = "Help Entry #{$id} updated.";
            }
        } elseif ($act === 'delete_faq') {
            $id = intval($_POST['id'] ?? 0);
            mysqli_query($conn, "DELETE FROM `faqs` WHERE `id` = {$id}");
            log_activity('FAQ Deleted', "Deleted FAQ #{$id}");
            $msg = "FAQ removed.";
        }
    }
}

$faqs = [];
if ($conn) {
    $res = mysqli_query($conn, "SELECT * FROM `faqs` ORDER BY `sort_order` ASC, `id` ASC");
    if ($res) while ($r = mysqli_fetch_assoc($res)) $faqs[] = $r;
}

render_admin_header('Help Center FAQ Management', 'faqs');
?>

<div class="space-y-6">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs"><?= e($err); ?></div><?php endif; ?>

    <div class="glass-card rounded-3xl p-6 space-y-4">
        <h2 class="text-base font-black text-white">Add New FAQ (with Optional Photo)</h2>
        <form method="POST" enctype="multipart/form-data" action="faqs.php<?= e($as_param); ?>" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="add_faq">
            <input type="text" name="question_en" required placeholder="Question / Article Title (English) *" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="question_gu" required placeholder="Question / Article Title (Gujarati) *" class="rkm-input px-3.5 py-2.5">
            <textarea name="answer_en" rows="2" required placeholder="Answer / Article Content (English) *" class="rkm-input px-3.5 py-2.5"></textarea>
            <textarea name="answer_gu" rows="2" required placeholder="Answer / Article Content (Gujarati) *" class="rkm-input px-3.5 py-2.5"></textarea>
            <div class="flex gap-2">
                <select name="entry_type" class="rkm-input px-3.5 py-2.5 flex-1">
                    <option value="faq">FAQ Question &amp; Answer</option>
                    <option value="article">Help Center Article</option>
                </select>
                <input type="number" name="sort_order" value="<?= count($faqs) + 1; ?>" placeholder="Sort Order" class="rkm-input px-3.5 py-2.5 w-24">
            </div>
            <div>
                <label class="block text-[11px] text-stone-400 mb-1">FAQ Image Upload (JPG/PNG/WEBP)</label>
                <input type="file" name="faq_image" accept="image/jpeg,image/png,image/webp" class="text-stone-300">
            </div>
            <div class="md:col-span-2 flex justify-end">
                <button type="submit" class="gold-btn px-6 py-2.5 text-xs">Save FAQ</button>
            </div>
        </form>
    </div>

    <div class="space-y-4 text-xs">
        <?php foreach ($faqs as $fq): ?>
        <form method="POST" enctype="multipart/form-data" action="faqs.php<?= e($as_param); ?>" class="glass-card rounded-2xl p-5 space-y-3">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="edit_faq">
            <input type="hidden" name="id" value="<?= intval($fq['id']); ?>">
            <input type="hidden" name="existing_image" value="<?= e($fq['image_url']); ?>">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <input type="text" name="question_en" value="<?= e($fq['question_en']); ?>" required class="rkm-input px-3.5 py-2">
                <input type="text" name="question_gu" value="<?= e($fq['question_gu']); ?>" required class="rkm-input px-3.5 py-2">
                <textarea name="answer_en" rows="2" required class="rkm-input px-3.5 py-2"><?= e($fq['answer_en']); ?></textarea>
                <textarea name="answer_gu" rows="2" required class="rkm-input px-3.5 py-2"><?= e($fq['answer_gu']); ?></textarea>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div class="flex flex-wrap items-center gap-3">
                    <select name="entry_type" class="rkm-input px-2.5 py-1.5">
                        <option value="faq" <?= ($fq['entry_type'] ?? 'faq') === 'faq' ? 'selected' : ''; ?>>FAQ</option>
                        <option value="article" <?= ($fq['entry_type'] ?? 'faq') === 'article' ? 'selected' : ''; ?>>Help Article</option>
                    </select>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" <?= intval($fq['is_active']) === 1 ? 'checked' : ''; ?>> Active</label>
                    <input type="number" name="sort_order" value="<?= intval($fq['sort_order']); ?>" class="rkm-input px-2.5 py-1.5 w-20">
                    <input type="file" name="faq_image" accept="image/jpeg,image/png,image/webp" class="text-stone-400">
                    <?php if (!empty($fq['image_url'])): ?>
                        <a href="<?= e(app_url($fq['image_url'])); ?>" target="_blank" class="text-gold-400 underline">View Current Image</a>
                    <?php endif; ?>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-gold-500 text-onyx-950 font-bold">Update</button>
                    <button type="submit" name="action" value="delete_faq" onclick="return confirm('Delete this FAQ?');" class="px-4 py-2 rounded-xl bg-red-800 text-white font-bold">Delete</button>
                </div>
            </div>
        </form>
        <?php endforeach; ?>
    </div>
</div>

<?php render_admin_footer(); ?>
