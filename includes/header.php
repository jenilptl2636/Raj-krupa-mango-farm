<?php
/**
 * includes/header.php
 * Gir Forest Luxury Theme Header with Moving Offer Headlines Ticker & Login-Gated Profile Actions.
 * SECURITY: Public header contains ZERO Admin Login links. Separate Mobile App portal is linked cleanly.
 */
if (!function_exists('get_all_settings')) {
    require_once __DIR__ . '/../config/app.php';
}
$conn = get_db_connection();
$site_settings = get_all_settings($conn);
$site_logo = resolve_media_url($site_settings['logo_url'] ?? '', 'logo');
$site_phone = preg_replace('/\D/', '', (string)($site_settings['phone'] ?? '9904200283'));
$site_wa = preg_replace('/\D/', '', (string)($site_settings['whatsapp'] ?? '9904200283'));
$site_email = $site_settings['email'] ?? 'rajkrupamangofarm@gmail.com';
$site_upi = trim((string)($site_settings['upi_id'] ?? 'jenilpatel9089@oksbi'));
if ($site_upi === '') $site_upi = 'jenilpatel9089@oksbi';
$gst_enabled = ($site_settings['gst_enabled'] ?? '0') === '1';
$gst_rate = $gst_enabled ? max(0, floatval($site_settings['gst_rate'] ?? 0)) : 0;

$marquee_en = trim((string)($site_settings['marquee_en'] ?? 'Festival Offer Live! Save ₹100 with Code GIRKESAR100 • Today\'s Fresh Harvest Batch Ready • Free Delivery on Selected Gujarat PINs • New Kesar Pulp Arrivals!'));
$marquee_gu = trim((string)($site_settings['marquee_gu'] ?? 'તહેવાર સ્પેશિયલ ઓફર! કોડ GIRKESAR100 પર ₹૧૦૦ બચત • આજનો તાજો પાક તૈયાર • પસંદગીના શહેરોમાં મફત ડિલિવરી • તાજો કેસર રસ ઉપલબ્ધ!'));

$page_title_en = $page_title_en ?? 'Raj Krupa Mango Farm | Authentic Gir Forest Kesar Mangoes';
$page_desc_en = $page_desc_en ?? 'Order 100% natural, carbide-free Talala Gir Kesar mangoes directly from Raj Krupa Mango Farm in Jashapur (Gir), Gujarat. Grass-ripened harvest boxes, secure UPI & live tracking.';
$page_keywords = $page_keywords ?? 'Gir Kesar Mango, Talala Mango Farm, Raj Krupa Mango Farm, Natural Kesar Mango Online, Carbide Free Mango Gujarat';
$ga_id = trim((string)($site_settings['ga_measurement_id'] ?? ''));
$gsc_token = trim((string)($site_settings['gsc_verification'] ?? ''));
$active_nav = $active_nav ?? 'home';
$cust_logged_in = is_customer_logged_in();

$unread_notifs = 0;
if ($cust_logged_in && $conn) {
    $cphone = current_customer_phone();
    $nq = $conn->prepare("SELECT COUNT(*) AS cnt FROM `notifications` WHERE ((`target_role` = 'all_customers') OR (`target_role` = 'customer' AND `target_phone` = ?)) AND `is_read` = 0");
    if ($nq) {
        $nq->bind_param('s', $cphone);
        $nq->execute();
        $nr = $nq->get_result()->fetch_assoc();
        $unread_notifs = intval($nr['cnt'] ?? 0);
        $nq->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title_en); ?></title>
    <meta name="description" content="<?= e($page_desc_en); ?>">
    <meta name="keywords" content="<?= e($page_keywords); ?>">
    <meta name="robots" content="index, follow">
    <?php if ($gsc_token !== ''): ?><meta name="google-site-verification" content="<?= e($gsc_token); ?>"><?php endif; ?>
    <link rel="icon" href="<?= e($site_logo); ?>" type="image/png">

    <!-- Open Graph & Twitter Card SEO -->
    <meta property="og:title" content="<?= e($page_title_en); ?>">
    <meta property="og:description" content="<?= e($page_desc_en); ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="<?= e($site_logo); ?>">
    <meta property="og:site_name" content="Raj Krupa Mango Farm">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($page_title_en); ?>">
    <meta name="twitter:description" content="<?= e($page_desc_en); ?>">

    <script type="application/ld+json">
    <?= json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'LocalBusiness',
        'name' => 'Raj Krupa Mango Farm',
        'description' => $page_desc_en,
        'telephone' => '+91-' . $site_phone,
        'email' => $site_email,
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => 'Jashapur (Gir), Talala',
            'addressLocality' => 'Gir Somnath',
            'addressRegion' => 'Gujarat',
            'postalCode' => '362150',
            'addressCountry' => 'IN'
        ]
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>
    </script>
    <?php if ($ga_id !== '' && preg_match('/^[A-Z0-9\-]+$/i', $ga_id)): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($ga_id); ?>"></script>
    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',<?= json_encode($ga_id); ?>);</script>
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&family=Noto+Sans+Gujarati:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        gold: { 300: '#FCD34D', 400: '#FFD54F', 500: '#F5A000', 600: '#D97706', 700: '#B45309' },
                        onyx: { 700: '#163524', 800: '#0F2A1B', 850: '#0A2216', 900: '#071B11', 950: '#04120B' }
                    },
                    fontFamily: { sans: ['Poppins', 'Noto Sans Gujarati', 'sans-serif'] }
                }
            }
        };
        window.RKM_UPI_ID = <?= json_encode($site_upi); ?>;
        window.RKM_UPI_RECEIVER = 'Raj Krupa Mango Farm';
        window.RKM_PHONE = <?= json_encode($site_phone); ?>;
        window.RKM_GST_RATE = <?= json_encode($gst_rate); ?>;
        window.RKM_DELIVERY_CHARGE = 0;
        window.RKM_CUST_LOGGED_IN = <?= $cust_logged_in ? 'true' : 'false'; ?>;
        window.RKM_CUST_PHONE = <?= json_encode($cust_logged_in ? current_customer_phone() : ''); ?>;
        window.RKM_CUST_NAME = <?= json_encode($cust_logged_in ? current_customer_name() : ''); ?>;
        window.RKM_LOGIN_URL = <?= json_encode(app_url('customer/login.php')); ?>;
        window.RKM_BASE_URL = <?= json_encode(BASE_URL); ?>;
        window.RKM_CSRF_TOKEN = <?= json_encode(generate_csrf_token()); ?>;
    </script>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')); ?>">
</head>
<body class="rkm-dark min-h-screen flex flex-col">

<!-- TOP MOVING OFFER HEADLINES BAR -->
<div class="bg-gradient-to-r from-emerald-950 via-amber-950/70 to-emerald-950 border-b border-gold-500/30 py-1.5 text-[11px] font-bold text-gold-300">
    <div class="rkm-marquee-wrap max-w-full">
        <div class="rkm-marquee-track">
            <span class="lang-el mr-12" data-en="<?= e($marquee_en); ?>" data-gu="<?= e($marquee_gu); ?>"><?= e($marquee_en); ?></span>
        </div>
    </div>
</div>

<header class="glass-nav sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-2">
        <a href="<?= e(app_url('index.php')); ?>" data-lang-link class="flex items-center gap-2.5 min-w-0">
            <img src="<?= e($site_logo); ?>" alt="Raj Krupa Mango Farm"
                 class="h-10 w-10 sm:h-11 sm:w-11 rounded-2xl object-contain bg-onyx-900 border border-gold-500/40 p-1 shrink-0"
                 onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/gir-lion-crest.svg')); ?>';">
            <div class="min-w-0">
                <div class="text-sm sm:text-base font-black text-white truncate lang-el" data-en="Raj Krupa Mango Farm" data-gu="રાજ કૃપા મેંગો ફાર્મ">Raj Krupa Mango Farm</div>
                <div class="text-[10px] font-bold text-gold-400 tracking-wider uppercase truncate lang-el" data-en="Gir Forest Heritage &bull; Kesar Orchard" data-gu="ગીર જંગલની વિરાસત &bull; અસલ કેસર કેરી">Gir Forest Heritage &bull; Kesar Orchard</div>
            </div>
        </a>

        <nav class="hidden xl:flex items-center gap-3.5 text-xs font-semibold text-stone-200">
            <a href="<?= $active_nav === 'home' ? '#top' : e(app_url('index.php')); ?>"
               <?php if ($active_nav === 'home'): ?>onclick="window.scrollTo({top:0,behavior:'smooth'}); return false;"<?php else: ?>data-lang-link<?php endif; ?>
               class="hover:text-gold-400 transition lang-el <?= $active_nav === 'home' ? 'text-gold-400 font-bold' : ''; ?>"
               data-en="Home" data-gu="હોમ">Home</a>
            <a href="<?= e(app_url('index.php#catalog')); ?>" data-lang-link class="hover:text-gold-400 transition lang-el" data-en="Products" data-gu="ઉત્પાદનો">Products</a>
            <a href="<?= e(app_url('index.php#offers')); ?>" data-lang-link class="hover:text-gold-400 transition lang-el" data-en="Offers" data-gu="ઓફર્સ">Offers</a>
            <a href="<?= e(app_url('index.php#reviews')); ?>" data-lang-link class="hover:text-gold-400 transition lang-el" data-en="Reviews" data-gu="રિવ્યુ">Reviews</a>
            <a href="<?= e(app_url('index.php#gallery')); ?>" data-lang-link class="hover:text-gold-400 transition lang-el" data-en="Gallery" data-gu="ગેલેરી">Gallery</a>
            <a href="<?= e(app_url('index.php#about-farm')); ?>" data-lang-link class="hover:text-gold-400 transition lang-el" data-en="About Us" data-gu="અમારા વિશે">About Us</a>
            <a href="<?= e(app_url('index.php#contact-help')); ?>" data-lang-link class="hover:text-gold-400 transition lang-el" data-en="Contact" data-gu="સંપર્ક">Contact</a>
            <a href="<?= e(app_url('track.php')); ?>" data-lang-link class="hover:text-gold-400 transition lang-el <?= $active_nav === 'track' ? 'text-gold-400 font-bold' : ''; ?>" data-en="Track Order" data-gu="ટ્રેક કરો">Track Order</a>
            <a href="<?= e(app_url('help.php')); ?>" data-lang-link class="hover:text-gold-400 transition lang-el <?= $active_nav === 'help' ? 'text-gold-400 font-bold' : ''; ?>" data-en="Help Center" data-gu="મદદ કેન્દ્ર">Help Center</a>
        </nav>

        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
            <?php if ($cust_logged_in): ?>
                <a href="<?= e(app_url('customer/my_orders.php')); ?>" data-lang-link class="relative inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-950/70 border border-gold-500/40 text-gold-300 text-xs font-bold <?= $active_nav === 'my_orders' ? 'ring-1 ring-gold-400' : ''; ?>">
                    <i class="fa-solid fa-user-check text-[11px]"></i>
                    <span class="hidden sm:inline lang-el" data-en="Profile" data-gu="પ્રોફાઇલ">Profile</span>
                    <?php if ($unread_notifs > 0): ?>
                        <span class="px-1.5 py-0.5 rounded-full bg-red-600 text-white text-[9px] font-black num-fmt" data-num="<?= $unread_notifs; ?>"><?= $unread_notifs; ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= e(app_url('customer/logout.php')); ?>" class="hidden sm:inline-block px-2.5 py-1.5 rounded-xl bg-onyx-850 border border-stone-700 text-stone-300 hover:text-red-400 text-xs font-bold lang-el" data-en="Logout" data-gu="લોગઆઉટ">Logout</a>
            <?php else: ?>
                <a href="<?= e(app_url('customer/login.php')); ?>" data-lang-link class="px-3 py-1.5 rounded-xl bg-onyx-850 border border-gold-500/40 text-gold-300 hover:bg-gold-500 hover:text-onyx-950 text-xs font-bold transition lang-el" data-en="Login" data-gu="લોગિન">Login</a>
            <?php endif; ?>

            <button type="button" id="langToggleBtn" onclick="window.RKM.setLanguage(window.RKM.getLang() === 'en' ? 'gu' : 'en')"
                    class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-onyx-850 border border-stone-700 text-stone-200 hover:border-gold-500 text-xs font-bold transition">
                ગુજરાતી
            </button>

            <?php if ($active_nav === 'home'): ?>
                <button type="button" onclick="window.RKM.toggleCartDrawer(true)"
                        class="relative px-3 py-1.5 rounded-xl gold-btn text-xs flex items-center gap-1.5">
                    <i class="fa-solid fa-basket-shopping"></i>
                    <span class="hidden sm:inline lang-el" data-en="Cart" data-gu="કાર્ટ">Cart</span>
                    <span class="cart-count-badge px-1.5 py-0.5 rounded-md bg-onyx-950 text-gold-400 text-[10px] font-black">0</span>
                </button>
            <?php else: ?>
                <a href="<?= e(app_url('cart.php')); ?>" data-lang-link
                   class="relative px-3 py-1.5 rounded-xl gold-btn text-xs flex items-center gap-1.5">
                    <i class="fa-solid fa-basket-shopping"></i>
                    <span class="hidden sm:inline lang-el" data-en="Cart" data-gu="કાર્ટ">Cart</span>
                    <span class="cart-count-badge px-1.5 py-0.5 rounded-md bg-onyx-950 text-gold-400 text-[10px] font-black">0</span>
                </a>
            <?php endif; ?>

            <button type="button" onclick="document.getElementById('mobileNavMenu').classList.toggle('hidden')"
                    class="xl:hidden w-9 h-9 rounded-xl bg-onyx-850 border border-stone-700 text-stone-200 flex items-center justify-center">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>
    </div>

    <!-- Mobile / Tablet Collapsible Menu -->
    <div id="mobileNavMenu" class="hidden xl:hidden border-t border-gold-500/20 bg-onyx-950/95 px-4 py-3 grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs font-semibold text-stone-200">
        <a href="<?= $active_nav === 'home' ? '#top' : e(app_url('index.php')); ?>" onclick="document.getElementById('mobileNavMenu').classList.add('hidden'); <?php if ($active_nav === 'home'): ?>window.scrollTo({top:0,behavior:'smooth'}); return false;<?php endif; ?>" class="p-2 rounded-lg bg-onyx-900 lang-el" data-en="Home" data-gu="હોમ">Home</a>
        <a href="<?= e(app_url('index.php#catalog')); ?>" data-lang-link onclick="document.getElementById('mobileNavMenu').classList.add('hidden')" class="p-2 rounded-lg bg-onyx-900 lang-el" data-en="Products" data-gu="ઉત્પાદનો">Products</a>
        <a href="<?= e(app_url('index.php#offers')); ?>" data-lang-link onclick="document.getElementById('mobileNavMenu').classList.add('hidden')" class="p-2 rounded-lg bg-onyx-900 lang-el" data-en="Offers" data-gu="ઓફર્સ">Offers</a>
        <a href="<?= e(app_url('index.php#reviews')); ?>" data-lang-link onclick="document.getElementById('mobileNavMenu').classList.add('hidden')" class="p-2 rounded-lg bg-onyx-900 lang-el" data-en="Reviews" data-gu="રિવ્યુ">Reviews</a>
        <a href="<?= e(app_url('index.php#gallery')); ?>" data-lang-link onclick="document.getElementById('mobileNavMenu').classList.add('hidden')" class="p-2 rounded-lg bg-onyx-900 lang-el" data-en="Gallery" data-gu="ગેલેરી">Gallery</a>
        <a href="<?= e(app_url('index.php#about-farm')); ?>" data-lang-link onclick="document.getElementById('mobileNavMenu').classList.add('hidden')" class="p-2 rounded-lg bg-onyx-900 lang-el" data-en="About Us" data-gu="અમારા વિશે">About Us</a>
        <a href="<?= e(app_url('index.php#contact-help')); ?>" data-lang-link onclick="document.getElementById('mobileNavMenu').classList.add('hidden')" class="p-2 rounded-lg bg-onyx-900 lang-el" data-en="Contact" data-gu="સંપર્ક">Contact</a>
        <a href="<?= e(app_url('track.php')); ?>" data-lang-link class="p-2 rounded-lg bg-onyx-900 lang-el" data-en="Track Order" data-gu="ટ્રેક કરો">Track Order</a>
        <a href="<?= e(app_url('help.php')); ?>" data-lang-link class="p-2 rounded-lg bg-onyx-900 lang-el" data-en="Help Center" data-gu="મદદ કેન્દ્ર">Help Center</a>
        <a href="<?= e(app_url('cart.php')); ?>" data-lang-link class="p-2 rounded-lg bg-onyx-900 lang-el" data-en="Full Cart" data-gu="સંપૂર્ણ કાર્ટ">Full Cart</a>
        <?php if ($cust_logged_in): ?>
            <a href="<?= e(app_url('customer/my_orders.php')); ?>" data-lang-link class="p-2 rounded-lg bg-onyx-900 text-gold-300 lang-el" data-en="My Profile" data-gu="મારી પ્રોફાઇલ">My Profile</a>
        <?php else: ?>
            <a href="<?= e(app_url('customer/login.php')); ?>" data-lang-link class="p-2 rounded-lg bg-onyx-900 text-gold-300 lang-el" data-en="Login" data-gu="લોગિન">Login</a>
        <?php endif; ?>
    </div>
</header>
