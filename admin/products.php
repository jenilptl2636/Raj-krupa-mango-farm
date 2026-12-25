<?php
/**
 * admin/products.php
 * Tables used: `products`, `activity_logs`
 * Product Catalog & Live Stock Manager (Staff can adjust stock/availability; Admin+ can Add/Edit/Delete).
 */
require_once __DIR__ . '/auth.php';
require_admin();
$conn = get_db_connection();
$as_param = '?as_role=' . urlencode($_SESSION['admin_role'] ?? 'staff');
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid CSRF token.';
    } else {
        $act = $_POST['action'] ?? '';
        $pid = intval($_POST['product_id'] ?? 0);

        if ($act === 'quick_stock' && $pid > 0) {
            $stock = intval($_POST['stock'] ?? -1);
            $avail = !empty($_POST['is_available']) ? 1 : 0;
            if ($stock < 0 || $stock > 100000000) {
                $err = 'Enter a valid non-negative stock count.';
            } elseif (set_product_stock_with_batches($pid, $stock, $conn, $_SESSION['admin_user'] ?? 'admin', 'Product quick stock update', $avail)) {
                log_activity('Stock Updated', "Product #{$pid} stock updated to {$stock}");
                $msg = "Product #{$pid} stock updated.";
            } else {
                $err = 'Stock adjustment failed or exceeds available batch stock.';
            }
        } elseif ($act === 'add_product' && is_admin()) {
            $n_en = trim((string)($_POST['name_en'] ?? ''));
            $n_gu = trim((string)($_POST['name_gu'] ?? $n_en));
            $cat = trim((string)($_POST['category'] ?? 'mango'));
            $wt = trim((string)($_POST['weight'] ?? '10 KG Box'));
            $price = floatval($_POST['price'] ?? 0);
            $orig = floatval($_POST['original_price'] ?? $price);
            $stock = intval($_POST['stock'] ?? 0);
            $sub_category = trim((string)($_POST['sub_category'] ?? ''));
            $brand = trim((string)($_POST['brand'] ?? ''));
            $variant_group = trim((string)($_POST['variant_group'] ?? ''));
            $sku = trim((string)($_POST['sku'] ?? ''));
            $barcode = trim((string)($_POST['barcode'] ?? ''));
            $is_best_seller = !empty($_POST['is_best_seller']) ? 1 : 0;
            $is_trending = !empty($_POST['is_trending']) ? 1 : 0;
            $nutrition = trim((string)($_POST['nutrition'] ?? ''));
            $storage_instructions = trim((string)($_POST['storage_instructions'] ?? ''));
            $shelf_life = trim((string)($_POST['shelf_life'] ?? ''));
            $origin = trim((string)($_POST['origin'] ?? ''));
            $farmer_information = trim((string)($_POST['farmer_information'] ?? ''));
            $img = trim((string)($_POST['image_url'] ?? ''));
            $b_en = trim((string)($_POST['badge_en'] ?? 'Fresh'));
            $b_gu = trim((string)($_POST['badge_gu'] ?? $b_en));
            $d_en = trim((string)($_POST['description_en'] ?? ''));
            $d_gu = trim((string)($_POST['description_gu'] ?? $d_en));

            if (isset($_FILES['image_file']) && intval($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $up = secure_save_uploaded_image($_FILES['image_file'], 'products');
                if ($up['ok']) $img = $up['path'];
                else $err = $up['error'];
            }

            if ($err === '' && ($n_en === '' || $img === '')) {
                $err = 'Enter an image URL or choose an image file.';
            }
            if ($err === '' && (strlen($sub_category) > 100 || strlen($brand) > 100 || strlen($variant_group) > 100 || strlen($sku) > 40 || strlen($barcode) > 80 || strlen($shelf_life) > 120 || strlen($origin) > 150)) {
                $err = 'Product metadata exceeds the allowed field lengths.';
            }

            if ($err === '') {
                if ($stock < 0 || $stock > 100000000) {
                    $err = 'Enter a valid non-negative initial stock count.';
                } elseif (!$conn->begin_transaction()) {
                    $err = 'Could not begin product creation. Please retry.';
                } else {
                    try {
                        $initial_stock = 0;
                        $st = $conn->prepare(
                            "INSERT INTO `products`
                                (`name_gu`,`name_en`,`category`,`sub_category`,`brand`,`variant_group`,`weight`,`price`,`original_price`,
                                 `stock`,`is_available`,`image_url`,`badge_gu`,`badge_en`,`description_gu`,`description_en`,
                                 `sku`,`barcode`,`is_best_seller`,`is_trending`,`nutrition`,`storage_instructions`,`shelf_life`,`origin`,`farmer_information`)
                             VALUES (?,?,?,?,?,?,?,?,?,?,1,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
                        );
                        if (!$st) throw new RuntimeException('Could not prepare product creation.');
                        $sub_category_value = $sub_category ?: null;
                        $brand_value = $brand ?: null;
                        $variant_group_value = $variant_group ?: null;
                        $sku_value = $sku ?: null;
                        $barcode_value = $barcode ?: null;
                        $nutrition_value = $nutrition ?: null;
                        $storage_value = $storage_instructions ?: null;
                        $shelf_value = $shelf_life ?: null;
                        $origin_value = $origin ?: null;
                        $farmer_value = $farmer_information ?: null;
                        $st->bind_param(
                            'sssssssddisssssssiisssss',
                            $n_gu, $n_en, $cat, $sub_category_value, $brand_value, $variant_group_value,
                            $wt, $price, $orig, $initial_stock, $img, $b_gu, $b_en, $d_gu, $d_en,
                            $sku_value, $barcode_value, $is_best_seller, $is_trending,
                            $nutrition_value, $storage_value, $shelf_value, $origin_value, $farmer_value
                        );
                        if (!$st->execute()) {
                            $st->close();
                            throw new RuntimeException('Failed to add product.');
                        }
                        $new_product_id = intval($st->insert_id);
                        $st->close();
                        $generated_sku = 'RKM-' . str_pad((string)$new_product_id, 6, '0', STR_PAD_LEFT);
                        $generated_barcode = 'RKM-B-' . str_pad((string)$new_product_id, 6, '0', STR_PAD_LEFT);
                        $sku_value = $sku_value ?: $generated_sku;
                        $barcode_value = $barcode_value ?: $generated_barcode;
                        $code_update = $conn->prepare("UPDATE `products` SET `sku` = ?, `barcode` = ? WHERE `id` = ?");
                        if (!$code_update) throw new RuntimeException('Could not prepare internal product code generation.');
                        $code_update->bind_param('ssi', $sku_value, $barcode_value, $new_product_id);
                        if (!$code_update->execute()) {
                            $code_update->close();
                            throw new RuntimeException('Could not save product SKU and barcode.');
                        }
                        $code_update->close();
                        if ($stock > 0 && !change_product_stock_in_transaction($conn, $new_product_id, $stock, $_SESSION['admin_user'] ?? 'admin', 'Opening stock for new product')) {
                            throw new RuntimeException('Could not set initial product stock.');
                        }
                        if (!$conn->commit()) throw new RuntimeException('Could not commit product creation.');
                        log_activity('Product Added', "Added product: {$n_en}");
                        $msg = "Product '{$n_en}' added successfully.";
                    } catch (Throwable $ex) {
                        $conn->rollback();
                        error_log('Product creation failed: ' . $ex->getMessage());
                        $err = $ex->getMessage();
                    }
                }
            }
        } elseif ($act === 'edit_product' && $pid > 0 && is_admin()) {
            $n_en = trim((string)($_POST['name_en'] ?? ''));
            $n_gu = trim((string)($_POST['name_gu'] ?? $n_en));
            $cat = trim((string)($_POST['category'] ?? 'mango'));
            $wt = trim((string)($_POST['weight'] ?? ''));
            $price = floatval($_POST['price'] ?? 0);
            $orig = floatval($_POST['original_price'] ?? 0);
            $stock = intval($_POST['stock'] ?? -1);
            $sub_category = trim((string)($_POST['sub_category'] ?? ''));
            $brand = trim((string)($_POST['brand'] ?? ''));
            $variant_group = trim((string)($_POST['variant_group'] ?? ''));
            $sku = trim((string)($_POST['sku'] ?? ''));
            $barcode = trim((string)($_POST['barcode'] ?? ''));
            $is_best_seller = !empty($_POST['is_best_seller']) ? 1 : 0;
            $is_trending = !empty($_POST['is_trending']) ? 1 : 0;
            $nutrition = trim((string)($_POST['nutrition'] ?? ''));
            $storage_instructions = trim((string)($_POST['storage_instructions'] ?? ''));
            $shelf_life = trim((string)($_POST['shelf_life'] ?? ''));
            $origin = trim((string)($_POST['origin'] ?? ''));
            $farmer_information = trim((string)($_POST['farmer_information'] ?? ''));
            $avail = !empty($_POST['is_available']) ? 1 : 0;
            $img = trim((string)($_POST['image_url'] ?? ''));
            $b_en = trim((string)($_POST['badge_en'] ?? ''));
            $b_gu = trim((string)($_POST['badge_gu'] ?? $b_en));
            $d_en = trim((string)($_POST['description_en'] ?? ''));
            $d_gu = trim((string)($_POST['description_gu'] ?? $d_en));

            if (isset($_FILES['image_file']) && intval($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $up = secure_save_uploaded_image($_FILES['image_file'], 'products');
                if ($up['ok']) $img = $up['path'];
                else $err = $up['error'];
            }

            if ($err === '' && $img === '') {
                $err = 'Enter an image URL or choose an image file.';
            }
            if ($err === '' && (strlen($sub_category) > 100 || strlen($brand) > 100 || strlen($variant_group) > 100 || strlen($sku) > 40 || strlen($barcode) > 80 || strlen($shelf_life) > 120 || strlen($origin) > 150)) {
                $err = 'Product metadata exceeds the allowed field lengths.';
            }

            if ($err === '') {
                if ($stock < 0 || $stock > 100000000) {
                    $err = 'Enter a valid non-negative stock count.';
                } elseif (!$conn->begin_transaction()) {
                    $err = 'Could not begin product update. Please retry.';
                } else {
                    try {
                        $sku = $sku !== '' ? $sku : 'RKM-' . str_pad((string)$pid, 6, '0', STR_PAD_LEFT);
                        $barcode = $barcode !== '' ? $barcode : 'RKM-B-' . str_pad((string)$pid, 6, '0', STR_PAD_LEFT);
                        $sub_category_value = $sub_category ?: null;
                        $brand_value = $brand ?: null;
                        $variant_group_value = $variant_group ?: null;
                        $nutrition_value = $nutrition ?: null;
                        $storage_value = $storage_instructions ?: null;
                        $shelf_value = $shelf_life ?: null;
                        $origin_value = $origin ?: null;
                        $farmer_value = $farmer_information ?: null;
                        $st = $conn->prepare(
                            "UPDATE `products`
                             SET `name_en`=?,`name_gu`=?,`category`=?,`sub_category`=?,`brand`=?,`variant_group`=?,`weight`=?,
                                 `price`=?,`original_price`=?,`is_best_seller`=?,`is_trending`=?,`sku`=?,`barcode`=?,`nutrition`=?,
                                 `storage_instructions`=?,`shelf_life`=?,`origin`=?,`farmer_information`=?,`is_available`=?,
                                 `image_url`=?,`badge_en`=?,`badge_gu`=?,`description_en`=?,`description_gu`=?
                             WHERE `id`=?"
                        );
                        if (!$st) throw new RuntimeException('Could not prepare product update.');
                        $st->bind_param(
                            'sssssssddiisssssssisssssi',
                            $n_en, $n_gu, $cat, $sub_category_value, $brand_value, $variant_group_value, $wt,
                            $price, $orig, $is_best_seller, $is_trending, $sku, $barcode, $nutrition_value,
                            $storage_value, $shelf_value, $origin_value, $farmer_value, $avail, $img,
                            $b_en, $b_gu, $d_en, $d_gu, $pid
                        );
                        if (!$st->execute()) {
                            $st->close();
                            throw new RuntimeException('Could not update product details.');
                        }
                        $st->close();
                        if (!change_product_stock_in_transaction($conn, $pid, $stock, $_SESSION['admin_user'] ?? 'admin', 'Product edit stock change', $avail)) {
                            throw new RuntimeException('Stock adjustment exceeds available batch stock.');
                        }
                        if (!$conn->commit()) throw new RuntimeException('Could not commit product update.');
                        log_activity('Product Updated', "Updated Product #{$pid} ({$n_en})");
                        $msg = "Product #{$pid} updated.";
                    } catch (Throwable $ex) {
                        $conn->rollback();
                        error_log('Product update failed for #' . $pid . ': ' . $ex->getMessage());
                        $err = $ex->getMessage();
                    }
                }
            }
        } elseif ($act === 'delete_product' && $pid > 0 && is_admin()) {
            $actor = $_SESSION['admin_user'] ?? 'admin';
            $sd = $conn->prepare("UPDATE `products` SET `is_deleted` = 1, `deleted_by` = ?, `deleted_at` = NOW() WHERE `id` = ?");
            $sd->bind_param('si', $actor, $pid);
            $sd->execute();
            $sd->close();
            log_activity('Product Deleted', "Soft deleted Product #{$pid}");
            $msg = "Product #{$pid} archived.";
        }
    }
}

$products = [];
if ($conn) {
    $res = mysqli_query($conn, "SELECT * FROM `products` WHERE `is_deleted` = 0 ORDER BY `id` ASC");
    if ($res) while ($r = mysqli_fetch_assoc($res)) $products[] = $r;
}

render_admin_header('Products & Stock Inventory', 'products');
?>

<div class="space-y-6">
    <?php if ($msg !== ''): ?><div class="p-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs"><?= e($msg); ?></div><?php endif; ?>
    <?php if ($err !== ''): ?><div class="p-3.5 rounded-2xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs"><?= e($err); ?></div><?php endif; ?>

    <?php if (is_admin()): ?>
    <div class="glass-card rounded-3xl p-6 space-y-4">
        <h2 class="text-base font-black text-white">Add New Harvest Product</h2>
        <form method="POST" enctype="multipart/form-data" action="products.php<?= e($as_param); ?>" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="add_product">
            <input type="text" name="name_en" required placeholder="Product Name (English) *" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="name_gu" required placeholder="Product Name (Gujarati) *" class="rkm-input px-3.5 py-2.5">
            <select name="category" class="rkm-input px-3.5 py-2.5">
                <option value="mango">Mango</option>
                <option value="juice">Juice</option>
                <option value="combo">Combo</option>
            </select>
            <input type="text" name="weight" required placeholder="Pack Weight (e.g. 10 KG Box)" class="rkm-input px-3.5 py-2.5">
            <input type="number" step="0.01" name="price" required placeholder="Selling Price (₹)" class="rkm-input px-3.5 py-2.5">
            <input type="number" step="0.01" name="original_price" placeholder="MRP (₹)" class="rkm-input px-3.5 py-2.5">
            <input type="number" name="stock" required value="0" min="0" max="100000000" placeholder="Initial Stock" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="sub_category" maxlength="100" placeholder="Sub-category" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="brand" maxlength="100" placeholder="Brand" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="variant_group" maxlength="100" placeholder="Variant group" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="sku" maxlength="40" placeholder="SKU (auto-generated if blank)" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="barcode" maxlength="80" placeholder="Internal barcode (auto-generated if blank)" class="rkm-input px-3.5 py-2.5">
            <label class="flex items-center gap-2 px-3 text-stone-300"><input type="checkbox" name="is_best_seller" value="1"> Best seller</label>
            <label class="flex items-center gap-2 px-3 text-stone-300"><input type="checkbox" name="is_trending" value="1"> Trending</label>
            <input type="text" name="origin" maxlength="150" placeholder="Origin" class="rkm-input px-3.5 py-2.5">
            <input type="text" name="shelf_life" maxlength="120" placeholder="Shelf life" class="rkm-input px-3.5 py-2.5">
            <div class="md:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-2">
                <input type="text" name="image_url" placeholder="Image URL (optional if choosing a file)" class="rkm-input px-3.5 py-2.5">
                <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="rkm-input px-3.5 py-2.5 text-stone-300">
            </div>
            <input type="text" name="description_en" placeholder="Short English Description" class="rkm-input px-3.5 py-2.5 md:col-span-2">
            <input type="text" name="description_gu" placeholder="Short Gujarati Description" class="rkm-input px-3.5 py-2.5 md:col-span-2">
            <textarea name="nutrition" rows="2" placeholder="Nutrition details" class="rkm-input px-3.5 py-2.5 md:col-span-2"></textarea>
            <textarea name="storage_instructions" rows="2" placeholder="Storage instructions" class="rkm-input px-3.5 py-2.5 md:col-span-2"></textarea>
            <textarea name="farmer_information" rows="2" placeholder="Farmer information" class="rkm-input px-3.5 py-2.5 md:col-span-2"></textarea>
            <div class="md:col-span-4 flex justify-end">
                <button type="submit" class="gold-btn px-6 py-2.5 text-xs">Add Product to Store</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="glass-card rounded-3xl p-5 overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead>
                <tr class="border-b border-stone-800 text-stone-400 uppercase">
                    <th class="py-2.5 pr-4">Product</th>
                    <th class="py-2.5 pr-4">Category / Pack</th>
                    <th class="py-2.5 pr-4">Price</th>
                    <th class="py-2.5 pr-4">Sold</th>
                    <th class="py-2.5 pr-4">Stock &amp; Availability</th>
                    <?php if (is_admin()): ?><th class="py-2.5 text-right">Edit / Archive</th><?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-800/70">
                <?php foreach ($products as $p): ?>
                <tr>
                    <td class="py-3 pr-4">
                        <div class="flex items-center gap-3">
                            <img src="<?= e(resolve_media_url($p['image_url'], 'product')); ?>" class="w-11 h-11 rounded-xl object-cover bg-onyx-900"
                                 onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/mango-placeholder.svg')); ?>';">
                            <div>
                                <div class="font-bold text-white"><?= e($p['name_en']); ?></div>
                                <div class="text-[10px] text-stone-400"><?= e($p['name_gu']); ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="py-3 pr-4">
                        <span class="px-2 py-0.5 rounded bg-onyx-850 text-gold-300 font-bold uppercase text-[10px]"><?= e($p['category']); ?></span>
                        <div class="text-stone-400 mt-1"><?= e($p['weight']); ?></div>
                    </td>
                    <td class="py-3 pr-4 font-bold text-white">₹<?= e(number_format(floatval($p['price']), 2)); ?></td>
                    <td class="py-3 pr-4 font-bold text-emerald-400"><?= intval($p['sold_count']); ?></td>
                    <td class="py-3 pr-4">
                        <form method="POST" action="products.php<?= e($as_param); ?>" class="flex items-center gap-2">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="action" value="quick_stock">
                            <input type="hidden" name="product_id" value="<?= intval($p['id']); ?>">
                            <input type="number" name="stock" value="<?= intval($p['stock']); ?>" min="0" class="rkm-input px-2.5 py-1.5 w-20 text-xs">
                            <label class="flex items-center gap-1 text-[11px]"><input type="checkbox" name="is_available" value="1" <?= intval($p['is_available']) === 1 ? 'checked' : ''; ?>> Active</label>
                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-gold-500 text-onyx-950 font-bold text-[11px]">Update</button>
                        </form>
                    </td>
                    <?php if (is_admin()): ?>
                    <td class="py-3 text-right space-y-1">
                        <button type="button" onclick="openEditProduct(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8'); ?>)" class="text-gold-400 hover:underline font-bold mr-2">Edit</button>
                        <form method="POST" action="products.php<?= e($as_param); ?>" class="inline" onsubmit="return confirm('Archive this product?');">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="action" value="delete_product">
                            <input type="hidden" name="product_id" value="<?= intval($p['id']); ?>">
                            <button type="submit" class="text-red-400 hover:underline">Archive</button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit Modal -->
<div id="editProdModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
    <div class="glass-card rounded-3xl max-w-3xl max-h-[90vh] overflow-y-auto w-full p-6 space-y-4 text-xs">
        <div class="flex justify-between items-center border-b border-stone-800 pb-3">
            <h3 class="text-base font-black text-white">Edit Product</h3>
            <button type="button" onclick="document.getElementById('editProdModal').classList.add('hidden')" class="text-stone-400"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" enctype="multipart/form-data" action="products.php<?= e($as_param); ?>" class="space-y-3">
            <?= csrf_field(); ?>
            <input type="hidden" name="action" value="edit_product">
            <input type="hidden" name="product_id" id="ep_id">
            <input type="text" name="name_en" id="ep_name_en" required placeholder="English Name" class="rkm-input w-full px-3.5 py-2.5">
            <input type="text" name="name_gu" id="ep_name_gu" required placeholder="Gujarati Name" class="rkm-input w-full px-3.5 py-2.5">
            <div class="grid grid-cols-2 gap-3">
                <select name="category" id="ep_cat" required class="rkm-input px-3.5 py-2.5">
                    <option value="mango">Mango</option>
                    <option value="juice">Juice</option>
                    <option value="combo">Combo</option>
                </select>
                <input type="text" name="weight" id="ep_weight" required placeholder="Weight" class="rkm-input px-3.5 py-2.5">
                <input type="number" step="0.01" name="price" id="ep_price" required placeholder="Price" class="rkm-input px-3.5 py-2.5">
                <input type="number" step="0.01" name="original_price" id="ep_orig" placeholder="MRP" class="rkm-input px-3.5 py-2.5">
                <input type="number" name="stock" id="ep_stock" min="0" max="100000000" required placeholder="Stock" class="rkm-input px-3.5 py-2.5">
                <label class="flex items-center gap-2 px-3"><input type="checkbox" name="is_available" id="ep_avail" value="1"> Available</label>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <input type="text" name="sub_category" id="ep_sub_category" maxlength="100" placeholder="Sub-category" class="rkm-input px-3.5 py-2.5">
                <input type="text" name="brand" id="ep_brand" maxlength="100" placeholder="Brand" class="rkm-input px-3.5 py-2.5">
                <input type="text" name="variant_group" id="ep_variant_group" maxlength="100" placeholder="Variant group" class="rkm-input px-3.5 py-2.5">
                <input type="text" name="sku" id="ep_sku" maxlength="40" placeholder="SKU" class="rkm-input px-3.5 py-2.5">
                <input type="text" name="barcode" id="ep_barcode" maxlength="80" placeholder="Internal barcode" class="rkm-input px-3.5 py-2.5">
                <input type="text" name="origin" id="ep_origin" maxlength="150" placeholder="Origin" class="rkm-input px-3.5 py-2.5">
                <input type="text" name="shelf_life" id="ep_shelf_life" maxlength="120" placeholder="Shelf life" class="rkm-input px-3.5 py-2.5">
                <label class="flex items-center gap-2 px-3"><input type="checkbox" name="is_best_seller" id="ep_best_seller" value="1"> Best seller</label>
                <label class="flex items-center gap-2 px-3"><input type="checkbox" name="is_trending" id="ep_trending" value="1"> Trending</label>
            </div>
            <input type="text" name="image_url" id="ep_img" required placeholder="Image URL (or choose a file below)" class="rkm-input w-full px-3.5 py-2.5">
            <input type="file" name="image_file" id="ep_image_file" accept="image/jpeg,image/png,image/webp" class="rkm-input w-full px-3.5 py-2.5 text-stone-300">
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="badge_en" id="ep_badge_en" placeholder="Product Badge (English)" class="rkm-input px-3.5 py-2.5">
                <input type="text" name="badge_gu" id="ep_badge_gu" placeholder="Product Badge (Gujarati)" class="rkm-input px-3.5 py-2.5">
            </div>
            <input type="text" name="description_en" id="ep_desc_en" placeholder="English Description" class="rkm-input w-full px-3.5 py-2.5">
            <input type="text" name="description_gu" id="ep_desc_gu" placeholder="Gujarati Description" class="rkm-input w-full px-3.5 py-2.5">
            <textarea name="nutrition" id="ep_nutrition" rows="2" placeholder="Nutrition details" class="rkm-input w-full px-3.5 py-2.5"></textarea>
            <textarea name="storage_instructions" id="ep_storage" rows="2" placeholder="Storage instructions" class="rkm-input w-full px-3.5 py-2.5"></textarea>
            <textarea name="farmer_information" id="ep_farmer" rows="2" placeholder="Farmer information" class="rkm-input w-full px-3.5 py-2.5"></textarea>
            <button type="submit" class="gold-btn w-full py-3 text-xs">Save Changes</button>
        </form>
    </div>
</div>
<script>
function openEditProduct(p) {
    document.getElementById('ep_id').value = p.id;
    document.getElementById('ep_name_en').value = p.name_en;
    document.getElementById('ep_name_gu').value = p.name_gu;
    document.getElementById('ep_cat').value = p.category;
    document.getElementById('ep_weight').value = p.weight;
    document.getElementById('ep_price').value = p.price;
    document.getElementById('ep_orig').value = p.original_price;
    document.getElementById('ep_stock').value = p.stock;
    document.getElementById('ep_avail').checked = Number(p.is_available) === 1;
    document.getElementById('ep_img').value = p.image_url;
    document.getElementById('ep_image_file').value = '';
    document.getElementById('ep_badge_en').value = p.badge_en || '';
    document.getElementById('ep_badge_gu').value = p.badge_gu || '';
    document.getElementById('ep_desc_en').value = p.description_en || '';
    document.getElementById('ep_desc_gu').value = p.description_gu || '';
    document.getElementById('ep_sub_category').value = p.sub_category || '';
    document.getElementById('ep_brand').value = p.brand || '';
    document.getElementById('ep_variant_group').value = p.variant_group || '';
    document.getElementById('ep_sku').value = p.sku || '';
    document.getElementById('ep_barcode').value = p.barcode || '';
    document.getElementById('ep_best_seller').checked = Number(p.is_best_seller) === 1;
    document.getElementById('ep_trending').checked = Number(p.is_trending) === 1;
    document.getElementById('ep_nutrition').value = p.nutrition || '';
    document.getElementById('ep_storage').value = p.storage_instructions || '';
    document.getElementById('ep_shelf_life').value = p.shelf_life || '';
    document.getElementById('ep_origin').value = p.origin || '';
    document.getElementById('ep_farmer').value = p.farmer_information || '';
    document.getElementById('editProdModal').classList.remove('hidden');
}
</script>

<?php render_admin_footer(); ?>
