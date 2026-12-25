<?php
/**
 * product.php
 * Tables used: `products`, `product_reviews`, `review_likes`, `customer_wishlist`
 * Dedicated Product Detail Page with Multiple Images, Zoom, Availability, Share Button,
 * Approved Customer Reviews, and Related Orchard Products.
 */
require_once __DIR__ . '/config/app.php';
$conn = get_db_connection();

$pid = intval($_GET['id'] ?? 0);
$product = null;
$reviews = [];
$related = [];
$in_wishlist = false;

if ($conn && $pid > 0) {
    $st = $conn->prepare("SELECT * FROM `products` WHERE `id` = ? AND `is_deleted` = 0 LIMIT 1");
    $st->bind_param('i', $pid);
    $st->execute();
    $product = $st->get_result()->fetch_assoc();
    $st->close();

    if ($product) {
        if (is_customer_logged_in()) {
            log_customer_activity('product_viewed', 'Customer viewed product details.', current_customer_id(), null, ['product_id' => $pid]);
        }
        $rv = $conn->prepare("SELECT r.*, (SELECT COUNT(*) FROM `review_likes` rl WHERE rl.review_id = r.id) AS likes_count FROM `product_reviews` r WHERE r.product_id = ? AND r.status = 'approved' ORDER BY r.id DESC");
        $rv->bind_param('i', $pid);
        $rv->execute();
        $rres = $rv->get_result();
        while ($row = $rres->fetch_assoc()) $reviews[] = $row;
        $rv->close();

        $rel = $conn->prepare("SELECT * FROM `products` WHERE `id` != ? AND `is_deleted` = 0 AND `is_available` = 1 ORDER BY (`category` = ?) DESC, `sold_count` DESC LIMIT 3");
        $cat = $product['category'];
        $rel->bind_param('is', $pid, $cat);
        $rel->execute();
        $rlres = $rel->get_result();
        while ($row = $rlres->fetch_assoc()) $related[] = $row;
        $rel->close();

        if (is_customer_logged_in()) {
            $cid = current_customer_id();
            $ws = $conn->prepare("SELECT `id` FROM `customer_wishlist` WHERE `customer_id` = ? AND `product_id` = ? LIMIT 1");
            $ws->bind_param('ii', $cid, $pid);
            $ws->execute();
            $in_wishlist = (bool)$ws->get_result()->fetch_assoc();
            $ws->close();
        }
    }
}

$page_title_en = $product ? ($product['name_en'] . ' | Raj Krupa Mango Farm') : 'Product Not Found | Raj Krupa Mango Farm';
$active_nav = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<main class="max-w-6xl mx-auto w-full px-4 sm:px-6 py-8 space-y-10">
    <?php if (!$product): ?>
        <div class="glass-card rounded-3xl p-8 text-center space-y-4">
            <h1 class="text-xl font-black text-red-300 lang-el" data-en="Product not found or unavailable." data-gu="આ ઉત્પાદન મળ્યું નથી અથવા હાલમાં ઉપલબ્ધ નથી.">Product not found or unavailable.</h1>
            <a href="<?= e(app_url('index.php#catalog')); ?>" data-lang-link class="gold-btn px-6 py-3 text-xs inline-block lang-el" data-en="Back to Catalog" data-gu="કેટેલોગ પર પાછા જાઓ">Back to Catalog</a>
        </div>
    <?php else:
        $in_stock = intval($product['is_available']) === 1 && intval($product['stock']) > 0;
        $weight_gu = translate_weight_gu($product['weight']);
        $extra_imgs = json_decode((string)($product['extra_images'] ?? '[]'), true) ?: [];
        $all_imgs = array_values(array_filter(array_merge([resolve_media_url($product['image_url'], 'product')], $extra_imgs)));
        $p_json = htmlspecialchars(json_encode([
            'id' => intval($product['id']),
            'name_en' => $product['name_en'],
            'name_gu' => $product['name_gu'],
            'description_en' => $product['description_en'],
            'description_gu' => $product['description_gu'],
            'weight' => $product['weight'],
            'weight_gu' => $weight_gu,
            'price' => floatval($product['price']),
            'stock' => intval($product['stock']),
            'image_url' => resolve_media_url($product['image_url'], 'product'),
            'extra_images' => $extra_imgs
        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
        $share_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . app_url('product.php?id=' . intval($product['id']));
    ?>
        <div class="flex items-center justify-between text-xs text-stone-400">
            <a href="<?= e(app_url('index.php#catalog')); ?>" data-lang-link class="hover:text-gold-400 font-bold">
                &larr; <span class="lang-el" data-en="All Gir Kesar Products" data-gu="બધી ગીર કેસર કેરીઓ">All Gir Kesar Products</span>
            </a>
            <a href="<?= e(app_url('cart.php')); ?>" data-lang-link class="text-gold-300 font-bold hover:underline lang-el" data-en="View Cart" data-gu="કાર્ટ જુઓ">View Cart</a>
        </div>

        <section class="glass-card rounded-3xl p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Multiple Images + Interactive Zoom -->
            <div class="lg:col-span-6 space-y-3">
                <div class="relative rounded-3xl overflow-hidden border border-gold-500/35 bg-onyx-900">
                    <img id="prodHeroImg" src="<?= e($all_imgs[0]); ?>" alt="<?= e($product['name_en']); ?>"
                         onclick="this.classList.toggle('scale-150')"
                         class="w-full h-80 sm:h-96 object-cover cursor-zoom-in transition-transform duration-300"
                         onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/mango-placeholder.svg')); ?>';">
                    <span class="absolute bottom-3 left-3 px-3 py-1 rounded-full bg-onyx-950/85 border border-stone-700 text-stone-200 text-[11px] font-bold">
                        <i class="fa-solid fa-magnifying-glass-plus text-gold-400 mr-1"></i>
                        <span class="lang-el" data-en="Click Image to Zoom" data-gu="ઝૂમ કરવા ફોટો પર ક્લિક કરો">Click Image to Zoom</span>
                    </span>
                </div>
                <?php if (count($all_imgs) > 1): ?>
                    <div class="flex gap-2.5 overflow-x-auto pb-1">
                        <?php foreach ($all_imgs as $im): ?>
                            <img src="<?= e($im); ?>" alt="Thumbnail"
                                 onclick="document.getElementById('prodHeroImg').src=this.src"
                                 class="w-20 h-16 rounded-xl object-cover border border-gold-500/40 cursor-pointer hover:scale-105 transition bg-onyx-900">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Product Specs, Stock, Actions & Share -->
            <div class="lg:col-span-6 space-y-4">
                <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                    <?php if (!empty($product['badge_en'])): ?>
                        <span class="px-3 py-1 rounded-full bg-gold-500 text-onyx-950 font-black lang-el" data-en="<?= e($product['badge_en']); ?>" data-gu="<?= e($product['badge_gu'] ?: $product['badge_en']); ?>"><?= e($product['badge_en']); ?></span>
                    <?php endif; ?>
                </div>

                <h1 class="text-2xl sm:text-3xl font-black text-white lang-el" data-en="<?= e($product['name_en']); ?>" data-gu="<?= e($product['name_gu']); ?>"><?= e($product['name_en']); ?></h1>

                <div class="flex items-center gap-4">
                    <span class="text-3xl font-black text-gold-400 price-fmt" data-price="<?= e($product['price']); ?>">₹<?= e(number_format(floatval($product['price']), 0)); ?></span>
                    <?php if (floatval($product['original_price']) > floatval($product['price'])): ?>
                        <span class="text-base text-stone-500 line-through price-fmt" data-price="<?= e($product['original_price']); ?>">₹<?= e(number_format(floatval($product['original_price']), 0)); ?></span>
                    <?php endif; ?>
                    <span class="px-3 py-1 rounded-full bg-onyx-900 border border-gold-500/30 text-gold-300 text-xs font-bold lang-el" data-en="<?= e($product['weight']); ?>" data-gu="<?= e($weight_gu); ?>"><?= e($product['weight']); ?></span>
                </div>

                <div class="p-3.5 rounded-2xl bg-onyx-900/80 border border-stone-800 flex items-center justify-between text-xs">
                    <span class="text-stone-400 lang-el" data-en="Availability Status:" data-gu="સ્ટોક ઉપલબ્ધતા:">Availability Status:</span>
                    <strong class="<?= $in_stock ? 'text-emerald-400' : 'text-red-400'; ?> lang-el"
                            data-en="<?= $in_stock ? ('In Stock (' . intval($product['stock']) . ' Boxes Remaining)') : 'Out of Stock'; ?>"
                            data-gu="<?= $in_stock ? ('ઉપલબ્ધ (' . to_gu_digits(intval($product['stock'])) . ' બોક્સ બાકી)') : 'સ્ટોક પૂર્ણ'; ?>">
                        <?= $in_stock ? ('In Stock (' . intval($product['stock']) . ' Boxes Remaining)') : 'Out of Stock'; ?>
                    </strong>
                </div>

                <p class="text-sm text-stone-300 leading-relaxed lang-el" data-en="<?= e($product['description_en']); ?>" data-gu="<?= e($product['description_gu']); ?>"><?= e($product['description_en']); ?></p>

                <?php
                    $product_specs = [
                        ['Brand', 'બ્રાન્ડ', $product['brand'] ?? ''],
                        ['Sub-category', 'ઉપ-શ્રેણી', $product['sub_category'] ?? ''],
                        ['Origin', 'મૂળ સ્થાન', $product['origin'] ?? ''],
                        ['Shelf Life', 'શેલ્ફ લાઇફ', $product['shelf_life'] ?? ''],
                        ['Storage', 'સંગ્રહ', $product['storage_instructions'] ?? ''],
                        ['Nutrition', 'પોષણ', $product['nutrition'] ?? ''],
                        ['Farmer', 'ખેડૂત', $product['farmer_information'] ?? ''],
                        ['SKU', 'SKU', $product['sku'] ?? ''],
                        ['Barcode', 'બારકોડ', $product['barcode'] ?? '']
                    ];
                    $product_specs = array_values(array_filter($product_specs, static function ($spec) {
                        return trim((string)$spec[2]) !== '';
                    }));
                ?>
                <?php if ($product_specs): ?>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-2xl bg-onyx-900/80 border border-stone-800 text-xs">
                    <?php foreach ($product_specs as [$label_en, $label_gu, $value]): ?>
                    <div class="space-y-1">
                        <dt class="text-stone-500 lang-el" data-en="<?= e($label_en); ?>" data-gu="<?= e($label_gu); ?>"><?= e($label_en); ?></dt>
                        <dd class="text-stone-200 break-words"><?= e($value); ?></dd>
                    </div>
                    <?php endforeach; ?>
                </dl>
                <?php endif; ?>

                <div class="flex flex-wrap gap-3 pt-2">
                    <?php if ($in_stock): ?>
                        <button type="button" onclick='window.RKM.addToCart(<?= $p_json; ?>)' class="gold-btn flex-1 py-3.5 px-6 text-xs font-black">
                            <i class="fa-solid fa-cart-plus mr-1.5"></i>
                            <span class="lang-el" data-en="Add To Cart" data-gu="કાર્ટમાં ઉમેરો">Add To Cart</span>
                        </button>
                    <?php else: ?>
                        <button type="button" disabled class="flex-1 py-3.5 px-6 rounded-xl bg-stone-800 text-stone-500 font-bold text-xs cursor-not-allowed lang-el" data-en="Out of Stock" data-gu="સ્ટોક પૂર્ણ">Out of Stock</button>
                    <?php endif; ?>

                    <button type="button" onclick="window.RKM.toggleWishlist(<?= intval($product['id']); ?>, this)"
                            class="px-4 py-3.5 rounded-xl bg-onyx-850 border border-stone-700 <?= $in_wishlist ? 'text-rose-500' : 'text-stone-300'; ?> hover:border-rose-500 text-xs font-bold">
                        <i class="fa-solid fa-heart mr-1"></i><span class="lang-el" data-en="Wishlist" data-gu="વિશલિસ્ટ">Wishlist</span>
                    </button>
                </div>

                <!-- Share Buttons -->
                <div class="pt-3 border-t border-stone-800 flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-stone-400 font-bold lang-el" data-en="Share Product:" data-gu="શેર કરો:">Share Product:</span>
                    <a href="https://wa.me/?text=<?= rawurlencode($product['name_en'] . ' - Rs.' . $product['price'] . ' ' . $share_url); ?>" target="_blank"
                       class="px-3 py-1.5 rounded-xl bg-emerald-600/20 border border-emerald-500/40 text-emerald-300 font-bold"><i class="fa-brands fa-whatsapp mr-1"></i>WhatsApp</a>
                    <button type="button" onclick='window.RKM.shareProduct(<?= $p_json; ?>)'
                            class="px-3 py-1.5 rounded-xl bg-onyx-850 border border-gold-500/35 text-gold-300 font-bold">
                        <i class="fa-solid fa-share-nodes mr-1"></i><span class="lang-el" data-en="Copy Link / Share" data-gu="લિંક કોપી / શેર">Copy Link / Share</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- Product Verified Reviews -->
        <section class="glass-card rounded-3xl p-6 sm:p-8 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-black text-white lang-el" data-en="Verified Customer Reviews" data-gu="ગ્રાહક રિવ્યુ">Verified Customer Reviews</h2>
                <span class="text-xs text-stone-400 num-fmt" data-num="<?= count($reviews); ?>"><?= count($reviews); ?> Verified Reviews</span>
            </div>
            <?php if (empty($reviews)): ?>
                <p class="text-xs text-stone-400 lang-el" data-en="No approved reviews for this product yet." data-gu="આ ઉત્પાદન માટે હજુ સુધી કોઈ રિવ્યુ નથી.">No approved reviews for this product yet.</p>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <?php foreach ($reviews as $rv): ?>
                    <div class="p-4 rounded-2xl bg-onyx-900 border border-stone-800 space-y-2">
                        <div class="flex justify-between"><strong class="text-white"><?= e($rv['customer_name']); ?></strong><span class="text-gold-400"><?= str_repeat('★', intval($rv['rating'])); ?></span></div>
                        <p class="text-stone-300"><?= e($rv['review_text']); ?></p>
                        <?php if (!empty($rv['photo_url'])): ?><img src="<?= e(app_url($rv['photo_url'])); ?>" class="w-full h-32 object-cover rounded-xl"><?php endif; ?>
                        <div class="text-[10px] text-stone-500"><?= e(date('d M Y', strtotime($rv['created_at']))); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Related Products -->
        <?php if (!empty($related)): ?>
        <section class="space-y-4">
            <h2 class="text-xl font-black text-white lang-el" data-en="Related Gir Orchard Products" data-gu="સંબંધિત ગીર ઉત્પાદનો">Related Gir Orchard Products</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <?php foreach ($related as $rp): ?>
                <a href="<?= e(app_url('product.php?id=' . intval($rp['id']))); ?>" data-lang-link class="glass-card rounded-2xl p-4 flex items-center gap-4 hover:border-gold-500/60 transition">
                    <img src="<?= e(resolve_media_url($rp['image_url'], 'product')); ?>" class="w-20 h-20 rounded-xl object-cover bg-onyx-900 shrink-0"
                         onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/mango-placeholder.svg')); ?>';">
                    <div class="min-w-0 text-xs space-y-1">
                        <div class="font-black text-white truncate lang-el" data-en="<?= e($rp['name_en']); ?>" data-gu="<?= e($rp['name_gu']); ?>"><?= e($rp['name_en']); ?></div>
                        <div class="text-stone-400 lang-el" data-en="<?= e($rp['weight']); ?>" data-gu="<?= e(translate_weight_gu($rp['weight'])); ?>"><?= e($rp['weight']); ?></div>
                        <div class="text-base font-black text-gold-400 price-fmt" data-price="<?= e($rp['price']); ?>">₹<?= e(number_format(floatval($rp['price']), 0)); ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
