<?php
/**
 * index.php
 * Tables used: `products`, `banners`, `settings`, `delivery_areas`, `product_reviews`,
 * `review_likes`, `customer_wishlist`, `customers`, `coupons`, `gallery`, `orders`
 * Raj Krupa Mango Farm - Luxury Gir Forest & Golden Theme Storefront.
 */
require_once __DIR__ . '/config/app.php';
$conn = get_db_connection();

$products = [];
$categories = [];
$ratings_map = [];
$wishlist_ids = [];
$approved_reviews = [];
$gallery_items = [];
$active_coupons = [];
$cust_profile = null;
$cust_purchased_products = [];

if ($conn) {
    $res = mysqli_query($conn, "SELECT * FROM `products` WHERE `is_deleted` = 0 ORDER BY `sold_count` DESC, `id` ASC");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $products[] = $row;
            $cat = strtolower(trim((string)$row['category']));
            if ($cat !== '' && !in_array($cat, $categories, true)) $categories[] = $cat;
        }
    }

    $rr = mysqli_query($conn, "SELECT `product_id`, COUNT(*) AS cnt, AVG(`rating`) AS avg_rating FROM `product_reviews` WHERE `status` = 'approved' GROUP BY `product_id`");
    if ($rr) {
        while ($rrow = mysqli_fetch_assoc($rr)) {
            $ratings_map[intval($rrow['product_id'])] = ['count' => intval($rrow['cnt']), 'avg' => round(floatval($rrow['avg_rating']), 1)];
        }
    }

    $ar = mysqli_query($conn, "SELECT r.*, p.name_en, p.name_gu, (SELECT COUNT(*) FROM `review_likes` rl WHERE rl.review_id = r.id) AS likes_count FROM `product_reviews` r LEFT JOIN `products` p ON p.id = r.product_id WHERE r.status = 'approved' ORDER BY r.id DESC LIMIT 12");
    if ($ar) while ($arow = mysqli_fetch_assoc($ar)) $approved_reviews[] = $arow;

    $gr = mysqli_query($conn, "SELECT * FROM `gallery` WHERE `is_active` = 1 ORDER BY `id` DESC LIMIT 18");
    if ($gr) while ($grow = mysqli_fetch_assoc($gr)) $gallery_items[] = $grow;

    $cr = mysqli_query($conn, "SELECT * FROM `coupons` WHERE `is_active` = 1 AND (`expires_at` IS NULL OR `expires_at` >= CURDATE()) ORDER BY `id` DESC LIMIT 4");
    if ($cr) while ($crow = mysqli_fetch_assoc($cr)) $active_coupons[] = $crow;

    if (is_customer_logged_in()) {
        $cid = current_customer_id();
        $cphone = current_customer_phone();

        $wres = mysqli_query($conn, "SELECT `product_id` FROM `customer_wishlist` WHERE `customer_id` = {$cid}");
        if ($wres) while ($wr = mysqli_fetch_assoc($wres)) $wishlist_ids[] = intval($wr['product_id']);

        $cp = $conn->prepare("SELECT * FROM `customers` WHERE `id` = ? LIMIT 1");
        $cp->bind_param('i', $cid);
        $cp->execute();
        $cust_profile = $cp->get_result()->fetch_assoc();
        $cp->close();

        $op = $conn->prepare("SELECT `order_items` FROM `orders` WHERE `customer_phone` = ? AND `is_deleted` = 0 AND `order_status` != 'Cancelled'");
        $op->bind_param('s', $cphone);
        $op->execute();
        $ores = $op->get_result();
        while ($or = $ores->fetch_assoc()) {
            $items = json_decode((string)$or['order_items'], true) ?: [];
            foreach ($items as $it) {
                $pid = intval($it['id'] ?? 0);
                if ($pid > 0) $cust_purchased_products[$pid] = $it['name_en'] ?? $it['name'] ?? ('Product #' . $pid);
            }
        }
        $op->close();
    }
}

$ordered_categories = [];
foreach (['mango', 'juice'] as $priority_category) {
    if (in_array($priority_category, $categories, true)) $ordered_categories[] = $priority_category;
}
foreach ($categories as $category) {
    if (!in_array($category, $ordered_categories, true)) $ordered_categories[] = $category;
}
$categories = $ordered_categories;

$banners = [];
$faqs = [];
if ($conn) {
    $bres = mysqli_query($conn, "SELECT * FROM `banners` WHERE `is_active` = 1 ORDER BY `id` DESC");
    if ($bres) while ($b = mysqli_fetch_assoc($bres)) $banners[] = $b;

    $fqres = @mysqli_query($conn, "SELECT * FROM `faqs` WHERE `is_active` = 1 ORDER BY `sort_order` ASC, `id` ASC");
    if ($fqres) while ($fq = mysqli_fetch_assoc($fqres)) $faqs[] = $fq;
}

$page_title_en = 'Raj Krupa Mango Farm | Authentic Gir Forest Kesar Mangoes';
$active_nav = 'home';
require_once __DIR__ . '/includes/header.php';
$hero_banner = resolve_media_url($site_settings['banner_homepage'] ?? '', 'banner');
$cms_hero_title = $site_settings['cms_hero_title'] ?? 'Raj Krupa Mango Farm';
$cms_hero_badge = $site_settings['cms_hero_badge'] ?? 'Gir Forest Heritage • Kesar Orchard';
$cms_hero_sub_en = $site_settings['cms_hero_subtitle_en'] ?? 'Located near the lush Gir forest in Talala, Raj Krupa Mango Farm cultivates naturally ripened, carbide-free Kesar mangoes delivered straight from our orchard to your home.';
$cms_hero_sub_gu = $site_settings['cms_hero_subtitle_gu'] ?? 'જશાપુર (તલાલા-ગીર) ના લીલાછમ વાતાવરણમાં આવેલ રાજ કૃપા મેંગો ફાર્મમાંથી કુદરતી રીતે ઘાસમાં પકવેલી અસલ કેસર કેરી સીધી તમારા ઘરે પહોંચાડવામાં આવે છે.';
$cms_farm_banner_title_en = trim((string)($site_settings['cms_farm_banner_title_en'] ?? ''));
if ($cms_farm_banner_title_en === '') $cms_farm_banner_title_en = '🥭 Raj Krupa Mango Farm';
$cms_farm_banner_text_en = trim((string)($site_settings['cms_farm_banner_text_en'] ?? ''));
if ($cms_farm_banner_text_en === '') $cms_farm_banner_text_en = "🌿 Famous Talala Gir Kesar mangoes — sold directly by the farmer\nPure • Trusted • Naturally delicious\n\n✅ Carbide-free Kesar mangoes\n✅ 100% naturally ripened\n✅ Grown in Gir's natural environment\n✅ From the farmer straight to your home\n✅ Carefully selected premium quality\n✅ Secure packaging\n✅ Home delivery across Gujarat and India\n✅ Trusted service and prompt support\n\n“Every box carries the sweetness of Gir and the trust of our farm.”\n\nRaj Krupa Mango Farm – From Our Farm to Your Family.";
$cms_farm_banner_title_gu = trim((string)($site_settings['cms_farm_banner_title_gu'] ?? ''));
if ($cms_farm_banner_title_gu === '') $cms_farm_banner_title_gu = '🥭 રાજ કૃપા મેંગો ફાર્મ';
$cms_farm_banner_text_gu = trim((string)($site_settings['cms_farm_banner_text_gu'] ?? ''));
if ($cms_farm_banner_text_gu === '') $cms_farm_banner_text_gu = "🌿 તાલાલા ગીરની પ્રખ્યાત કેસર કેરી – ખેડૂત દ્વારા સીધું વેચાણ\nશુદ્ધતા • વિશ્વાસ • કુદરતી સ્વાદ\n\n✅ કાર્બાઇડ ફ્રી કેસર કેરી\n✅ 100% કુદરતી રીતે પાકેલી\n✅ ગીરના કુદરતી વાતાવરણમાં ઉગાડેલી\n✅ ખેડૂત દ્વારા સીધું તમારા ઘર સુધી\n✅ પ્રીમિયમ ગુણવત્તાની પસંદગી\n✅ સુરક્ષિત પેકિંગ\n✅ ગુજરાત તથા સમગ્ર ભારતમાં હોમ ડિલિવરી\n✅ વિશ્વાસપાત્ર સેવા અને ઝડપી સપોર્ટ\n\n“દરેક બોક્સમાં ગીરની મીઠાશ અને વિશ્વાસ.”\n\nRaj Krupa Mango Farm – From Our Farm to Your Family.";
$cms_prod_title_en = trim((string)($site_settings['cms_products_title_en'] ?? ''));
if ($cms_prod_title_en === '' || preg_match('/[\x{0A80}-\x{0AFF}]/u', $cms_prod_title_en)) {
    $cms_prod_title_en = 'Famous Gir Kesar Mangoes';
}
$cms_prod_title_gu = $site_settings['cms_products_title_gu'] ?? 'ગીરની કેસર કેરી';
$cms_about_title_en = trim((string)($site_settings['cms_about_title_en'] ?? ''));
if ($cms_about_title_en === '') $cms_about_title_en = 'Famous Kesar Mangoes of Talala Gir';
$cms_about_title_gu = $site_settings['cms_about_title_gu'] ?? 'તાલાલા ગીર ની પ્રખ્યાત કેસર કેરી';
$cms_about_body_gu = $site_settings['cms_about_body_gu'] ?? 'રાજ કૃપા મેંગો ફાર્મ તલાલા (ગીર) ના કુદરતી જંગલ વિસ્તારમાં આવેલું છે અને પોતાની અસલ, મીઠી અને કાર્બાઇડ-મુક્ત કેસર કેરી માટે જાણીતું છે.';
$cms_recent_viewed_title_en = trim((string)($site_settings['cms_recent_viewed_title_en'] ?? ''));
if ($cms_recent_viewed_title_en === '') $cms_recent_viewed_title_en = 'Recently Viewed Harvest';
$cms_recent_viewed_title_gu = trim((string)($site_settings['cms_recent_viewed_title_gu'] ?? ''));
if ($cms_recent_viewed_title_gu === '') $cms_recent_viewed_title_gu = 'તાજેતરમાં જોયેલી કેરી';
?>

<main id="top" class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-14">

    <!-- 1. GIR FOREST + LION + MANGO HERO SECTION -->
    <section class="glass-card rounded-3xl p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center overflow-hidden relative">
        <img src="<?= e(app_url('assets/images/gir-lion-crest.svg')); ?>" alt="" aria-hidden="true"
             class="hidden md:block absolute -right-10 -bottom-10 w-72 h-72 opacity-10 pointer-events-none select-none">

        <div class="lg:col-span-7 space-y-5 z-10">
            <div class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-emerald-900/60 border border-gold-500/40 text-gold-300 text-xs font-bold">
                <img src="<?= e(app_url('assets/images/gir-lion-crest.svg')); ?>" alt="Gir Lion Crest" class="w-5 h-5 rounded-full">
                <span class="lang-el" data-en="<?= e($cms_hero_badge); ?>" data-gu="ગીર સાવજની ભૂમિ • અસલ તલાલા કેસર આંબાવાડી"><?= e($cms_hero_badge); ?></span>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <img src="<?= e($site_logo); ?>" alt="Raj Krupa Mango Farm Logo"
                     class="h-16 w-16 sm:h-20 sm:w-20 rounded-2xl bg-onyx-900 border-2 border-gold-500/50 p-1.5 object-contain shadow-xl shrink-0"
                     onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/gir-lion-crest.svg')); ?>';">
                <div>
                    <h1 class="text-3xl sm:text-5xl font-black leading-tight animate-fade-up text-transparent bg-clip-text bg-gradient-to-r from-gold-300 via-gold-400 to-emerald-400">
                        <span class="lang-el" data-en="<?= e($cms_hero_title); ?>" data-gu="રાજ કૃપા મેંગો ફાર્મ"><?= e($cms_hero_title); ?></span>
                    </h1>
                    <p class="text-xs sm:text-sm font-bold text-emerald-300 mt-1 lang-el"
                       data-en="Famous Talala Gir Kesar Mangoes &bull; Direct Farmer Sale"
                       data-gu="તાલાલા ગીર ની પ્રખ્યાત કેસર કેરી &bull; ખેડૂત દ્વારા સીધું વેચાણ">
                        Famous Talala Gir Kesar Mangoes &bull; Direct Farmer Sale
                    </p>
                </div>
            </div>

            <p class="text-sm sm:text-base text-stone-300 leading-relaxed max-w-2xl lang-el"
               data-en="<?= e($cms_hero_sub_en); ?>"
               data-gu="<?= e($cms_hero_sub_gu); ?>"><?= e($cms_hero_sub_en); ?></p>

            <div class="flex flex-wrap gap-3 pt-1">
                <a href="#catalog" class="gold-btn px-6 py-3.5 text-sm inline-flex items-center gap-2">
                    <i class="fa-solid fa-basket-shopping"></i>
                    <span class="lang-el" data-en="Order Now" data-gu="ઓર્ડર કરો">Order Now</span>
                </a>
                <a href="#about-farm" class="px-6 py-3.5 rounded-2xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 hover:bg-emerald-900 text-sm font-bold inline-flex items-center gap-2 transition">
                    <i class="fa-solid fa-leaf"></i>
                    <span class="lang-el" data-en="Explore Mangoes" data-gu="કેરી વિશે જાણો">Explore Mangoes</span>
                </a>
                <a href="<?= e(app_url('track.php')); ?>" data-lang-link
                   class="px-5 py-3.5 rounded-2xl bg-onyx-850 border border-gold-500/35 text-gold-300 hover:bg-onyx-800 text-sm font-bold inline-flex items-center gap-2 transition">
                    <i class="fa-solid fa-truck-fast"></i>
                    <span class="lang-el" data-en="Track Order" data-gu="ઓર્ડર ટ્રેક કરો">Track Order</span>
                </a>
            </div>
        </div>

        <div class="lg:col-span-5 space-y-3">
            <div class="rounded-3xl overflow-hidden border border-gold-500/35 bg-onyx-900 shadow-2xl relative">
                <img src="<?= e($hero_banner); ?>" alt="Raj Krupa Gir Kesar Orchard"
                     class="w-full h-64 sm:h-80 object-cover"
                     onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/gir-orchard.svg')); ?>';">
                <div class="absolute bottom-3 left-3 right-3 px-4 py-2.5 rounded-2xl bg-onyx-950/85 backdrop-blur-md border border-gold-500/30 flex items-center justify-between text-xs">
                    <span class="text-gold-300 font-bold lang-el" data-en="Natural Grass Ripened" data-gu="દેશી ઘાસમાં પકવેલ">Natural Grass Ripened</span>
                    <span class="text-emerald-400 font-black lang-el" data-en="Direct Farm Dispatch" data-gu="સીધી વાડીથી ડિલિવરી">Direct Farm Dispatch</span>
                </div>
            </div>
        </div>
    </section>

    <section class="relative overflow-hidden rounded-3xl border border-gold-500/40 bg-gradient-to-r from-emerald-950 via-onyx-900 to-amber-950/80 p-6 sm:p-8 shadow-xl">
        <div class="absolute -right-8 -top-10 h-40 w-40 rounded-full border border-gold-400/20"></div>
        <div class="relative grid grid-cols-1 lg:grid-cols-12 items-center gap-6">
            <div class="lg:col-span-8 space-y-2">
                <span class="inline-flex items-center gap-2 rounded-full bg-gold-500/15 px-3 py-1 text-[10px] font-black uppercase tracking-widest text-gold-300 lang-el" data-en="From Our Orchard to Your Home" data-gu="અમારી વાડીથી તમારા ઘર સુધી">
                    <i class="fa-solid fa-leaf"></i>
                </span>
                <h2 class="text-2xl sm:text-3xl font-black text-white lang-el" data-en="<?= e($cms_farm_banner_title_en); ?>" data-gu="<?= e($cms_farm_banner_title_gu); ?>"><?= e($cms_farm_banner_title_en); ?></h2>
                <p class="max-w-3xl whitespace-pre-line text-sm leading-relaxed text-stone-300 lang-el" data-en="<?= e($cms_farm_banner_text_en); ?>" data-gu="<?= e($cms_farm_banner_text_gu); ?>"><?= e($cms_farm_banner_text_en); ?></p>
            </div>
            <div class="lg:col-span-4 lg:text-right">
                <a href="#catalog" class="gold-btn inline-flex items-center gap-2 px-6 py-3 text-sm">
                    <i class="fa-solid fa-basket-shopping"></i>
                    <span>Explore Our Harvest</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. AUTO-ROTATING OFFER SLIDER (Festival, Discount & Season Offers) -->
    <?php
    $offer_slides = [];
    foreach ($active_coupons as $cp) {
        $val_en = $cp['discount_type'] === 'percent' ? ($cp['discount_value'] . '% Instant Off') : ('Rs. ' . number_format(floatval($cp['discount_value']), 0) . ' Instant Off');
        $val_gu = $cp['discount_type'] === 'percent' ? (to_gu_digits($cp['discount_value']) . '% સીધી બચત') : ('₹' . to_gu_digits(number_format(floatval($cp['discount_value']), 0)) . ' સીધી બચત');
        $offer_slides[] = [
            'tag_en' => 'Discount Coupon', 'tag_gu' => 'ડિસ્કાઉન્ટ ઓફર',
            'title_en' => "{$val_en} — Use Code {$cp['code']}",
            'title_gu' => "{$val_gu} — કોડ વાપરો {$cp['code']}",
            'sub_en' => 'Valid on minimum order Rs. ' . number_format(floatval($cp['min_order_amount']), 0) . ' at Checkout.',
            'sub_gu' => 'ઓછામાં ઓછા ₹' . to_gu_digits(number_format(floatval($cp['min_order_amount']), 0)) . ' ના ઓર્ડર પર માન્ય.',
            'code' => $cp['code'],
            'href' => '#catalog'
        ];
    }
    foreach ($banners as $ban) {
        $offer_slides[] = [
            'tag_en' => ucfirst($ban['banner_type'] ?: 'Festival Offer'),
            'tag_gu' => 'તહેવાર ઓફર',
            'title_en' => $ban['title'] ?: 'Gir Kesar Harvest Special',
            'title_gu' => $ban['title'] ?: 'ગીર કેસર સીઝન સ્પેશિયલ',
            'sub_en' => $ban['subtitle'] ?: 'Fresh grass-ripened boxes dispatched straight from Talala.',
            'sub_gu' => $ban['subtitle'] ?: 'તલાલા ગીરની વાડીમાંથી સીધા ઘરે તાજા બોક્સ.',
            'code' => '',
            'href' => $ban['link_url'] ?: '#catalog'
        ];
    }
    if (count($offer_slides) < 3) {
        $offer_slides[] = [
            'tag_en' => 'Festival Offer', 'tag_gu' => 'તહેવાર સ્પેશિયલ',
            'title_en' => 'Free Farm Delivery on Selected Gujarat PIN Codes',
            'title_gu' => 'પસંદગીના ગુજરાત શહેરોમાં મફત હોમ ડિલિવરી',
            'sub_en' => 'Check availability in Ahmedabad, Surat, Vadodara, Rajkot & Talala below.',
            'sub_gu' => 'અમદાવાદ, સુરત, વડોદરા, રાજકોટ અને તલાલામાં ડિલિવરી ચકાસો.',
            'code' => '', 'href' => '#delivery-check'
        ];
        $offer_slides[] = [
            'tag_en' => 'Season Offer', 'tag_gu' => 'સીઝન ઓફર',
            'title_en' => '100% Carbide-Free Orchard Direct Kesar Crates',
            'title_gu' => '૧૦૦% કાર્બાઇડ-મુક્ત અસલ ગીર કેસર કેરી ક્રેટ',
            'sub_en' => 'Hand-harvested at dawn in Jashapur (Talala Gir).',
            'sub_gu' => 'જશાપુર (તલાલા-ગીર) થી વહેલી સવારે ઉતારેલ તાજો પાક.',
            'code' => '', 'href' => '#catalog'
        ];
    }
    ?>
    <section id="offers" class="glass-card rounded-3xl p-5 sm:p-7 border border-gold-500/35 relative overflow-hidden">
        <div class="flex items-center justify-between gap-4 mb-4">
            <div>
                <span class="text-[10px] font-black uppercase tracking-widest text-gold-400 lang-el" data-en="Live Harvest Promotions" data-gu="લાઇવ સીઝન ઓફર્સ">Live Harvest Promotions</span>
                <h2 class="text-lg sm:text-xl font-black text-white lang-el" data-en="Festival, Discount &amp; Season Offers" data-gu="તહેવાર, ડિસ્કાઉન્ટ અને સીઝન ઓફર્સ">Festival, Discount &amp; Season Offers</h2>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.RKM.moveOfferSlide(-1)" class="w-9 h-9 rounded-xl bg-onyx-900 border border-stone-700 hover:border-gold-500 text-stone-200 flex items-center justify-center"><i class="fa-solid fa-chevron-left text-xs"></i></button>
                <button type="button" onclick="window.RKM.moveOfferSlide(1)" class="w-9 h-9 rounded-xl bg-onyx-900 border border-stone-700 hover:border-gold-500 text-stone-200 flex items-center justify-center"><i class="fa-solid fa-chevron-right text-xs"></i></button>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl">
            <div id="offerSliderTrack" class="flex transition-transform duration-500 ease-out">
                <?php foreach ($offer_slides as $sidx => $sl): ?>
                <div class="w-full shrink-0 p-5 sm:p-7 rounded-2xl bg-gradient-to-r from-emerald-950/90 via-onyx-900 to-amber-950/70 border border-gold-500/25 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <span class="inline-block px-3 py-0.5 rounded-full bg-gold-500 text-onyx-950 text-[10px] font-black uppercase lang-el"
                              data-en="<?= e($sl['tag_en']); ?>" data-gu="<?= e($sl['tag_gu']); ?>"><?= e($sl['tag_en']); ?></span>
                        <h3 class="text-lg sm:text-2xl font-black text-white lang-el"
                            data-en="<?= e($sl['title_en']); ?>" data-gu="<?= e($sl['title_gu']); ?>"><?= e($sl['title_en']); ?></h3>
                        <p class="text-xs text-stone-300 lang-el"
                           data-en="<?= e($sl['sub_en']); ?>" data-gu="<?= e($sl['sub_gu']); ?>"><?= e($sl['sub_en']); ?></p>
                    </div>
                    <div class="flex items-center gap-2.5 shrink-0">
                        <?php if ($sl['code'] !== ''): ?>
                            <button type="button" onclick="navigator.clipboard?.writeText(<?= json_encode($sl['code']); ?>); window.RKM.logCustomerActivity('coupon_copy',{coupon_code:<?= json_encode($sl['code']); ?>}); alert(window.RKM.t('Coupon copied! Apply it in your Cart.','કૂપન કોપી થઈ! કાર્ટમાં વાપરો.'));"
                                    class="gold-btn px-4 py-2.5 text-xs font-mono">
                                <i class="fa-regular fa-copy mr-1"></i><?= e($sl['code']); ?>
                            </button>
                        <?php endif; ?>
                        <a href="<?= e($sl['href']); ?>" class="px-4 py-2.5 rounded-xl bg-onyx-850 border border-gold-500/40 text-gold-300 hover:bg-gold-500 hover:text-onyx-950 font-bold text-xs transition lang-el" data-en="Shop Offer" data-gu="ઓફર જુઓ">Shop Offer</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div id="offerSliderDots" class="flex justify-center gap-2 mt-3">
            <?php foreach ($offer_slides as $sidx => $sl): ?>
                <button type="button" onclick="window.RKM.goOfferSlide(<?= $sidx; ?>)" data-slide-dot="<?= $sidx; ?>"
                        class="w-2.5 h-2.5 rounded-full transition <?= $sidx === 0 ? 'bg-gold-400 w-6' : 'bg-stone-600'; ?>"></button>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 3. DELIVERY AVAILABILITY CHECKER -->
    <section id="delivery-check" class="glass-card rounded-3xl p-6 sm:p-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
            <div class="lg:col-span-5 space-y-1.5">
                <h2 class="text-xl font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-location-dot text-gold-400"></i>
                    <span class="lang-el" data-en="Check Home Delivery Availability" data-gu="હોમ ડિલિવરી ઉપલબ્ધતા તપાસો">Check Home Delivery Availability</span>
                </h2>
                <p class="text-xs text-stone-400 lang-el" data-en="Enter PIN code or city (e.g. 380001, Ahmedabad, Surat, Rajkot) to view delivery speed &amp; charge." data-gu="પિન કોડ અથવા શહેરનું નામ દાખલ કરી ડિલિવરી સમય અને ચાર્જ જાણો.">Enter PIN code or city (e.g. 380001, Ahmedabad, Surat, Rajkot) to view delivery speed &amp; charge.</p>
            </div>
            <div class="lg:col-span-7">
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <input type="text" id="pincodeInput" data-ph-en="Enter PIN Code or City..." data-ph-gu="પિન કોડ અથવા શહેર લખો..." placeholder="Enter PIN Code or City..." class="rkm-input flex-1 px-4 py-3 text-sm">
                    <button type="button" onclick="window.RKM.checkDeliveryArea()" class="gold-btn px-6 py-3 text-sm shrink-0">
                        <span class="lang-el" data-en="Check Now" data-gu="તપાસો">Check Now</span>
                    </button>
                </div>
                <div id="pincodeResult" class="hidden"></div>
            </div>
        </div>
    </section>

    <!-- 4. PRODUCT CATALOG (Featured / Popular / Best Selling / Seasonal / Search / Compare) -->
    <section id="catalog" class="space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl sm:text-3xl font-black text-transparent bg-clip-text bg-gradient-to-r from-gold-300 to-emerald-400 lang-el" data-en="<?= e($cms_prod_title_en); ?>" data-gu="<?= e($cms_prod_title_gu); ?>"><?= e($cms_prod_title_en); ?></h2>
                <p class="text-xs text-stone-400 lang-el" data-en="Customer Login required for Add to Cart, Wishlist, Compare &amp; Orders" data-gu="કાર્ટ, વિશલિસ્ટ અને ઓર્ડર માટે ગ્રાહક લોગિન જરૂરી છે">Customer Login required for Add to Cart, Wishlist, Compare &amp; Orders</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="text" id="catalogSearch" oninput="window.RKM.filterProducts()"
                       data-ph-en="Search mangoes or pulp..." data-ph-gu="કેરી અથવા રસ શોધો..."
                       placeholder="Search mangoes or pulp..." class="rkm-input px-4 py-2 text-xs w-48">
                <?php
                $filter_tabs = [
                    ['all', 'All', 'બધું'],
                    ['featured', 'Featured', 'ખાસ પસંદગી'],
                    ['trending', 'Best Selling', 'વધુ વેચાતા'],
                    ['seasonal', 'Seasonal', 'સીઝનલ']
                ];
                foreach ($categories as $cat) {
                    $filter_tabs[] = [$cat, ucfirst($cat), $cat === 'mango' ? 'કેરી' : ($cat === 'juice' ? 'કેરીનો રસ' : ucfirst($cat))];
                }
                foreach ($filter_tabs as $idx => $ft):
                ?>
                <button type="button" data-cat="<?= e($ft[0]); ?>"
                        onclick="document.querySelectorAll('.cat-filter-btn').forEach(b=>b.classList.remove('active-cat','bg-gold-500','text-onyx-950')); this.classList.add('active-cat','bg-gold-500','text-onyx-950'); window.RKM.filterProducts();"
                        class="cat-filter-btn <?= $idx === 0 ? 'active-cat bg-gold-500 text-onyx-950' : 'bg-onyx-850 border border-stone-700 text-stone-200'; ?> px-3 py-2 rounded-xl text-xs font-bold lang-el"
                        data-en="<?= e($ft[1]); ?>" data-gu="<?= e($ft[2]); ?>"><?= e($ft[1]); ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Product Comparison Bar -->
        <div id="compareBar" class="hidden glass-card rounded-2xl p-4 space-y-3 border border-gold-500/40">
            <div class="flex justify-between items-center text-xs">
                <strong class="text-gold-400 uppercase lang-el" data-en="Side-by-Side Product Comparison (Max 3)" data-gu="ઉત્પાદનોની સરખામણી">Side-by-Side Product Comparison (Max 3)</strong>
            </div>
            <div id="compareGrid" class="grid grid-cols-1 sm:grid-cols-3 gap-3"></div>
        </div>

        <?php
        $catalog_groups = [];
        foreach ($products as $catalog_product) {
            $catalog_category = strtolower(trim((string)$catalog_product['category'])) ?: 'other';
            $catalog_groups[$catalog_category][] = $catalog_product;
        }
        $catalog_category_order = array_values(array_unique(array_merge(['mango', 'juice'], $categories)));
        if (isset($catalog_groups['other']) && !in_array('other', $catalog_category_order, true)) $catalog_category_order[] = 'other';
        foreach ($catalog_category_order as $catalog_category):
            if (empty($catalog_groups[$catalog_category])) continue;
            $category_labels = [
                'mango' => ['Mango', 'કેરી'],
                'juice' => ['Juice', 'કેરીનો રસ']
            ];
            $category_label = $category_labels[$catalog_category] ?? [ucfirst($catalog_category), ucfirst($catalog_category)];
        ?>
        <section class="catalog-category-group space-y-3" data-catalog-category="<?= e($catalog_category); ?>">
            <h3 class="text-lg font-black text-gold-300 lang-el" data-en="<?= e($category_label[0]); ?>" data-gu="<?= e($category_label[1]); ?>"><?= e($category_label[0]); ?></h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($catalog_groups[$catalog_category] as $p):
                $pid = intval($p['id']);
                $in_stock = intval($p['is_available']) === 1 && intval($p['stock']) > 0;
                $in_wish = in_array($pid, $wishlist_ids, true);
                $weight_gu = translate_weight_gu($p['weight']);
                $rat = $ratings_map[$pid] ?? null;
                $extra_imgs = json_decode((string)($p['extra_images'] ?? '[]'), true) ?: [];
                $p_json = htmlspecialchars(json_encode([
                    'id' => $pid, 'name_en' => $p['name_en'], 'name_gu' => $p['name_gu'],
                    'description_en' => $p['description_en'], 'description_gu' => $p['description_gu'],
                    'weight' => $p['weight'], 'weight_gu' => $weight_gu,
                    'price' => floatval($p['price']), 'stock' => intval($p['stock']),
                    'image_url' => resolve_media_url($p['image_url'], 'product'),
                    'extra_images' => $extra_imgs
                ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
            ?>
            <article class="glass-card product-card product-item-card rounded-3xl overflow-hidden flex flex-col justify-between"
                     data-cat="<?= e(strtolower(trim((string)$p['category'])) ?: 'other'); ?>"
                     data-featured="<?= intval($p['is_featured'] ?? 1); ?>"
                     data-seasonal="<?= intval($p['is_seasonal'] ?? 1); ?>"
                     data-sold="<?= intval($p['sold_count']); ?>"
                     data-search="<?= e($p['name_en'] . ' ' . $p['name_gu'] . ' ' . $p['weight']); ?>">
                <div>
                    <div class="relative h-56 bg-onyx-900 overflow-hidden cursor-pointer" onclick='window.RKM.openProductDetail(<?= $p_json; ?>)'>
                        <img src="<?= e(resolve_media_url($p['image_url'], 'product')); ?>" alt="<?= e($p['name_en']); ?>"
                             loading="lazy" class="zoom-img w-full h-full object-cover"
                             onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/mango-placeholder.svg')); ?>';">
                        <?php if (!empty($p['badge_en']) || !empty($p['badge_gu'])): ?>
                            <span class="absolute top-3 left-3 px-3 py-1 rounded-full bg-gold-500 text-onyx-950 text-[11px] font-black shadow lang-el"
                                  data-en="<?= e($p['badge_en'] ?: $p['badge_gu']); ?>" data-gu="<?= e($p['badge_gu'] ?: $p['badge_en']); ?>"><?= e($p['badge_en'] ?: $p['badge_gu']); ?></span>
                        <?php endif; ?>

                        <button type="button" onclick="event.stopPropagation(); window.RKM.toggleWishlist(<?= $pid; ?>, this)"
                                title="Wishlist"
                                class="absolute top-3 right-3 w-9 h-9 rounded-full bg-onyx-950/85 border border-stone-700 flex items-center justify-center transition <?= $in_wish ? 'text-rose-500' : 'text-stone-400 hover:text-rose-400'; ?>">
                            <i class="fa-solid fa-heart"></i>
                        </button>

                        <span class="absolute bottom-3 left-3 px-2.5 py-1 rounded-full bg-onyx-950/85 border border-stone-700 text-stone-200 text-[10px] font-bold">
                            <i class="fa-solid fa-magnifying-glass-plus text-gold-400 mr-1"></i><span class="lang-el" data-en="Zoom" data-gu="ઝૂમ કરો">Zoom</span>
                        </span>
                        <span class="absolute bottom-3 right-3 px-2.5 py-1 rounded-full bg-onyx-950/85 border border-gold-500/35 text-gold-300 text-[11px] font-bold lang-el"
                              data-en="<?= e($p['weight']); ?>" data-gu="<?= e($weight_gu); ?>"><?= e($p['weight']); ?></span>
                    </div>

                    <div class="p-5 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <h3 onclick='window.RKM.openProductDetail(<?= $p_json; ?>)' class="text-base font-black text-white leading-snug cursor-pointer hover:text-gold-400 lang-el"
                                data-en="<?= e($p['name_en']); ?>" data-gu="<?= e($p['name_gu']); ?>"><?= e($p['name_en']); ?></h3>
                            <?php if ($rat): ?>
                                <span class="px-2 py-0.5 rounded-lg bg-gold-500/15 text-gold-300 text-[11px] font-bold shrink-0">★ <span class="num-fmt" data-num="<?= e($rat['avg']); ?>"><?= e($rat['avg']); ?></span></span>
                            <?php endif; ?>
                        </div>
                        <p class="text-xs text-stone-400 leading-relaxed lang-el" data-en="<?= e($p['description_en']); ?>" data-gu="<?= e($p['description_gu']); ?>"><?= e($p['description_en']); ?></p>
                    </div>
                </div>

                <div class="px-5 pb-5 pt-2 space-y-3 border-t border-stone-800/70">
                    <div class="flex items-center justify-between">
                        <div class="flex items-baseline gap-2">
                            <span class="text-xl font-black text-gold-400 price-fmt" data-price="<?= e($p['price']); ?>">₹<?= e(number_format(floatval($p['price']), 0)); ?></span>
                            <?php if (floatval($p['original_price']) > floatval($p['price'])): ?>
                                <span class="text-xs text-stone-500 line-through price-fmt" data-price="<?= e($p['original_price']); ?>">₹<?= e(number_format(floatval($p['original_price']), 0)); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-2 text-[11px]">
                            <label class="flex items-center gap-1 text-stone-400 cursor-pointer">
                                <input type="checkbox" onchange='window.RKM.toggleCompare(<?= $p_json; ?>)'>
                                <span class="lang-el" data-en="Compare" data-gu="સરખાવો">Compare</span>
                            </label>
                            <span class="font-bold <?= $in_stock ? 'text-emerald-400' : 'text-red-400'; ?> lang-el"
                                  data-en="<?= $in_stock ? (intval($p['stock']) . ' Left') : 'Out of Stock'; ?>"
                                  data-gu="<?= $in_stock ? (to_gu_digits(intval($p['stock'])) . ' બાકી') : 'સ્ટોક પૂર્ણ'; ?>">
                                <?= $in_stock ? (intval($p['stock']) . ' Left') : 'Out of Stock'; ?>
                            </span>
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <?php if ($in_stock): ?>
                            <button type="button" onclick='window.RKM.addToCart(<?= $p_json; ?>)' class="gold-btn flex-1 py-3 text-xs flex items-center justify-center gap-2">
                                <i class="fa-solid fa-cart-plus"></i>
                                <span class="lang-el" data-en="<?= $cust_logged_in ? 'Add to Cart' : 'Login to Add to Cart'; ?>" data-gu="<?= $cust_logged_in ? 'કાર્ટમાં ઉમેરો' : 'ખરીદવા લોગિન કરો'; ?>"><?= $cust_logged_in ? 'Add to Cart' : 'Login to Add to Cart'; ?></span>
                            </button>
                        <?php else: ?>
                            <button type="button" disabled class="flex-1 py-3 rounded-xl bg-stone-800 text-stone-500 font-bold text-xs cursor-not-allowed lang-el" data-en="Out of Stock" data-gu="સ્ટોક પૂર્ણ">Out of Stock</button>
                        <?php endif; ?>
                        <a href="<?= e(app_url('product.php?id=' . $pid)); ?>" data-lang-link title="Full Product Page"
                           class="px-3.5 py-3 rounded-xl bg-onyx-850 border border-gold-500/35 text-gold-300 hover:bg-gold-500 hover:text-onyx-950 text-xs font-bold flex items-center justify-center transition">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
            </div>
        </section>
        <?php endforeach; ?>
    </section>

    <!-- RECENTLY VIEWED (Visible when logged in & items viewed) -->
    <section id="recentlyViewedSection" class="hidden space-y-3">
        <h3 class="text-sm font-black text-gold-400 uppercase lang-el" data-en="<?= e($cms_recent_viewed_title_en); ?>" data-gu="<?= e($cms_recent_viewed_title_gu); ?>"><?= e($cms_recent_viewed_title_en); ?></h3>
        <div id="recentlyViewedList" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3"></div>
    </section>

    <!-- 5. ABOUT US / FARM STORY & WHY CHOOSE US (Strict EN/GU Isolation) -->
    <section id="about-farm" class="glass-card rounded-3xl p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-5 space-y-4">
            <img src="<?= e(app_url('assets/images/gir-harvest.svg')); ?>" alt="Natural Gir Mango Ripening" class="w-full rounded-3xl border border-gold-500/35 shadow-xl">
            <div class="p-4 rounded-2xl bg-onyx-900/90 border border-gold-500/30 flex items-center gap-3 text-xs">
                <img src="<?= e(app_url('assets/images/gir-lion-crest.svg')); ?>" alt="Gir Crest" class="w-12 h-12 shrink-0">
                <div>
                    <div class="font-black text-gold-300 lang-el" data-en="Talala (Gir) &bull; Jashapur Orchard" data-gu="તાલાલા (ગીર) &bull; જશાપુર વાડી">Talala (Gir) &bull; Jashapur Orchard</div>
                    <div class="text-stone-400 lang-el" data-en="Direct Sale From Farmer — Zero Middlemen, Fresh From Orchard" data-gu="ખેડૂત દ્વારા સીધું વેચાણ — કોઈ વચેટિયા વગર સીધી વાડીથી">Direct Sale From Farmer — Zero Middlemen, Fresh From Orchard</div>
                </div>
            </div>
        </div>
        <div class="lg:col-span-7 space-y-4">
            <span class="px-3 py-1 rounded-full bg-gold-500/15 border border-gold-500/35 text-gold-300 text-xs font-bold inline-flex items-center gap-1.5">
                <i class="fa-solid fa-crown"></i>
                <span class="lang-el" data-en="Raj Krupa Mango Farm &bull; About Us" data-gu="રાજ કૃપા મેંગો ફાર્મ &bull; અમારો પરિચય">Raj Krupa Mango Farm &bull; About Us</span>
            </span>
            <h2 class="text-2xl sm:text-3xl font-black text-white lang-el"
                data-en="<?= e($cms_about_title_en); ?>"
                data-gu="<?= e($cms_about_title_gu); ?>"><?= e($cms_about_title_en); ?></h2>
            <p class="text-xs sm:text-sm text-stone-300 leading-relaxed lang-el"
               data-en="<?= e($cms_hero_sub_en); ?>"
               data-gu="<?= e($cms_about_body_gu); ?>"><?= e($cms_hero_sub_en); ?></p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-xs">
                <?php
                $pillars = [
                    ['fa-award', 'Famous Talala Gir Kesar Mangoes', 'તાલાલા ગીર ની પ્રખ્યાત કેસર કેરી'],
                    ['fa-tractor', 'Direct Sale by Farmer', 'ખેડૂત દ્વારા સીધું વેચાણ'],
                    ['fa-droplet', 'Sweetness of Purity', 'શુદ્ધતાની મીઠાશ'],
                    ['fa-shield-heart', '100% Carbide Free', 'કાર્બાઇડ ફ્રી'],
                    ['fa-seedling', 'Organic Cultivation', 'ઓર્ગેનિક'],
                    ['fa-tree', 'Natural Village Heritage Feel', 'ગામડાની કુદરતી અનુભૂતિ'],
                    ['fa-house-chimney', 'Delivered Right to Your Home', 'ઘરે બેઠા બેઠા મળી જશે'],
                    ['fa-gem', 'Best Export-Grade Quality', 'શ્રેષ્ઠ ગુણવત્તા (Best Quality)'],
                    ['fa-face-smile-beam', 'Rich Authentic Gir Taste', 'અદ્ભુત સ્વાદ (Best Taste)'],
                    ['fa-certificate', '100% Natural Ripening', '૧૦૦% કુદરતી (100% Natural)']
                ];
                foreach ($pillars as $pl):
                ?>
                <div class="p-3 rounded-2xl bg-onyx-900/85 border border-gold-500/20 flex items-center gap-2.5 hover:border-gold-500/50 transition">
                    <span class="w-8 h-8 rounded-xl bg-emerald-900/60 border border-gold-500/30 flex items-center justify-center text-gold-400 shrink-0">
                        <i class="fa-solid <?= e($pl[0]); ?>"></i>
                    </span>
                    <strong class="text-stone-100 lang-el" data-en="<?= e($pl[1]); ?>" data-gu="<?= e($pl[2]); ?>"><?= e($pl[1]); ?></strong>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 6. ORCHARD PHOTO & VIDEO GALLERY -->
    <section id="gallery" class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl sm:text-3xl font-black text-white lang-el" data-en="Gir Orchard Photo &amp; Video Gallery" data-gu="ગીર આંબાવાડી ફોટો અને વિડિયો ગેલેરી">Gir Orchard Photo &amp; Video Gallery</h2>
                <p class="text-xs text-stone-400 lang-el" data-en="Farm photos, harvest batches, hygienic packing, doorstep delivery &amp; videos" data-gu="વાડી, કાપણી, પેકિંગ, ડિલિવરી ફોટા અને વિડિયોની ઝલક">Farm photos, harvest batches, hygienic packing, doorstep delivery &amp; videos</p>
            </div>
            <div class="flex flex-wrap gap-1.5 text-[11px] font-bold">
                <?php foreach ([['all','All','બધું'], ['Farm','Farm','વાડી'], ['Harvest','Harvest','પાક'], ['Packing','Packing','પેકિંગ'], ['Delivery','Delivery','ડિલિવરી'], ['Video','Videos','વિડિયો']] as $gidx => $gf): ?>
                <button type="button" onclick="window.RKM.filterGallery(<?= json_encode($gf[0]); ?>, this)"
                        class="gal-filter-btn <?= $gidx === 0 ? 'bg-gold-500 text-onyx-950' : 'bg-onyx-850 border border-stone-700 text-stone-300'; ?> px-3 py-1.5 rounded-xl lang-el"
                        data-en="<?= e($gf[1]); ?>" data-gu="<?= e($gf[2]); ?>"><?= e($gf[1]); ?></button>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <?php if (empty($gallery_items)): ?>
                <div class="gallery-item glass-card rounded-3xl overflow-hidden" data-gcat="Farm"><img src="<?= e(app_url('assets/images/gir-orchard.svg')); ?>" class="w-full h-52 object-cover"></div>
                <div class="gallery-item glass-card rounded-3xl overflow-hidden" data-gcat="Harvest"><img src="<?= e(app_url('assets/images/gir-harvest.svg')); ?>" class="w-full h-52 object-cover"></div>
                <div class="gallery-item glass-card rounded-3xl overflow-hidden flex items-center justify-center p-4 bg-onyx-950" data-gcat="Packing"><img src="<?= e(app_url('assets/images/gir-lion-crest.svg')); ?>" class="h-44 object-contain"></div>
            <?php else: foreach ($gallery_items as $gi):
                $is_vid = ($gi['media_type'] ?? 'photo') === 'video' || !empty($gi['video_url']);
                $gcat = $is_vid ? 'Video' : ($gi['category'] ?: 'Farm');
            ?>
                <div class="gallery-item glass-card rounded-3xl overflow-hidden space-y-2 pb-3" data-gcat="<?= e($gcat); ?>">
                    <?php if ($is_vid && !empty($gi['video_url'])): ?>
                        <?php if (preg_match('/(youtube\.com|youtu\.be)/i', $gi['video_url'])):
                            $vurl = preg_replace('/watch\?v=/', 'embed/', $gi['video_url']);
                        ?>
                            <iframe src="<?= e($vurl); ?>" class="w-full h-52 border-0" allowfullscreen loading="lazy"></iframe>
                        <?php else: ?>
                            <video controls class="w-full h-52 object-cover bg-black"><source src="<?= e(app_url($gi['video_url'])); ?>"></video>
                        <?php endif; ?>
                    <?php else: ?>
                        <img src="<?= e(resolve_media_url($gi['image_url'], 'banner')); ?>" alt="<?= e($gi['title_en']); ?>" loading="lazy" class="w-full h-52 object-cover" onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/gir-orchard.svg')); ?>';">
                    <?php endif; ?>
                    <div class="px-4 flex items-center justify-between gap-2 text-xs">
                        <strong class="text-gold-300 lang-el" data-en="<?= e($gi['title_en']); ?>" data-gu="<?= e($gi['title_gu']); ?>"><?= e($gi['title_en']); ?></strong>
                        <span class="px-2 py-0.5 rounded-md bg-onyx-900 border border-stone-700 text-[10px] text-stone-400"><?= e($gi['category']); ?></span>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </section>

    <!-- 7. VERIFIED CUSTOMER REVIEWS -->
    <section id="reviews" class="glass-card rounded-3xl p-6 sm:p-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-black text-white lang-el" data-en="Verified Customer Reviews" data-gu="વેરિફાઈડ ગ્રાહક રિવ્યુ">Verified Customer Reviews</h2>
                <p class="text-xs text-stone-400 lang-el" data-en="Ratings &amp; photos shared by verified buyers after Admin moderation" data-gu="ખરીદી કરનાર ગ્રાહકો દ્વારા આપેલ અને એડમિન મંજૂર રિવ્યુ">Ratings &amp; photos shared by verified buyers after Admin moderation</p>
            </div>
            <?php if ($cust_logged_in && !empty($cust_purchased_products)): ?>
                <button type="button" onclick="document.getElementById('reviewModal').classList.remove('hidden')" class="gold-btn px-5 py-2.5 text-xs">
                    <i class="fa-solid fa-star mr-1.5"></i><span class="lang-el" data-en="Write Verified Review" data-gu="રિવ્યુ લખો">Write Verified Review</span>
                </button>
            <?php elseif (!$cust_logged_in): ?>
                <a href="<?= e(app_url('customer/login.php')); ?>" data-lang-link class="px-4 py-2.5 rounded-xl bg-onyx-850 border border-gold-500/35 text-gold-300 text-xs font-bold lang-el" data-en="Login to Review &amp; Like" data-gu="રિવ્યુ અને લાઈક માટે લોગિન કરો">Login to Review &amp; Like</a>
            <?php endif; ?>
        </div>

        <?php if (empty($approved_reviews)): ?>
            <p class="text-xs text-stone-400 lang-el" data-en="No approved customer reviews yet." data-gu="હજુ સુધી કોઈ મંજૂર થયેલ રિવ્યુ નથી.">No approved customer reviews yet.</p>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php foreach ($approved_reviews as $rev): ?>
                <div class="p-4 rounded-2xl bg-onyx-900 border border-stone-800 space-y-2.5 text-xs flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between"><strong class="text-white"><?= e($rev['customer_name']); ?></strong><span class="text-gold-400 font-bold"><?= str_repeat('★', intval($rev['rating'])); ?></span></div>
                        <div class="text-[11px] text-gold-300 font-semibold lang-el" data-en="<?= e($rev['name_en'] ?? 'Mango Product'); ?>" data-gu="<?= e($rev['name_gu'] ?? $rev['name_en'] ?? 'કેરી'); ?>"><?= e($rev['name_en'] ?? 'Mango Product'); ?></div>
                        <p class="text-stone-300 leading-relaxed"><?= e($rev['review_text']); ?></p>
                        <?php if (!empty($rev['photo_url'])): ?><img src="<?= e(app_url($rev['photo_url'])); ?>" alt="Review Photo" class="w-full h-36 object-cover rounded-xl border border-stone-800"><?php endif; ?>
                    </div>
                    <div class="flex justify-between items-center text-[11px] text-stone-400 pt-2 border-t border-stone-800/70">
                        <button type="button" onclick="window.RKM.toggleReviewLike(<?= intval($rev['id']); ?>, this.querySelector('span'))" class="hover:text-gold-400 flex items-center gap-1 font-bold">
                            <i class="fa-solid fa-thumbs-up"></i> <span class="num-fmt" data-num="<?= intval($rev['likes_count'] ?? 0); ?>"><?= intval($rev['likes_count'] ?? 0); ?></span>
                        </button>
                        <span class="num-fmt text-[10px]" data-num="<?= e(date('d M Y', strtotime($rev['created_at']))); ?>"><?= e(date('d M Y', strtotime($rev['created_at']))); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- 8. FAQ, CONTACT FORM & GOOGLE MAP -->
    <section id="contact-help" class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div id="faq" class="lg:col-span-5 glass-card rounded-3xl p-6 space-y-4">
            <h2 class="text-xl font-black text-white lang-el" data-en="Help Center &amp; FAQs" data-gu="મદદ કેન્દ્ર અને પ્રશ્નોત્તરી">Help Center &amp; FAQs</h2>
            <div class="space-y-3 text-xs">
                <?php if (empty($faqs)): ?>
                    <p class="text-stone-400">FAQs coming soon.</p>
                <?php else: foreach ($faqs as $idx => $fq): ?>
                <details <?= $idx === 0 ? 'open' : ''; ?> class="p-3.5 rounded-2xl bg-onyx-900 border border-stone-800 space-y-2">
                    <summary class="font-bold text-gold-300 cursor-pointer lang-el" data-en="<?= e($fq['question_en']); ?>" data-gu="<?= e($fq['question_gu']); ?>"><?= e($fq['question_en']); ?></summary>
                    <p class="text-stone-400 mt-2 lang-el" data-en="<?= e($fq['answer_en']); ?>" data-gu="<?= e($fq['answer_gu']); ?>"><?= e($fq['answer_en']); ?></p>
                    <?php if (!empty($fq['image_url'])): ?>
                        <img src="<?= e(resolve_media_url($fq['image_url'], 'banner')); ?>" alt="FAQ visual" class="w-full h-36 object-cover rounded-xl border border-stone-700 mt-2">
                    <?php endif; ?>
                </details>
                <?php endforeach; endif; ?>
            </div>
            <div class="rounded-2xl overflow-hidden border border-gold-500/30">
                <iframe title="Raj Krupa Farm House Location" src="https://maps.google.com/maps?q=21.1058808%2C70.6292464&z=15&output=embed" class="w-full h-64 sm:h-80 border-0 bg-onyx-900" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                <div class="flex flex-wrap items-center justify-between gap-3 p-3 bg-onyx-900 text-xs">
                    <span class="text-stone-300">Raj Krupa Farm House</span>
                    <a href="https://google.com/maps/place/Raj+krupa+farm+house+%F0%9F%8F%A1/@21.1058811,70.6223732,15z/data=!4m6!3m5!1s0x3be2b9007374db45:0x6410ecb073f57a7c!8m2!3d21.1058808!4d70.6292464!16s%2Fg%2F11z7f9m___?entry=ttu&amp;g_ep=EgoyMDI2MTIwNy4wIKXMDSoASAFQAw%3D%3D" target="_blank" rel="noopener noreferrer" class="text-gold-300 hover:underline font-bold">Open directions in Google Maps</a>
                </div>
            </div>
        </div>

        <div class="lg:col-span-7 glass-card rounded-3xl p-6 sm:p-8 space-y-4">
            <h2 class="text-xl font-black text-white lang-el" data-en="Contact Orchard Support" data-gu="અમારો સંપર્ક કરો">Contact Orchard Support</h2>
            <p class="text-xs text-stone-400 lang-el" data-en="Questions about bulk corporate gifting, wedding orders, or shipment tracking? Write to us!" data-gu="બલ્ક ઓર્ડર કે ડિલિવરી અંગે કોઈ પ્રશ્ન હોય તો અહીં મેસેજ મોકલો.">Questions about bulk corporate gifting, wedding orders, or shipment tracking? Write to us!</p>
            <form onsubmit="submitContactForm(event)" class="space-y-3 text-xs">
                <?= csrf_field(); ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="text" name="name" required value="<?= e($cust_profile['name'] ?? ''); ?>" data-ph-en="Your Full Name *" data-ph-gu="તમારું પૂરું નામ *" placeholder="Your Full Name *" class="rkm-input px-4 py-3">
                    <input type="tel" name="phone" required maxlength="10" value="<?= e($cust_profile['phone'] ?? ''); ?>" data-ph-en="10-Digit Mobile *" data-ph-gu="૧૦ અંકનો મોબાઈલ *" placeholder="10-Digit Mobile *" class="rkm-input px-4 py-3">
                </div>
                <input type="email" name="email" value="<?= e($cust_profile['email'] ?? ''); ?>" data-ph-en="Email Address" data-ph-gu="ઈમેઈલ સરનામું" placeholder="Email Address" class="rkm-input w-full px-4 py-3">
                <input type="text" name="subject" data-ph-en="Subject (e.g. Bulk Order / Support)" data-ph-gu="વિષય" placeholder="Subject (e.g. Bulk Order / Support)" class="rkm-input w-full px-4 py-3">
                <textarea name="message" rows="3" required data-ph-en="Write your message *" data-ph-gu="તમારો સંદેશ લખો *" placeholder="Write your message *" class="rkm-input w-full px-4 py-3"></textarea>
                <div id="contactFormStatus" class="hidden"></div>
                <button type="submit" class="gold-btn px-7 py-3 text-xs lang-el" data-en="Send Inquiry" data-gu="સંદેશ મોકલો">Send Inquiry</button>
            </form>
        </div>
    </section>

</main>

<!-- PRODUCT QUICK VIEW & IMAGE ZOOM MODAL -->
<div id="productDetailModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-sm">
    <div class="glass-card rounded-3xl max-w-2xl w-full p-6 space-y-4">
        <div class="flex justify-between items-center border-b border-stone-800 pb-3">
            <h3 id="pdTitle" class="text-lg font-black text-white">-</h3>
            <button type="button" onclick="document.getElementById('productDetailModal').classList.add('hidden')" class="text-stone-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="space-y-3">
                <div class="overflow-hidden rounded-2xl border border-gold-500/35 bg-onyx-900">
                    <img id="pdMainImg" src="" alt="Zoom View" onclick="this.classList.toggle('scale-150')" class="w-full h-64 object-cover cursor-zoom-in transition-transform duration-300">
                </div>
                <div id="pdThumbs" class="flex gap-2 overflow-x-auto"></div>
            </div>
            <div class="space-y-3 text-xs flex flex-col justify-between">
                <div class="space-y-2">
                    <div id="pdWeight" class="inline-block px-3 py-1 rounded-full bg-gold-500/15 text-gold-300 font-bold">-</div>
                    <div id="pdPrice" class="text-2xl font-black text-gold-400">₹0</div>
                    <div id="pdStock" class="font-bold text-emerald-400">-</div>
                    <p id="pdDesc" class="text-stone-300 leading-relaxed">-</p>
                </div>
                <div class="space-y-2">
                    <button type="button" id="pdAddBtn" class="gold-btn w-full py-3.5 text-xs lang-el" data-en="Add to Basket" data-gu="બાસ્કેટમાં ઉમેરો">Add to Basket</button>
                    <div class="flex gap-2">
                        <a id="pdFullLink" href="product.php" data-lang-link class="flex-1 py-2.5 text-center rounded-xl bg-onyx-850 border border-stone-700 text-stone-200 hover:border-gold-500 font-bold lang-el" data-en="Reviews &amp; Full Page" data-gu="રિવ્યુ અને પૂરી માહિતી">Reviews &amp; Full Page</a>
                        <button type="button" id="pdShareBtn" class="px-4 py-2.5 rounded-xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-300 font-bold lang-el" data-en="Share" data-gu="શેર કરો"><i class="fa-solid fa-share-nodes mr-1"></i>Share</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- CART DRAWER -->
<div id="cartDrawer" class="hidden fixed inset-0 z-50">
    <div onclick="window.RKM.toggleCartDrawer(false)" class="fixed inset-0 bg-black/75 backdrop-blur-sm"></div>
    <div class="fixed inset-y-0 right-0 w-full max-w-md bg-onyx-950 border-l border-gold-500/30 p-5 flex flex-col z-10">
        <div class="flex items-center justify-between pb-4 border-b border-stone-800">
            <h3 class="text-lg font-black text-white lang-el" data-en="Your Mango Basket" data-gu="તમારું કેરી બાસ્કેટ">Your Mango Basket</h3>
            <button type="button" onclick="window.RKM.toggleCartDrawer(false)" class="w-9 h-9 rounded-xl bg-onyx-850 text-stone-300 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div id="cartItemsContainer" class="flex-1 overflow-y-auto py-4 space-y-3"></div>
        <div class="border-t border-stone-800 pt-4 space-y-2.5 text-xs">
            <div class="flex gap-2">
                <input type="text" id="cartCouponInput" data-ph-en="Coupon code (e.g. GIRKESAR100)" data-ph-gu="કૂપન કોડ (દા.ત. GIRKESAR100)" placeholder="Coupon code (e.g. GIRKESAR100)" class="rkm-input flex-1 px-3 py-2 font-mono uppercase">
                <button type="button" onclick="window.RKM.applyCouponCode()" class="px-3.5 py-2 rounded-xl bg-onyx-850 border border-gold-500/40 text-gold-300 font-bold shrink-0 lang-el" data-en="Apply" data-gu="લાગુ કરો">Apply</button>
            </div>
            <div id="couponMsgBox" class="hidden"></div>
            <div class="flex justify-between text-stone-400"><span class="lang-el" data-en="Subtotal" data-gu="કુલ કિંમત">Subtotal</span><strong id="cartSubtotal" class="text-white">₹0</strong></div>
            <div id="cartDiscountRow" class="hidden flex justify-between text-emerald-400"><span class="lang-el" data-en="Coupon Discount" data-gu="કૂપન વળતર">Coupon Discount</span><strong id="cartDiscountAmount">-₹0</strong></div>
            <div id="cartGstRow" class="hidden flex justify-between text-stone-400"><span class="lang-el" data-en="GST" data-gu="GST">GST</span><strong id="cartGstAmount" class="text-white">₹0</strong></div>
            <div class="flex justify-between text-stone-400"><span class="lang-el" data-en="Delivery Charge" data-gu="ડિલિવરી ચાર્જ">Delivery Charge</span><strong id="cartDeliveryFee" class="text-emerald-400">FREE</strong></div>
            <div class="flex justify-between text-sm font-black text-white pt-2 border-t border-stone-800"><span class="lang-el" data-en="Grand Total" data-gu="કુલ રકમ">Grand Total</span><strong id="cartGrandTotal" class="text-gold-400">₹0</strong></div>
            <div class="flex gap-2 mt-2">
                <a href="<?= e(app_url('cart.php')); ?>" data-lang-link class="px-4 py-3.5 rounded-xl bg-onyx-850 border border-gold-500/40 text-gold-300 font-bold text-xs text-center lang-el shrink-0" data-en="Cart Page" data-gu="કાર્ટ પેજ">Cart Page</a>
                <button type="button" onclick="window.RKM.toggleCartDrawer(false); window.RKM.toggleCheckoutModal(true);" class="gold-btn flex-1 py-3.5 text-xs">
                    <span class="lang-el" data-en="Proceed to Checkout" data-gu="ચેકઆઉટ પર જાઓ">Proceed to Checkout</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- 3-STEP CHECKOUT MODAL -->
<div id="checkoutModal" class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="min-h-screen px-4 py-8 flex items-center justify-center">
        <div onclick="window.RKM.toggleCheckoutModal(false)" class="fixed inset-0 bg-black/80 backdrop-blur-sm"></div>
        <div class="relative glass-card rounded-3xl max-w-lg w-full p-6 z-10 space-y-5">
            <div class="flex items-center justify-between border-b border-stone-800 pb-3">
                <h3 class="text-base font-black text-white lang-el" data-en="Secure Farm Checkout" data-gu="સુરક્ષિત ફાર્મ ચેકઆઉટ">Secure Farm Checkout</h3>
                <button type="button" onclick="window.RKM.toggleCheckoutModal(false)" class="text-stone-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="flex items-center gap-2">
                <span id="stepPill1" class="px-3 py-1 rounded-full text-[11px] font-bold bg-gold-500 text-onyx-950 lang-el" data-en="1. Address" data-gu="૧. સરનામું">1. Address</span>
                <span id="stepPill2" class="px-3 py-1 rounded-full text-[11px] font-bold bg-onyx-800 text-stone-400 lang-el" data-en="2. SMS OTP" data-gu="૨. SMS OTP">2. SMS OTP</span>
                <span id="stepPill3" class="px-3 py-1 rounded-full text-[11px] font-bold bg-onyx-800 text-stone-400 lang-el" data-en="3. UPI QR Pay" data-gu="૩. UPI QR પેમેન્ટ">3. UPI QR Pay</span>
            </div>

            <div id="checkoutStep1" class="space-y-3 text-xs">
                <input type="text" id="custName" required value="<?= e($cust_profile['name'] ?? current_customer_name()); ?>" data-ph-en="Full Customer Name *" data-ph-gu="ગ્રાહકનું પૂરું નામ *" placeholder="Full Customer Name *" class="rkm-input w-full px-4 py-3">
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" id="custCity" required value="<?= e($cust_profile['city'] ?? ''); ?>" data-ph-en="City *" data-ph-gu="શહેર *" placeholder="City *" class="rkm-input px-4 py-3">
                    <input type="text" id="custPincode" required maxlength="6" value="<?= e($cust_profile['pincode'] ?? ''); ?>" data-ph-en="PIN Code *" data-ph-gu="પિન કોડ *" placeholder="PIN Code *" class="rkm-input px-4 py-3">
                </div>
                <div id="checkoutDeliveryStatus" class="hidden"></div>
                <textarea id="custAddress" rows="2" required data-ph-en="Full Delivery Address *" data-ph-gu="સંપૂર્ણ ડિલિવરી સરનામું *" placeholder="Full Delivery Address *" class="rkm-input w-full px-4 py-3"><?= e($cust_profile['address'] ?? ''); ?></textarea>
                <input type="email" id="custEmail" value="<?= e($cust_profile['email'] ?? ''); ?>" data-ph-en="Email (Optional)" data-ph-gu="ઈમેઈલ (વૈકલ્પિક)" placeholder="Email (Optional)" class="rkm-input w-full px-4 py-3">
                <button type="button" onclick="window.RKM.continueToOtp()" class="gold-btn w-full py-3 text-xs">
                    <span class="lang-el" data-en="Next: Verify Mobile SMS OTP" data-gu="આગળ: મોબાઈલ OTP ચકાસો">Next: Verify Mobile SMS OTP</span>
                </button>
            </div>

            <div id="checkoutStep2" class="hidden space-y-3 text-xs">
                <label class="block font-bold text-stone-300 lang-el" data-en="Your Registered Mobile Number" data-gu="તમારો રજીસ્ટર્ડ મોબાઈલ નંબર">Your Registered Mobile Number</label>
                <div class="flex gap-2">
                    <input type="tel" id="custPhone" maxlength="10" readonly value="<?= e(current_customer_phone()); ?>" class="rkm-input flex-1 px-4 py-3 opacity-85">
                    <button type="button" onclick="window.RKM.sendCheckoutOtp()" class="gold-btn px-4 py-3 text-xs shrink-0 lang-el" data-en="Send OTP" data-gu="OTP મોકલો">Send OTP</button>
                </div>
                <div id="otpStatusBox" class="hidden"></div>
                <div id="otpVerifyRow" class="hidden space-y-2">
                    <input type="text" id="custOtpInput" maxlength="6" data-ph-en="Enter 6-Digit SMS OTP" data-ph-gu="૬ અંકનો OTP દાખલ કરો" placeholder="Enter 6-Digit SMS OTP" class="rkm-input w-full px-4 py-3 text-center tracking-widest text-base font-mono">
                    <button type="button" onclick="window.RKM.verifyCheckoutOtp()" class="gold-btn w-full py-3 text-xs lang-el" data-en="Verify OTP &amp; Continue" data-gu="OTP ચકાસી આગળ વધો">Verify OTP &amp; Continue</button>
                </div>
            </div>

            <div id="checkoutStep3" class="hidden space-y-4 text-xs">
                <div class="grid grid-cols-2 gap-2.5">
                    <label class="p-3 rounded-2xl bg-onyx-900 border border-gold-500/40 flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="payment_mode" value="UPI_QR" checked onchange="document.getElementById('upiQrBox').classList.remove('hidden');">
                        <span class="font-bold text-white lang-el" data-en="UPI QR Pay" data-gu="UPI QR પેમેન્ટ">UPI QR Pay</span>
                    </label>
                    <label class="p-3 rounded-2xl bg-onyx-900 border border-stone-700 flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="payment_mode" value="COD" onchange="document.getElementById('upiQrBox').classList.add('hidden');">
                        <span class="font-bold text-white lang-el" data-en="Cash on Delivery" data-gu="કેશ ઓન ડિલિવરી">Cash on Delivery</span>
                    </label>
                </div>

                <div id="upiQrBox" class="p-4 rounded-2xl bg-onyx-900 border border-gold-500/30 space-y-3 text-center">
                    <div class="text-xs font-bold text-gold-300">
                        <span class="lang-el" data-en="Scan &amp; Pay Total:" data-gu="સ્કેન કરીને પૂરી રકમ ચૂકવો:">Scan &amp; Pay Total:</span>
                        <strong id="qrAmountLabel" class="text-white ml-1">₹0</strong>
                    </div>
                    <div id="qrReceiverLabel" class="text-[11px] font-bold text-emerald-300">Raj Krupa Mango Farm</div>
                    <div id="dynamicQrCanvas" class="inline-block p-2.5 bg-white rounded-2xl"></div>
                    <div class="flex justify-center flex-wrap gap-2 text-[10px] font-bold">
                        <span class="px-2.5 py-1 rounded-lg bg-onyx-850 border border-stone-700 text-stone-200"><i class="fa-brands fa-google-pay text-emerald-400 mr-1"></i>Google Pay</span>
                        <span class="px-2.5 py-1 rounded-lg bg-onyx-850 border border-stone-700 text-stone-200"><i class="fa-solid fa-mobile-retro text-purple-400 mr-1"></i>PhonePe</span>
                        <span class="px-2.5 py-1 rounded-lg bg-onyx-850 border border-stone-700 text-stone-200"><i class="fa-solid fa-wallet text-sky-400 mr-1"></i>Paytm</span>
                    </div>
                    <div class="text-[11px] text-stone-400">
                        <span class="lang-el" data-en="Phone:" data-gu="ફોન:">Phone:</span> <strong class="text-white num-fmt" data-num="9904200283">9904200283</strong>
                    </div>
                    <div>
                        <a id="upiAppPayBtn" href="#" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs">
                            <i class="fa-solid fa-mobile-screen-button"></i><span class="lang-el" data-en="Open UPI App" data-gu="UPI એપ ખોલો">Open UPI App</span>
                        </a>
                    </div>
                    <div class="space-y-2 text-left pt-2 border-t border-stone-800">
                        <label class="block text-[11px] font-bold text-stone-300 lang-el" data-en="Payment Screenshot (Optional)" data-gu="પેમેન્ટ સ્ક્રીનશોટ (વૈકલ્પિક)">Payment Screenshot (Optional)</label>
                        <input type="file" id="upiProofFile" accept="image/jpeg,image/png,image/webp" class="block w-full text-[11px] text-stone-400">
                        <div class="flex gap-2">
                            <input type="text" id="upiUtrInput" maxlength="22" data-ph-en="Enter UPI Reference *" data-ph-gu="UPI રેફરન્સ દાખલ કરો *" placeholder="Enter UPI Reference *" class="rkm-input flex-1 px-3 py-2.5">
                            <button type="button" onclick="window.RKM.submitUtrRef()" class="px-4 py-2.5 rounded-xl bg-gold-500 text-onyx-950 font-black text-xs shrink-0 lang-el" data-en="Submit UTR" data-gu="UTR મોકલો">Submit UTR</button>
                        </div>
                        <div id="utrStatusBox" class="hidden"></div>
                    </div>
                </div>

                <button type="button" id="placeOrderBtn" onclick="window.RKM.submitOrder()" class="gold-btn w-full py-3.5 text-sm">
                    <span class="lang-el" data-en="Submit Order" data-gu="ઓર્ડર સબમિટ કરો">Submit Order</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- REVIEW MODAL (Verified Customers Only) -->
<?php if ($cust_logged_in && !empty($cust_purchased_products)): ?>
<div id="reviewModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
    <div class="glass-card rounded-3xl max-w-md w-full p-6 space-y-4 text-xs">
        <div class="flex justify-between items-center border-b border-stone-800 pb-3">
            <h3 class="text-base font-black text-white lang-el" data-en="Submit Verified Review" data-gu="ખરીદીનો રિવ્યુ આપો">Submit Verified Review</h3>
            <button type="button" onclick="document.getElementById('reviewModal').classList.add('hidden')" class="text-stone-400"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="reviewSubmitForm" class="space-y-3" onsubmit="submitCustomerReview(event)">
            <?= csrf_field(); ?>
            <select name="product_id" required class="rkm-input w-full px-3.5 py-2.5">
                <?php foreach ($cust_purchased_products as $ppid => $ppname): ?>
                    <option value="<?= intval($ppid); ?>"><?= e($ppname); ?></option>
                <?php endforeach; ?>
            </select>
            <select name="rating" class="rkm-input w-full px-3.5 py-2.5">
                <option value="5">5 Stars - Excellent</option>
                <option value="4">4 Stars - Very Good</option>
                <option value="3">3 Stars - Good</option>
                <option value="2">2 Stars - Fair</option>
                <option value="1">1 Star - Poor</option>
            </select>
            <textarea name="review_text" rows="3" required data-ph-en="Share your mango taste &amp; delivery experience..." data-ph-gu="તમારો અનુભવ લખો..." placeholder="Share your mango taste &amp; delivery experience..." class="rkm-input w-full px-3.5 py-2.5"></textarea>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="block w-full text-[11px] text-stone-400">
            <div id="revSubmitStatus" class="hidden"></div>
            <button type="submit" class="gold-btn w-full py-3 text-xs lang-el" data-en="Submit Review for Approval" data-gu="મંજૂરી માટે રિવ્યુ મોકલો">Submit Review for Approval</button>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ORDER SUCCESS MODAL -->
<div id="orderSuccessModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-sm">
    <div class="glass-card rounded-3xl max-w-md w-full p-6 text-center space-y-4">
        <div class="w-16 h-16 rounded-2xl bg-emerald-500/20 border border-emerald-500/40 text-emerald-400 flex items-center justify-center mx-auto text-3xl"><i class="fa-solid fa-circle-check"></i></div>
        <h3 class="text-xl font-black text-white lang-el" data-en="Order Submitted!" data-gu="ઓર્ડર નોંધાઈ ગયો!">Order Submitted!</h3>
        <div class="p-4 rounded-2xl bg-onyx-900 border border-stone-800 text-xs space-y-2 text-left">
            <div class="flex justify-between"><span class="text-stone-400 lang-el" data-en="Invoice No:" data-gu="બિલ નંબર:">Invoice No:</span><strong id="succInvoice" class="text-gold-400 font-mono">-</strong></div>
            <div class="flex justify-between"><span class="text-stone-400 lang-el" data-en="Tracking ID:" data-gu="ટ્રેકિંગ આઈડી:">Tracking ID:</span><strong id="succTrackId" class="text-emerald-400 font-mono">-</strong></div>
            <div class="flex justify-between"><span class="text-stone-400 lang-el" data-en="Total Amount:" data-gu="કુલ રકમ:">Total Amount:</span><strong id="succTotal" class="text-white">-</strong></div>
        </div>
        <div class="space-y-2">
            <a id="succTrackBtn" href="track.php" class="gold-btn w-full py-3 text-xs flex items-center justify-center gap-2"><i class="fa-solid fa-truck-fast"></i><span class="lang-el" data-en="Track Live Order" data-gu="ઓર્ડર ટ્રેક કરો">Track Live Order</span></a>
            <a id="succInvoiceBtn" href="#" target="_blank" class="w-full py-3 rounded-xl bg-onyx-850 border border-gold-500/35 text-white font-bold text-xs flex items-center justify-center gap-2"><i class="fa-solid fa-file-invoice"></i><span class="lang-el" data-en="Download PDF Invoice" data-gu="PDF બિલ ડાઉનલોડ કરો">Download PDF Invoice</span></a>
            <a id="succWaBtn" href="#" target="_blank" class="w-full py-3 rounded-xl bg-emerald-600 text-white font-bold text-xs flex items-center justify-center gap-2"><i class="fa-brands fa-whatsapp"></i><span class="lang-el" data-en="Send Receipt on WhatsApp" data-gu="વોટ્સએપ પર રસીદ મોકલો">Send Receipt on WhatsApp</span></a>
            <button type="button" onclick="document.getElementById('orderSuccessModal').classList.add('hidden')" class="text-xs text-stone-400 hover:text-white pt-1 lang-el" data-en="Close" data-gu="બંધ કરો">Close</button>
        </div>
    </div>
</div>

<script>
async function submitCustomerReview(e) {
    e.preventDefault();
    const form = document.getElementById('reviewSubmitForm');
    const box = document.getElementById('revSubmitStatus');
    box.classList.remove('hidden');
    const res = await fetch('api/reviews.php', { method: 'POST', body: new FormData(form) });
    const data = await res.json();
    const lang = window.RKM.getLang();
    box.className = data.success ? 'p-3 rounded-xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200' : 'p-3 rounded-xl bg-red-950/70 border border-red-500/40 text-red-200';
    box.textContent = lang === 'gu' ? data.message_gu : data.message_en;
    if (data.success) form.reset();
}

async function submitContactForm(e) {
    e.preventDefault();
    const box = document.getElementById('contactFormStatus');
    box.classList.remove('hidden');
    const res = await fetch('api/contact_submit.php', { method: 'POST', body: new FormData(e.target) });
    const data = await res.json();
    const lang = window.RKM.getLang();
    box.className = data.success ? 'p-3 rounded-xl bg-emerald-950/70 border border-emerald-500/40 text-emerald-200 text-xs' : 'p-3 rounded-xl bg-red-950/70 border border-red-500/40 text-red-200 text-xs';
    box.textContent = lang === 'gu' ? data.message_gu : data.message_en;
    if (data.success) e.target.reset();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
