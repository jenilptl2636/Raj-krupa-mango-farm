<?php
/**
 * owner/cms.php
 * Tables used: `settings`, `activity_logs`
 * Farm Owner Exclusive No-Code Website Content Management System (CMS):
 * Edit Homepage Hero, Banners, Moving Offer Ticker, Product Section Title & Highlights,
 * About Us Content, Footer Tagline & Upload Brand Logo / Hero Image.
 */
require_once __DIR__ . '/../admin/auth.php';
require_owner();

$conn = get_db_connection();
$msg = '';
$err = '';

$cms_fields = [
    'cms_hero_title' => 'Hero Main Headline Title',
    'cms_hero_badge' => 'Hero Gir Heritage Badge Text',
    'cms_hero_subtitle_en' => 'Hero Description (English)',
    'cms_hero_subtitle_gu' => 'Hero Description (Gujarati)',
    'cms_farm_banner_title_en' => 'Farm Highlights Banner Heading (English)',
    'cms_farm_banner_text_en' => 'Farm Highlights Banner Description (English)',
    'cms_farm_banner_title_gu' => 'Farm Highlights Banner Heading (Gujarati)',
    'cms_farm_banner_text_gu' => 'Farm Highlights Banner Description (Gujarati)',
    'marquee_en' => 'Top Scrolling Offers Bar (English)',
    'marquee_gu' => 'Top Scrolling Offers Bar (Gujarati)',
    'cms_products_title_en' => 'Products Section Heading (English)',
    'cms_products_title_gu' => 'Products Section Heading (Gujarati)',
    'cms_about_title_en' => 'About Us Heading (English)',
    'cms_about_title_gu' => 'About Us Heading (Gujarati)',
    'cms_about_body_gu' => 'About Us Description (Gujarati)',
    'cms_recent_viewed_title_en' => 'Recently Viewed Heading (English)',
    'cms_recent_viewed_title_gu' => 'Recently Viewed Heading (Gujarati)',
    'cms_footer_tagline_en' => 'Footer Brand Tagline',
    'logo_url' => 'Brand Logo URL',
    'banner_homepage' => 'Hero Banner Image URL'
];
$cms_file_inputs = [
    'logo_url' => 'logo_file',
    'banner_homepage' => 'hero_banner_file'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid CSRF security token.';
    } else {
        foreach ($cms_fields as $k => $lbl) {
            if (isset($_POST[$k])) {
                update_setting($k, trim((string)$_POST[$k]), $conn);
            }
        }

        // Secure File Uploads for Logo / Hero Banner
        $uploads_map = array_flip($cms_file_inputs);
        foreach ($uploads_map as $file_key => $setting_key) {
            if (!empty($_FILES[$file_key]) && intval($_FILES[$file_key]['error']) === UPLOAD_ERR_OK) {
                $up = secure_save_uploaded_image($_FILES[$file_key], 'cms');
                if ($up['ok']) {
                    update_setting($setting_key, $up['path'], $conn);
                } else {
                    $err = $up['error'];
                }
            }
        }

        if ($err === '') {
            log_activity('Owner CMS Updated', 'Updated website homepage, offers, and about content');
            $msg = 'Website CMS changes saved and published live!';
        }
    }
}

$cur = get_all_settings($conn);
render_admin_header('Website CMS Editor', 'cms');
?>

<div class="max-w-5xl space-y-6">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs"><?= e($err); ?></div><?php endif; ?>

    <div class="glass-card rounded-3xl p-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="px-3 py-1 rounded-full bg-gold-500/20 text-gold-300 text-[10px] font-black uppercase">Owner Exclusive No-Code CMS</span>
            <h2 class="text-xl font-black text-white mt-1">Edit Website Pages Without Coding</h2>
        </div>
        <div class="flex gap-2 text-xs font-bold">
            <a href="<?= e(app_url('admin/products.php?as_role=owner')); ?>" class="px-3.5 py-2 rounded-xl bg-onyx-900 border border-stone-700 text-gold-300">Edit Products</a>
            <a href="<?= e(app_url('admin/faqs.php?as_role=owner')); ?>" class="px-3.5 py-2 rounded-xl bg-onyx-900 border border-stone-700 text-emerald-300">Edit FAQs</a>
            <a href="<?= e(app_url('admin/banners.php?as_role=owner')); ?>" class="px-3.5 py-2 rounded-xl bg-onyx-900 border border-stone-700 text-white">Edit Offer Banners</a>
        </div>
    </div>

    <form method="POST" enctype="multipart/form-data" action="cms.php?as_role=owner" class="glass-card rounded-3xl p-6 sm:p-8 space-y-5 text-xs">
        <?= csrf_field(); ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($cms_fields as $k => $lbl):
                $is_long = in_array($k, ['cms_hero_subtitle_en','cms_hero_subtitle_gu','cms_farm_banner_text_en','cms_farm_banner_text_gu','marquee_en','marquee_gu','cms_about_body_gu'], true);
                $has_file_input = isset($cms_file_inputs[$k]);
            ?>
            <div class="<?= ($is_long || $has_file_input) ? 'md:col-span-2' : ''; ?>">
                <label class="block font-bold text-stone-300 uppercase mb-1.5"><?= e($lbl); ?></label>
                <?php if ($is_long): ?>
                    <textarea name="<?= e($k); ?>" rows="<?= strpos($k, 'cms_farm_banner_text_') === 0 ? '10' : '2'; ?>" class="rkm-input w-full px-3.5 py-2.5 text-sm"><?= e($cur[$k] ?? ''); ?></textarea>
                <?php elseif ($has_file_input): ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="<?= e($k); ?>" value="<?= e($cur[$k] ?? ''); ?>" placeholder="Image URL (or choose a file)" class="rkm-input w-full px-3.5 py-2.5 text-sm">
                        <input type="file" name="<?= e($cms_file_inputs[$k]); ?>" accept="image/jpeg,image/png,image/webp" class="rkm-input w-full px-3.5 py-2.5 text-sm text-stone-300">
                    </div>
                <?php else: ?>
                    <input type="text" name="<?= e($k); ?>" value="<?= e($cur[$k] ?? ''); ?>" class="rkm-input w-full px-3.5 py-2.5 text-sm">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="flex justify-end pt-2">
            <button type="submit" class="gold-btn px-7 py-3 text-xs uppercase tracking-wider">Publish Website Changes</button>
        </div>
    </form>
</div>

<?php render_admin_footer(); ?>
