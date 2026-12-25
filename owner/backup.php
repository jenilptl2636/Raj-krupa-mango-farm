<?php
/**
 * owner/backup.php
 * Tables used: All 37 active application tables, including customer CRM and warehouse inventory.
 * Farm Owner Exclusive Enterprise Backup & 3-Step Verified Restore System:
 * - Download Live MySQL (.sql) Backup OR Save Locally on Server
 * - Full Website Source Code (.zip) Backup (if PHP ZipArchive extension active)
 * - Automated Backup Schedule (`manual` / `daily` / `weekly` / `monthly`) & Cloud Sync URL
 * - 3-Step Security Verified Database Restore (Owner Password -> OTP Verification -> Confirmation -> Restore)
 */
require_once __DIR__ . '/../admin/auth.php';
require_once __DIR__ . '/../config/otp_gateway.php';
require_owner();

$conn = get_db_connection();
$as_param = '?as_role=owner';
$backup_dir = __DIR__ . '/../database/backups';
if (!is_dir($backup_dir)) {
    @mkdir($backup_dir, 0750, true);
}

$tables = [
    'activity_logs', 'admin_users', 'customers', 'products', 'settings', 'warehouses',
    'banners', 'contact_messages', 'coupons', 'customer_activity_logs', 'customer_devices',
    'customer_login_history', 'customer_otp_history', 'customer_otps', 'customer_password_history', 'customer_wishlist',
    'delivery_areas', 'faqs', 'gallery', 'login_attempts', 'login_history', 'login_users',
    'newsletter_subscribers', 'notifications', 'orders', 'order_staff_assignments',
    'order_tracking_logs', 'otp_rate_limits', 'password_reset_otps', 'payments',
    'product_reviews', 'review_likes', 'security_logs', 'stock_logs',
    'inventory_batches', 'inventory_movements', 'order_inventory_reservations'
];

function generate_full_sql_dump($conn, $tables) {
    $sql = "-- Raj Krupa Mango Farm Full SQL Backup\n";
    $sql .= "-- Generated: " . date('Y-m-d H:i:s') . " IST\n";
    $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";
    $definitions = [];
    $rows_by_table = [];

    foreach ($tables as $tbl) {
        $create_res = mysqli_query($conn, "SHOW CREATE TABLE `{$tbl}`");
        if (!$create_res) throw new RuntimeException('Could not read the schema for table ' . $tbl . '.');
        $create_row = mysqli_fetch_row($create_res);
        mysqli_free_result($create_res);
        if (empty($create_row[1])) throw new RuntimeException('The schema for table ' . $tbl . ' is empty.');
        $definitions[$tbl] = $create_row[1];

        $data_res = mysqli_query($conn, "SELECT * FROM `{$tbl}`");
        if (!$data_res) throw new RuntimeException('Could not read backup data from table ' . $tbl . '.');
        $table_rows = [];
        while ($row = mysqli_fetch_assoc($data_res)) {
            $vals = [];
            foreach ($row as $value) {
                $vals[] = ($value === null) ? 'NULL' : "'" . mysqli_real_escape_string($conn, (string)$value) . "'";
            }
            $table_rows[] = "INSERT INTO `{$tbl}` VALUES (" . implode(', ', $vals) . ");";
        }
        mysqli_free_result($data_res);
        $rows_by_table[$tbl] = $table_rows;
    }

    foreach ($tables as $tbl) $sql .= "DROP TABLE IF EXISTS `{$tbl}`;\n";
    $sql .= "\n";
    foreach ($tables as $tbl) $sql .= $definitions[$tbl] . ";\n\n";
    foreach ($tables as $tbl) {
        if ($rows_by_table[$tbl]) $sql .= implode("\n", $rows_by_table[$tbl]) . "\n\n";
    }
    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $sql;
}

$msg = '';
$err = '';
$restore_flow = $_SESSION['owner_restore_flow'] ?? null;

// Download a previously stored local backup safely
if (isset($_GET['download']) && basename($_GET['download']) === $_GET['download']) {
    $target = $backup_dir . '/' . basename($_GET['download']);
    if (is_file($target) && preg_match('/\.(sql|zip)$/i', $target)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($target) . '"');
        header('Content-Length: ' . filesize($target));
        readfile($target);
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid CSRF security token.';
    } else {
        $act = $_POST['action'] ?? 'download_sql';

        if ($act === 'download_sql') {
            $filename = 'raj_krupa_db_' . date('Ymd_His') . '.sql';
            try {
                $sql = generate_full_sql_dump($conn, $tables);
                log_activity('Database Backup Downloaded', "Owner downloaded SQL backup ({$filename})");
                header('Content-Type: application/sql; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                echo $sql;
                exit();
            } catch (Throwable $ex) {
                error_log('Database backup generation failed: ' . $ex->getMessage());
                $err = 'Database backup failed. Check the server log and retry.';
            }
        } elseif ($act === 'save_local_sql') {
            $filename = 'raj_krupa_db_' . date('Ymd_His') . '.sql';
            try {
                $sql = generate_full_sql_dump($conn, $tables);
                if (@file_put_contents($backup_dir . '/' . $filename, $sql) !== false) {
                    log_activity('Server SQL Backup Created', "Saved local SQL snapshot {$filename}");
                    $msg = "Local SQL backup created safely: {$filename}";
                } else {
                    $err = 'Could not write to backup directory.';
                }
            } catch (Throwable $ex) {
                error_log('Local database backup failed: ' . $ex->getMessage());
                $err = 'Database backup failed. Check the server log and retry.';
            }
        } elseif ($act === 'website_zip') {
            if (!class_exists('ZipArchive')) {
                $err = 'PHP ZipArchive extension is not enabled in php.ini on this server.';
            } else {
                $zname = 'raj_krupa_site_' . date('Ymd_His') . '.zip';
                $zpath = $backup_dir . '/' . $zname;
                $zip = new ZipArchive();
                if ($zip->open($zpath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                    $root = realpath(__DIR__ . '/..');
                    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
                    foreach ($it as $file) {
                        $fp = $file->getRealPath();
                        $rel = str_replace('\\', '/', substr($fp, strlen($root) + 1));
                        if (strpos($rel, 'database/backups/') === 0 || strpos($rel, '.git/') === 0) continue;
                        if ($file->isFile()) $zip->addFile($fp, $rel);
                    }
                    $zip->close();
                    log_activity('Website ZIP Backup Created', "Created full project archive {$zname}");
                    $msg = "Full Website Backup archive created: {$zname}";
                } else {
                    $err = 'Failed to initialize ZipArchive.';
                }
            }
        } elseif ($act === 'save_schedule') {
            $sched = in_array(($_POST['backup_schedule'] ?? 'manual'), ['manual', 'daily', 'weekly', 'monthly'], true) ? $_POST['backup_schedule'] : 'manual';
            $cloud = trim((string)($_POST['cloud_backup_webhook'] ?? ''));
            update_setting('backup_schedule', $sched, $conn);
            update_setting('cloud_backup_webhook', $cloud, $conn);
            log_activity('Backup Schedule Updated', "Owner set schedule={$sched}");
            $msg = 'Automated backup schedule and cloud webhook settings saved.';
        } elseif ($act === 'cancel_restore') {
            unset($_SESSION['owner_restore_flow']);
            $restore_flow = null;
        } elseif ($act === 'restore_step1_password') {
            $fname = basename((string)($_POST['backup_file'] ?? ''));
            $pwd = trim((string)($_POST['owner_password'] ?? ''));
            $oid = intval($_SESSION['admin_id'] ?? 0);
            $fpath = $backup_dir . '/' . $fname;

            $st = $conn->prepare("SELECT `password`, `phone`, `email` FROM `admin_users` WHERE `id` = ? AND `role` = 'owner' AND `status` = 'active' LIMIT 1");
            $st->bind_param('i', $oid);
            $st->execute();
            $row = $st->get_result()->fetch_assoc();
            $st->close();

            if (!is_file($fpath) || !preg_match('/\.sql$/i', $fname)) {
                $err = 'Select a valid .sql backup snapshot from local storage.';
            } elseif (!$row || !password_verify($pwd, $row['password'])) {
                log_security('Failed Restore Password', 'Critical', "Incorrect Owner password for restore {$fname}", $_SESSION['admin_user'] ?? 'owner');
                $err = 'Incorrect Farm Owner password.';
            } else {
                $otp = strval(random_int(100000, 999999));
                $sms_res = !empty($row['phone']) ? dispatch_sms_otp($row['phone'], $otp, 'Owner DB Restore') : ['sent' => false];
                $email_res = (empty($sms_res['sent']) && !empty($row['email'])) ? dispatch_email_otp($row['email'], $otp, 'Owner DB Restore') : ['sent' => false];
                $_SESSION['owner_restore_flow'] = [
                    'step' => 2,
                    'file' => $fname,
                    'otp_hash' => hash('sha256', $otp),
                    'expires' => time() + 300,
                    'otp_dev' => (empty($sms_res['sent']) && empty($email_res['sent']) && is_local_dev_env()) ? $otp : null
                ];
                $restore_flow = $_SESSION['owner_restore_flow'];
                $msg = 'Step 1 Passed! Verify 6-digit Security OTP to proceed with database restore.';
            }
        } elseif ($act === 'restore_step2_otp' && $restore_flow && intval($restore_flow['step']) === 2) {
            $otp_in = trim((string)($_POST['restore_otp'] ?? ''));
            if (time() > intval($restore_flow['expires'])) {
                unset($_SESSION['owner_restore_flow']);
                $restore_flow = null;
                $err = 'Restore OTP expired (5-minute timeout).';
            } elseif (!hash_equals($restore_flow['otp_hash'], hash('sha256', $otp_in))) {
                $err = 'Invalid 6-digit Security OTP.';
            } else {
                $_SESSION['owner_restore_flow']['step'] = 3;
                $_SESSION['owner_restore_flow']['otp_verified'] = true;
                unset($_SESSION['owner_restore_flow']['otp_dev']);
                $restore_flow = $_SESSION['owner_restore_flow'];
                $msg = 'OTP Verified! Confirm execution below to restore database snapshot.';
            }
        } elseif ($act === 'restore_step3_execute' && $restore_flow && intval($restore_flow['step']) === 3 && !empty($restore_flow['otp_verified'])) {
            if (empty($_POST['confirm_restore'])) {
                $err = 'Final confirmation checkbox is required.';
            } else {
                $fpath = $backup_dir . '/' . basename((string)$restore_flow['file']);
                if (is_file($fpath)) {
                    $raw_sql = file_get_contents($fpath);
                    $restore_ok = $raw_sql !== false && mysqli_multi_query($conn, $raw_sql);
                    if ($restore_ok) {
                        do {
                            $result = mysqli_store_result($conn);
                            if ($result) mysqli_free_result($result);
                            if (!mysqli_more_results($conn)) break;
                            if (!mysqli_next_result($conn)) {
                                $restore_ok = false;
                                break;
                            }
                        } while (true);
                    }
                    if ($restore_ok) {
                        log_security('Database Restored', 'Critical', "Owner restored snapshot {$restore_flow['file']}", $_SESSION['admin_user'] ?? 'owner');
                        $msg = "Database successfully restored from {$restore_flow['file']}!";
                    } else {
                        mysqli_query($conn, 'SET FOREIGN_KEY_CHECKS=1');
                        $err = 'SQL restore failed: ' . mysqli_error($conn) . '. The database may be partially restored; inspect it before retrying.';
                    }
                }
                unset($_SESSION['owner_restore_flow']);
                $restore_flow = null;
            }
        }
    }
}

$saved_files = [];
if (is_dir($backup_dir)) {
    foreach (array_reverse(glob($backup_dir . '/*.{sql,zip}', GLOB_BRACE) ?: []) as $fp) {
        $saved_files[] = ['name' => basename($fp), 'size' => round(filesize($fp) / 1024, 1), 'date' => date('d M Y H:i', filemtime($fp))];
    }
}
$cur_sched = get_setting_value('backup_schedule', 'manual', $conn);
$cur_cloud = get_setting_value('cloud_backup_webhook', '', $conn);

render_admin_header('Database & Website Backup / Restore', 'backup');
?>

<div class="max-w-5xl space-y-6">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs"><?= e($err); ?></div><?php endif; ?>

    <!-- 1. Manual DB + Website ZIP Backup Actions -->
    <div class="glass-card rounded-3xl p-6 sm:p-8 space-y-4">
        <span class="px-3 py-1 rounded-full bg-gold-500/20 text-gold-300 text-[10px] font-black uppercase">Farm Owner Exclusive</span>
        <h2 class="text-xl font-black text-white">Enterprise Database &amp; Website Backups (32 Tables)</h2>
        <div class="flex flex-wrap gap-3 pt-1">
            <form method="POST" action="backup.php<?= e($as_param); ?>">
                <?= csrf_field(); ?><input type="hidden" name="action" value="download_sql">
                <button type="submit" class="gold-btn px-5 py-3 text-xs"><i class="fa-solid fa-download mr-1.5"></i>Download Live .SQL</button>
            </form>
            <form method="POST" action="backup.php<?= e($as_param); ?>">
                <?= csrf_field(); ?><input type="hidden" name="action" value="save_local_sql">
                <button type="submit" class="px-5 py-3 rounded-xl bg-emerald-600/20 border border-emerald-500/40 text-emerald-300 hover:bg-emerald-600 hover:text-onyx-950 font-bold text-xs transition"><i class="fa-solid fa-server mr-1.5"></i>Save Snapshot on Server</button>
            </form>
            <form method="POST" action="backup.php<?= e($as_param); ?>">
                <?= csrf_field(); ?><input type="hidden" name="action" value="website_zip">
                <button type="submit" class="px-5 py-3 rounded-xl bg-onyx-850 border border-gold-500/40 text-gold-300 hover:bg-gold-500 hover:text-onyx-950 font-bold text-xs transition"><i class="fa-solid fa-file-zipper mr-1.5"></i>Create Website .ZIP Backup</button>
            </form>
        </div>
    </div>

    <!-- 2. Automated Schedule & Cloud Backup Storage -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <form method="POST" action="backup.php<?= e($as_param); ?>" class="glass-card rounded-3xl p-6 space-y-4 text-xs">
            <?= csrf_field(); ?><input type="hidden" name="action" value="save_schedule">
            <h3 class="text-base font-black text-white">Backup Automation &amp; Cloud Sync</h3>
            <div>
                <label class="block font-bold text-stone-300 mb-1.5">Backup Frequency</label>
                <select name="backup_schedule" class="rkm-input w-full px-3.5 py-2.5">
                    <?php foreach (['manual' => 'Manual Only', 'daily' => 'Daily Automated Backup', 'weekly' => 'Weekly Automated Backup', 'monthly' => 'Monthly Automated Backup'] as $sk => $sl): ?>
                        <option value="<?= e($sk); ?>" <?= $cur_sched === $sk ? 'selected' : ''; ?>><?= e($sl); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-stone-300 mb-1.5">Cloud Backup Webhook / S3 Relay URL (Optional)</label>
                <input type="url" name="cloud_backup_webhook" value="<?= e($cur_cloud); ?>" placeholder="https://backup-relay.yourdomain.com/webhook" class="rkm-input w-full px-3.5 py-2.5">
            </div>
            <button type="submit" class="gold-btn px-6 py-2.5 text-xs">Save Backup Policy</button>
        </form>

        <!-- 3. 3-Step Verified Database Restore -->
        <div class="glass-card rounded-3xl p-6 space-y-4 text-xs border border-amber-500/35">
            <h3 class="text-base font-black text-amber-300"><i class="fa-solid fa-rotate-left mr-1.5"></i>3-Step Verified SQL Restore</h3>
            <?php if (!$restore_flow || intval($restore_flow['step']) === 1): ?>
                <form method="POST" action="backup.php<?= e($as_param); ?>" class="space-y-3">
                    <?= csrf_field(); ?><input type="hidden" name="action" value="restore_step1_password">
                    <select name="backup_file" required class="rkm-input w-full px-3.5 py-2.5">
                        <option value="">-- Select Server .SQL Snapshot --</option>
                        <?php foreach ($saved_files as $sf): if (substr($sf['name'], -4) !== '.sql') continue; ?>
                            <option value="<?= e($sf['name']); ?>"><?= e($sf['name'] . " ({$sf['size']} KB)"); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="password" name="owner_password" required placeholder="Step 1: Enter Owner Password *" class="rkm-input w-full px-3.5 py-2.5">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-600 text-onyx-950 font-black">Verify Password &amp; Send OTP &rarr;</button>
                </form>
            <?php elseif (intval($restore_flow['step']) === 2): ?>
                <form method="POST" action="backup.php<?= e($as_param); ?>" class="space-y-3">
                    <?= csrf_field(); ?><input type="hidden" name="action" value="restore_step2_otp">
                    <div class="text-gold-300 font-bold">Restoring: <?= e($restore_flow['file']); ?></div>
                    <?php if (!empty($restore_flow['otp_dev'])): ?><div class="p-2 rounded bg-onyx-900 text-gold-400 font-mono">Local Dev OTP: <?= e($restore_flow['otp_dev']); ?></div><?php endif; ?>
                    <input type="text" name="restore_otp" required maxlength="6" placeholder="Step 2: 6-Digit Security OTP *" class="rkm-input w-full px-3.5 py-2.5 font-mono">
                    <div class="flex gap-2">
                        <button type="submit" class="gold-btn px-5 py-2.5">Verify OTP</button>
                        <button type="submit" name="action" value="cancel_restore" class="px-4 py-2.5 rounded-xl bg-onyx-850 text-stone-300">Cancel</button>
                    </div>
                </form>
            <?php elseif (intval($restore_flow['step']) === 3): ?>
                <form method="POST" action="backup.php<?= e($as_param); ?>" class="space-y-3">
                    <?= csrf_field(); ?><input type="hidden" name="action" value="restore_step3_execute">
                    <div class="text-red-300 font-bold">Step 3: Final Confirmation to overwrite live DB from <?= e($restore_flow['file']); ?></div>
                    <label class="flex items-center gap-2 text-stone-200"><input type="checkbox" name="confirm_restore" value="1" required> Yes, restore database from this snapshot now</label>
                    <div class="flex gap-2">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-red-700 text-white font-black">Execute SQL Restore</button>
                        <button type="submit" name="action" value="cancel_restore" class="px-4 py-2.5 rounded-xl bg-onyx-850 text-stone-300">Cancel</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Saved Snapshots Table -->
    <div class="glass-card rounded-3xl p-5 space-y-3 text-xs">
        <h3 class="text-sm font-black text-white">Stored Local Backups (`database/backups/`)</h3>
        <?php if (empty($saved_files)): ?>
            <p class="text-stone-400">No server-side snapshots saved yet. Click "Save Snapshot on Server" or "Create Website .ZIP Backup" above.</p>
        <?php else: ?>
            <div class="space-y-2">
                <?php foreach ($saved_files as $sf): ?>
                <div class="flex items-center justify-between p-3 rounded-xl bg-onyx-900 border border-stone-800">
                    <div><strong class="font-mono text-gold-300"><?= e($sf['name']); ?></strong> <span class="text-stone-400 ml-2"><?= e($sf['size']); ?> KB &bull; <?= e($sf['date']); ?></span></div>
                    <a href="backup.php<?= e($as_param . '&download=' . urlencode($sf['name'])); ?>" class="text-emerald-400 font-bold hover:underline"><i class="fa-solid fa-download mr-1"></i>Download</a>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php render_admin_footer(); ?>
