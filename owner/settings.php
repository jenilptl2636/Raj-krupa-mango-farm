<?php
/**
 * owner/settings.php
 * Tables used: `settings`, `activity_logs`
 * Farm Owner Exclusive Global Storefront, Contact, UPI ID & Media Settings Manager.
 */
require_once __DIR__ . '/../admin/auth.php';
require_owner();

$conn = get_db_connection();
$as_param = '?as_role=owner';
$msg = '';
$err = '';

$keys = [
    'site_name' => 'Website Title',
    'upi_id' => 'Merchant UPI ID (QR Generation)',
    'pg_provider' => 'Payment Gateway (upi_direct / razorpay / webhook)',
    'pg_key_id' => 'Payment Gateway Key ID',
    'pg_key_secret' => 'Payment Gateway Secret / Webhook Secret',
    'phone' => 'Primary Phone',
    'whatsapp' => 'WhatsApp Order Number',
    'email' => 'Support Email',
    'address' => 'Farm Address',
    'marquee_en' => 'Moving Top Offer Ticker (English)',
    'marquee_gu' => 'Moving Top Offer Ticker (Gujarati)',
    'logo_url' => 'Logo Image URL',
    'banner_homepage' => 'Homepage Hero Banner URL',
    'banner_offer' => 'Offer Banner URL',
    'banner_festival' => 'Festival Banner URL',
    'google_map' => 'Google Map Link',
    'facebook' => 'Facebook URL',
    'instagram' => 'Instagram URL',
    'youtube' => 'YouTube URL',
    'gst_enabled' => 'Enable GST on Invoices (1 = Yes, 0 = No)',
    'gst_rate' => 'GST Percentage (%)',
    'gstin' => 'Company GSTIN Number (Optional)',
    'sms_provider' => 'SMS OTP Gateway (disabled / fast2sms / msg91 / webhook)',
    'sms_api_key' => 'SMS Gateway API Key / Auth Key',
    'sms_sender_id' => 'SMS Sender ID (e.g. RKMFAR)',
    'sms_template_id' => 'SMS DLT Template ID or Webhook HTTPS URL',
    'ga_measurement_id' => 'Google Analytics Measurement ID (e.g. G-XXXXXXXXXX)',
    'gsc_verification' => 'Google Search Console Verification Token',
    'backup_schedule' => 'Automated Backup Schedule (manual / daily / weekly / monthly)',
    'cloud_backup_webhook' => 'Cloud Backup Sync Webhook URL (Optional S3 / Drive Relay)'
];
$secret_keys = ['sms_api_key', 'pg_key_secret', 'cloud_backup_webhook'];
$image_upload_fields = [
    'logo_url' => 'logo_image_file',
    'banner_homepage' => 'homepage_banner_file',
    'banner_offer' => 'offer_banner_file',
    'banner_festival' => 'festival_banner_file'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $uploaded_images = [];
    foreach ($image_upload_fields as $setting_key => $file_key) {
        if (isset($_FILES[$file_key]) && intval($_FILES[$file_key]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = secure_save_uploaded_image($_FILES[$file_key], 'settings');
            if ($up['ok']) {
                $uploaded_images[$setting_key] = $up['path'];
            } else {
                $err = $up['error'];
                break;
            }
        }
    }

    if ($err === '') {
        foreach ($keys as $k => $label) {
            if (isset($_POST[$k])) {
                $value = trim((string)$_POST[$k]);
                if (!in_array($k, $secret_keys, true) || $value !== '') {
                    update_setting($k, $value, $conn);
                }
            }
        }
        foreach ($uploaded_images as $setting_key => $path) {
            update_setting($setting_key, $path, $conn);
        }
        log_activity('Settings Updated', 'Website contact, UPI, and branding settings updated by Owner');
        $msg = 'Website settings saved successfully.';
    }
}

$current = get_all_settings($conn);
render_admin_header('Website & UPI Settings', 'settings');
?>

<div class="max-w-4xl space-y-5">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs"><?= e($err); ?></div><?php endif; ?>

    <div class="p-4 rounded-2xl bg-amber-950/40 border border-amber-500/30 text-amber-100 text-xs leading-relaxed">
        <strong>Payment setup:</strong> Checkout generates a fresh UPI QR from the Merchant UPI ID and order total; uploaded QR images are not used. Verify each UTR in your bank/UPI statement before marking it Verified. Razorpay checkout is not yet connected, so adding Razorpay keys or selecting Razorpay will not enable automatic payment confirmation.
        <br><strong>OTP setup:</strong> MSG91 SMS requires an active API key and approved OTP template. Save these here only; never send API keys in chat.
    </div>

    <form method="POST" enctype="multipart/form-data" action="settings.php<?= e($as_param); ?>" class="glass-card rounded-3xl p-6 sm:p-8 space-y-4 text-xs">
        <?= csrf_field(); ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($keys as $k => $label): ?>
            <div class="<?= in_array($k, ['address', 'logo_url', 'banner_homepage', 'banner_offer', 'banner_festival'], true) ? 'md:col-span-2' : ''; ?>">
                <label class="block font-bold text-stone-300 uppercase mb-1.5"><?= e($label); ?></label>
                <?php if (in_array($k, $secret_keys, true)): ?>
                    <input type="password" name="<?= e($k); ?>" value="" autocomplete="new-password" placeholder="<?= !empty($current[$k]) ? 'Saved — leave blank to keep current value' : 'Not configured — enter value to configure'; ?>" class="rkm-input w-full px-4 py-2.5 text-sm">
                    <p class="mt-1 text-[10px] text-stone-500"><?= !empty($current[$k]) ? 'Configured; current value is hidden.' : 'Not configured yet.'; ?></p>
                <?php elseif (isset($image_upload_fields[$k])): ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="<?= e($k); ?>" value="<?= e($current[$k] ?? ''); ?>" placeholder="Image URL (or choose a file)" class="rkm-input w-full px-4 py-2.5 text-sm">
                        <input type="file" name="<?= e($image_upload_fields[$k]); ?>" accept="image/jpeg,image/png,image/webp" class="rkm-input w-full px-4 py-2.5 text-sm text-stone-300">
                    </div>
                <?php else: ?>
                    <input type="text" name="<?= e($k); ?>" value="<?= e($current[$k] ?? ''); ?>" class="rkm-input w-full px-4 py-2.5 text-sm">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="pt-2 flex justify-end">
            <button type="submit" class="gold-btn px-7 py-3 text-xs uppercase tracking-wider">Save All Settings</button>
        </div>
    </form>
</div>

<?php render_admin_footer(); ?>
