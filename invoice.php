<?php
/**
 * invoice.php
 * Tables used: `orders`, `payments`, `products`, `settings`
 * Enterprise Printable & Downloadable PDF Tax Invoice with:
 * - Company Details, Invoice No, Customer Details, Products, Optional GST Breakdown, Grand Total
 * - Embedded UPI / Verification QR Code
 * - Customer & Admin Download PDF + Print + Send via WhatsApp + Send via Email
 * - Strict EN / GU Isolation
 */
require_once __DIR__ . '/config/app.php';
if (!empty($_SESSION['admin_logged_in']) && (($_SESSION['admin_role'] ?? '') === 'staff')) {
    header('Location: ' . app_url('staff/index.php?as_role=staff'));
    exit();
}
$conn = get_db_connection();

$lookup = trim((string)($_GET['id'] ?? $_GET['invoice'] ?? ''));
$order = null;
$products_map = [];

if ($conn) {
    $pres = mysqli_query($conn, "SELECT `id`, `name_en`, `name_gu`, `weight` FROM `products`");
    if ($pres) {
        while ($pr = mysqli_fetch_assoc($pres)) {
            $products_map[intval($pr['id'])] = $pr;
        }
    }

    if ($lookup !== '') {
        $stmt = $conn->prepare("SELECT * FROM `orders` WHERE (`tracking_id` = ? OR `invoice_no` = ? OR `id` = ?) AND `is_deleted` = 0 LIMIT 1");
        if ($stmt) {
            $lid = intval($lookup);
            $stmt->bind_param('ssi', $lookup, $lookup, $lid);
            $stmt->execute();
            $order = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
        if ($order) {
            if (empty($order['invoice_no'])) {
                $inv_no = 'RK-' . date('Y', strtotime($order['created_at'])) . '-' . str_pad(strval($order['id']), 6, '0', STR_PAD_LEFT);
                $upd = $conn->prepare("UPDATE `orders` SET `invoice_no` = ? WHERE `id` = ?");
                $upd->bind_param('si', $inv_no, $order['id']);
                $upd->execute();
                $upd->close();
                $order['invoice_no'] = $inv_no;
            }
        }
    }
}

$settings = get_all_settings($conn);
$site_logo = resolve_media_url($settings['logo_url'] ?? '', 'logo');
$site_phone = preg_replace('/\D/', '', (string)($settings['phone'] ?? '9904200283'));
$site_wa = preg_replace('/\D/', '', (string)($settings['whatsapp'] ?? '9904200283'));
if (strlen($site_wa) === 10) $site_wa = '91' . $site_wa;
$site_email = trim((string)($settings['email'] ?? ''));
$site_upi = trim((string)($settings['upi_id'] ?? 'jenilpatel9089@oksbi'));
if ($site_upi === '') $site_upi = 'jenilpatel9089@oksbi';
$invoice_upi_uri = '';
if ($order && ($order['payment_method'] ?? '') === 'UPI_QR' && ($order['payment_status'] ?? '') !== 'Verified') {
    $invoice_upi_uri = 'upi://pay?' . http_build_query([
        'pa' => $site_upi,
        'pn' => 'Raj Krupa Mango Farm',
        'am' => number_format(floatval($order['total_amount']), 2, '.', ''),
        'cu' => 'INR',
        'tn' => 'Invoice ' . ($order['invoice_no'] ?? $order['tracking_id'])
    ], '', '&', PHP_QUERY_RFC3986);
}
$site_address = 'Jashapur (Gir), Talala, Gir Somnath, Gujarat - 362150';

$is_customer_actor = is_customer_logged_in();
$is_logged_actor = $is_customer_actor || !empty($_SESSION['admin_logged_in']);
if ($order && $is_customer_actor && hash_equals(current_customer_phone(), (string)$order['customer_phone'])) {
    log_customer_activity('invoice_viewed', 'Customer viewed their invoice.', current_customer_id(), null, [
        'invoice_no' => (string)$order['invoice_no'],
        'tracking_id' => (string)$order['tracking_id']
    ]);
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Invoice <?= $order ? e($order['invoice_no']) : ''; ?> | Raj Krupa Mango Farm</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&family=Noto+Sans+Gujarati:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class', theme: { extend: { colors: { gold: { 400: '#FFD54F', 500: '#F5A000' }, onyx: { 850: '#1C1C1C', 900: '#141414', 950: '#090909' } } } } };
    </script>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')); ?>">
    <style>
        body.rkm-invoice-print {
            background: #f1f1f1;
            color: #242424;
            font-family: Arial, Helvetica, sans-serif;
        }
        .invoice-sheet {
            position: relative;
            overflow: hidden;
            background: #fff !important;
            color: #242424 !important;
            border: 1px solid #e6e1d8 !important;
            border-radius: 12px !important;
            box-shadow: 0 12px 35px rgba(0, 0, 0, .08);
            isolation: isolate;
        }
        .invoice-sheet > * { position: relative; z-index: 1; }
        .invoice-watermark {
            position: absolute !important;
            z-index: 0 !important;
            top: 43%;
            left: 50%;
            width: 230px;
            height: 230px;
            object-fit: contain;
            opacity: .055;
            transform: translate(-50%, -50%);
            pointer-events: none;
        }
        .invoice-accent { color: #d97706 !important; }
        .invoice-subtle { color: #666 !important; }
        .invoice-panel {
            background: #faf9f6 !important;
            border: 1px solid #e8e3d9 !important;
            border-radius: 10px !important;
        }
        .invoice-table { width: 100%; border-collapse: collapse; }
        .invoice-table thead { background: #171717; color: #f4b740; }
        .invoice-table th {
            padding: 11px 10px;
            font-size: 10px;
            letter-spacing: .06em;
            text-align: left;
            white-space: nowrap;
        }
        .invoice-table td {
            padding: 13px 10px;
            border-bottom: 1px solid #ececec;
            vertical-align: top;
        }
        .invoice-table th:last-child, .invoice-table td:last-child { text-align: right; }
        .invoice-total {
            color: #d97706 !important;
            border-top: 2px solid #d97706 !important;
        }
        .invoice-guarantee {
            background: #fff8e8 !important;
            border: 1px solid #f1d89d !important;
            border-left: 4px solid #d97706 !important;
        }
        .invoice-footer { border-top: 1px solid #e5e5e5; }
        .invoice-language-toggle {
            color: #fcd34d !important;
            background: #141414 !important;
            border: 1px solid #d97706 !important;
        }
        @media print {
            @page { size: A4; margin: 12mm; }
            html, body { background: #fff !important; }
            body.rkm-invoice-print { padding: 0 !important; }
            .no-print { display: none !important; }
            .invoice-sheet {
                width: 100% !important;
                max-width: none !important;
                padding: 24px !important;
                border: 1px solid #ddd !important;
                border-radius: 8px !important;
                box-shadow: none !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .invoice-panel, .invoice-table thead, .invoice-guarantee {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body class="rkm-dark rkm-invoice-print min-h-screen p-4 sm:p-8">

<div class="max-w-3xl mx-auto space-y-5">
    <div class="no-print flex flex-wrap items-center justify-between gap-2">
        <a href="<?= e(app_url('index.php')); ?>" data-lang-link class="px-4 py-2 rounded-xl bg-onyx-850 border border-stone-700 text-xs font-bold text-stone-200 hover:text-gold-400">
            &larr; <span class="lang-el" data-en="Back to Store" data-gu="સ્ટોર પર પાછા જાઓ">Back to Store</span>
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="langToggleBtn" onclick="window.RKM.setLanguage(window.RKM.getLang() === 'en' ? 'gu' : 'en')" class="invoice-language-toggle px-3 py-2 rounded-xl text-xs font-bold">ગુજરાતી</button>
            <?php if ($order):
                $invoice_share_url = app_absolute_url('invoice.php?id=' . urlencode($order['tracking_id']));
                $wa_inv_msg = rawurlencode("Tax Invoice: {$order['invoice_no']}\nTracking ID: {$order['tracking_id']}\nTotal: Rs. " . number_format(floatval($order['total_amount']), 2) . "\nPDF Invoice: {$invoice_share_url}");
            ?>
                <button type="button" onclick="downloadInvoicePdf()" class="gold-btn px-4 py-2 text-xs">
                    <i class="fa-solid fa-file-pdf mr-1"></i><span class="lang-el" data-en="Download PDF" data-gu="PDF ડાઉનલોડ">Download PDF</span>
                </button>
                <button type="button" onclick="logInvoiceCustomerEvent('invoice_print'); window.print()" class="px-4 py-2 rounded-xl bg-onyx-850 border border-stone-700 text-white text-xs font-bold">
                    <i class="fa-solid fa-print mr-1"></i><span class="lang-el" data-en="Print" data-gu="પ્રિન્ટ">Print</span>
                </button>
                    <a href="https://wa.me/<?= e($site_wa); ?>?text=<?= $wa_inv_msg; ?>" onclick="shareInvoicePdf(event)" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">
                        <i class="fa-brands fa-whatsapp mr-1"></i><span class="lang-el" data-en="Share PDF on WhatsApp" data-gu="વોટ્સએપ પર PDF શેર કરો">Share PDF on WhatsApp</span>
                </a>
                <?php if ($is_logged_actor): ?>
                    <button type="button" onclick="document.getElementById('emailInvBox').classList.toggle('hidden')" class="px-3.5 py-2 rounded-xl bg-blue-600/80 text-white text-xs font-bold">
                        <i class="fa-solid fa-envelope mr-1"></i><span class="lang-el" data-en="Email" data-gu="ઈમેઈલ">Email</span>
                    </button>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($order && $is_logged_actor): ?>
    <div id="emailInvBox" class="no-print hidden glass-card rounded-2xl p-4 text-xs space-y-2">
        <form onsubmit="sendInvoiceEmail(event)" class="flex flex-wrap gap-2 items-center">
            <?= csrf_field(); ?>
            <input type="hidden" name="tracking_id" value="<?= e($order['tracking_id']); ?>">
            <input type="email" name="email" required value="<?= e($order['customer_email'] ?? ''); ?>" placeholder="Recipient email address..." class="rkm-input flex-1 px-3.5 py-2">
            <button type="submit" class="gold-btn px-4 py-2 text-xs">Send Invoice Email</button>
        </form>
        <div id="emailInvStatus" class="hidden text-xs"></div>
    </div>
    <?php endif; ?>

    <?php if (!$order): ?>
        <div class="glass-card rounded-3xl p-8 text-center text-red-300 text-sm lang-el" data-en="Invoice not found. Provide a valid Tracking ID or Invoice Number." data-gu="બિલ મળ્યું નથી. કૃપા કરીને સાચો ટ્રેકિંગ આઈડી દાખલ કરો.">
            Invoice not found. Provide a valid Tracking ID or Invoice Number.
        </div>
    <?php else:
        $items = json_decode((string)$order['order_items'], true) ?: [];
        $sub = 0;
        foreach ($items as $it) $sub += floatval($it['price'] ?? 0) * intval($it['quantity'] ?? 1);
        $delivery_amount = floatval($order['delivery_charge'] ?? 0);
        $discount_amount = max(0, floatval($order['discount_amount'] ?? 0));
        $tax_amount = max(0, round(floatval($order['total_amount']) - $sub + $discount_amount - $delivery_amount, 2));
    ?>
        <main id="invoiceCapture" class="invoice-sheet max-w-3xl mx-auto p-6 sm:p-9 space-y-5">
            <img class="invoice-watermark" src="<?= e($site_logo); ?>" alt="" aria-hidden="true">
            <header class="flex flex-wrap items-center justify-between gap-4 border-b border-stone-200 pb-5">
                <div class="flex min-w-0 items-center gap-3">
                    <img src="<?= e($site_logo); ?>" alt="Raj Krupa Mango Farm logo" class="h-16 w-16 shrink-0 rounded-xl object-contain" onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/logo-placeholder.svg')); ?>';">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-black leading-tight lang-el" data-en="RAJ KRUPA MANGO FARM" data-gu="રાજ કૃપા મેંગો ફાર્મ">RAJ KRUPA MANGO FARM</h1>
                        <p class="invoice-accent mt-1 text-[10px] font-bold uppercase tracking-wider">SASAN GIR HERITAGE ORCHARD &bull; JASHAPUR (GIR)</p>
                        <p class="invoice-subtle mt-1 text-[10px]"><?= e($site_address); ?></p>
                        <p class="invoice-subtle text-[10px]">
                            <span class="num-fmt" data-num="+91 <?= e($site_phone); ?>">+91 <?= e($site_phone); ?></span>
                            <?php if ($site_email !== ''): ?> &bull; <?= e($site_email); ?><?php endif; ?>
                        </p>
                    </div>
                </div>
                <div class="ml-auto text-right text-[11px] leading-5">
                    <div class="invoice-accent text-lg font-black uppercase lang-el" data-en="TAX INVOICE" data-gu="ટેક્સ ઇન્વોઇસ">TAX INVOICE</div>
                    <div><span class="invoice-subtle lang-el" data-en="Invoice No:" data-gu="ઇન્વોઇસ નં.:">Invoice No:</span> <strong class="font-mono"><?= e($order['invoice_no']); ?></strong></div>
                    <div><span class="invoice-subtle lang-el" data-en="Tracking ID:" data-gu="ટ્રેકિંગ આઈડી:">Tracking ID:</span> <strong class="font-mono"><?= e($order['tracking_id']); ?></strong></div>
                    <div><span class="invoice-subtle lang-el" data-en="Date:" data-gu="તારીખ:">Date:</span> <span class="num-fmt" data-num="<?= e(date('d M Y', strtotime($order['created_at']))); ?>"><?= e(date('d M Y', strtotime($order['created_at']))); ?></span></div>
                </div>
            </header>

            <section class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="invoice-panel p-4 space-y-1">
                    <h2 class="invoice-accent mb-2 text-[10px] font-black uppercase tracking-wider lang-el" data-en="Billed &amp; Shipped To" data-gu="બિલ અને ડિલિવરી સરનામું">Billed &amp; Shipped To</h2>
                    <p class="font-bold text-sm"><?= e($order['customer_name']); ?></p>
                    <p class="invoice-subtle num-fmt" data-num="+91 <?= e($order['customer_phone']); ?>">+91 <?= e($order['customer_phone']); ?></p>
                    <?php if (!empty($order['customer_email'])): ?><p class="invoice-subtle break-all"><?= e($order['customer_email']); ?></p><?php endif; ?>
                    <p class="invoice-subtle"><?= e($order['delivery_address']); ?>, <?= e($order['city']); ?> - <span class="num-fmt" data-num="<?= e($order['pincode']); ?>"><?= e($order['pincode']); ?></span></p>
                </div>
                <div class="invoice-panel p-4 space-y-1">
                    <h2 class="invoice-accent mb-2 text-[10px] font-black uppercase tracking-wider lang-el" data-en="Order Status &amp; Payment" data-gu="ઓર્ડર સ્થિતિ અને પેમેન્ટ">Order Status &amp; Payment</h2>
                    <p><span class="invoice-subtle lang-el" data-en="Order Status:" data-gu="ઓર્ડરની સ્થિતિ:">Order Status:</span> <strong><?= e($order['order_status']); ?></strong></p>
                    <p><span class="invoice-subtle lang-el" data-en="Payment Method:" data-gu="પેમેન્ટ પદ્ધતિ:">Payment Method:</span> <strong><?= e($order['payment_method']); ?></strong></p>
                    <p><span class="invoice-subtle lang-el" data-en="Payment Status:" data-gu="પેમેન્ટ સ્થિતિ:">Payment Status:</span> <strong><?= e($order['payment_status']); ?></strong></p>
                </div>
            </section>

            <div class="overflow-x-auto">
                <table class="invoice-table text-xs">
                    <thead>
                        <tr>
                            <th class="lang-el" data-en="Product Description" data-gu="પ્રોડક્ટની વિગત">Product Description</th>
                            <th class="text-right lang-el" data-en="Unit Price" data-gu="એકમ કિંમત">Unit Price</th>
                            <th class="text-center lang-el" data-en="Qty" data-gu="જથ્થો">Qty</th>
                            <th class="lang-el" data-en="Total (INR)" data-gu="કુલ (INR)">Total (INR)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it):
                            $pm = $products_map[intval($it['id'] ?? 0)] ?? null;
                            $n_en = $it['name_en'] ?? $it['name'] ?? ($pm['name_en'] ?? 'Mango Box');
                            $n_gu = $it['name_gu'] ?? ($pm['name_gu'] ?? $n_en);
                            $w_en = $it['weight'] ?? ($pm['weight'] ?? '');
                            $w_gu = translate_weight_gu($w_en);
                            $qty = intval($it['quantity'] ?? 1);
                            $unit = floatval($it['price'] ?? 0);
                            $line = $qty * $unit;
                            $description_en = trim((string)($it['description_en'] ?? $it['description'] ?? ''));
                            $is_fresh_mango = (stripos($n_en, 'mango') !== false || stripos($n_en, 'kesar') !== false)
                                && stripos($n_en, 'pulp') === false
                                && stripos($n_en, 'juice') === false;
                            if ($description_en === '' && $is_fresh_mango) $description_en = '100% Naturally Ripened in Traditional Hay - Carbide-Free';
                            $description_gu = trim((string)($it['description_gu'] ?? ''));
                            if ($description_gu === '' && $is_fresh_mango) $description_gu = 'પરંપરાગત રીતે કુદરતી રીતે પકવેલી - કાર્બાઇડ મુક્ત';
                        ?>
                        <tr>
                            <td>
                                <div class="font-bold lang-el" data-en="<?= e($n_en); ?>" data-gu="<?= e($n_gu); ?>"><?= e($n_en); ?></div>
                                <?php if ($description_en !== ''): ?><div class="invoice-subtle mt-1 text-[10px] lang-el" data-en="<?= e($description_en); ?>" data-gu="<?= e($description_gu !== '' ? $description_gu : $description_en); ?>"><?= e($description_en); ?></div><?php endif; ?>
                                <?php if ($w_en !== ''): ?><div class="invoice-subtle mt-1 text-[10px] lang-el" data-en="Pack: <?= e($w_en); ?>" data-gu="પેક: <?= e($w_gu); ?>">Pack: <?= e($w_en); ?></div><?php endif; ?>
                            </td>
                            <td class="text-right whitespace-nowrap price-fmt" data-price="<?= e($unit); ?>">₹<?= e(number_format($unit, 2)); ?></td>
                            <td class="text-center num-fmt" data-num="<?= e($qty); ?>"><?= e($qty); ?></td>
                            <td class="font-bold whitespace-nowrap price-fmt" data-price="<?= e($line); ?>">₹<?= e(number_format($line, 2)); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <section class="flex flex-wrap items-end justify-between gap-4">
                <?php if ($invoice_upi_uri !== ''): ?>
                    <div class="invoice-panel p-3 text-center">
                        <div id="invoicePaymentQr" class="inline-flex min-h-32 min-w-32 items-center justify-center bg-white p-2"
                             data-upi-uri="<?= e($invoice_upi_uri); ?>"></div>
                        <p class="invoice-subtle mt-2 text-[10px] lang-el" data-en="Scan to pay this invoice" data-gu="આ ઇન્વોઇસ ચૂકવવા સ્કેન કરો">Scan to pay this invoice</p>
                        <a href="<?= e($invoice_upi_uri); ?>" class="invoice-accent mt-1 inline-block text-[10px] font-bold lang-el" data-en="Open UPI App" data-gu="UPI એપ ખોલો">Open UPI App</a>
                    </div>
                <?php endif; ?>
                <div class="w-full sm:w-72 space-y-2 text-xs">
                    <div class="flex justify-between gap-4"><span class="invoice-subtle lang-el" data-en="Subtotal" data-gu="સબટોટલ">Subtotal</span><strong class="price-fmt" data-price="<?= e($sub); ?>">₹<?= e(number_format($sub, 2)); ?></strong></div>
                    <?php if ($tax_amount > 0): ?>
                        <div class="flex justify-between gap-4"><span class="invoice-subtle lang-el" data-en="GST / Taxes" data-gu="GST / કર">GST / Taxes</span><strong class="price-fmt" data-price="<?= e($tax_amount); ?>">₹<?= e(number_format($tax_amount, 2)); ?></strong></div>
                    <?php endif; ?>
                    <?php if ($discount_amount > 0): ?>
                        <div class="flex justify-between gap-4"><span class="invoice-subtle lang-el" data-en="Discount" data-gu="ડિસ્કાઉન્ટ">Discount</span><strong class="text-emerald-700">-<span class="price-fmt" data-price="<?= e($discount_amount); ?>">₹<?= e(number_format($discount_amount, 2)); ?></span></strong></div>
                    <?php endif; ?>
                    <div class="flex justify-between gap-4">
                        <span class="invoice-subtle lang-el" data-en="Shipping Fee" data-gu="ડિલિવરી ચાર્જ">Shipping Fee</span>
                        <?php if ($delivery_amount > 0): ?>
                            <strong class="price-fmt" data-price="<?= e($delivery_amount); ?>">₹<?= e(number_format($delivery_amount, 2)); ?></strong>
                        <?php else: ?>
                            <strong class="text-emerald-700 lang-el" data-en="FREE" data-gu="મફત">FREE</strong>
                        <?php endif; ?>
                    </div>
                    <div class="invoice-total flex justify-between gap-4 pt-2 text-base font-black">
                        <span class="lang-el" data-en="Grand Total" data-gu="કુલ રકમ">Grand Total</span>
                        <strong class="price-fmt" data-price="<?= e($order['total_amount']); ?>">₹<?= e(number_format(floatval($order['total_amount']), 2)); ?></strong>
                    </div>
                    <p class="invoice-subtle text-right text-[10px] lang-el" data-en="All applicable taxes included." data-gu="લાગુ પડતા તમામ કરનો સમાવેશ થયેલ છે.">All applicable taxes included.</p>
                </div>
            </section>

            <section class="invoice-guarantee rounded-lg p-4 text-[11px] leading-relaxed">
                <strong class="invoice-accent lang-el" data-en="Raj Krupa Guarantee" data-gu="રાજ કૃપા ગેરંટી">Raj Krupa Guarantee</strong>
                <p class="mt-1 lang-el" data-en="Authentic Gir Kesar mangoes from Jashapur (Gir), naturally ripened without carbide or ripening chemicals. Thank you for supporting local farmers!" data-gu="જશાપુર (ગીર)ની અસલ ગીર કેસર કેરી, કાર્બાઇડ અથવા પકવવાના રસાયણો વિના કુદરતી રીતે પકવેલી. સ્થાનિક ખેડૂતોને ટેકો આપવા બદલ આભાર!">Authentic Gir Kesar mangoes from Jashapur (Gir), naturally ripened without carbide or ripening chemicals. Thank you for supporting local farmers!</p>
                <p class="mt-1"><span class="font-bold lang-el" data-en="Support:" data-gu="સહાય:">Support:</span> <span class="num-fmt" data-num="+91 <?= e($site_phone); ?>">+91 <?= e($site_phone); ?></span><?php if ($site_email !== ''): ?> &bull; <?= e($site_email); ?><?php endif; ?></p>
            </section>

            <footer class="invoice-footer flex flex-wrap items-end justify-between gap-4 pt-4 text-[10px]">
                <div class="invoice-subtle leading-relaxed">
                    <p class="font-semibold lang-el" data-en="Computer-generated invoice. No physical signature required." data-gu="આ કમ્પ્યુટર દ્વારા બનાવેલ ઇન્વોઇસ છે. ભૌતિક સહી જરૂરી નથી.">Computer-generated invoice. No physical signature required.</p>
                    <p><span class="lang-el" data-en="Printed:" data-gu="પ્રિન્ટ તારીખ:">Printed:</span> <span class="num-fmt" data-num="<?= e(date('d M Y, h:i A')); ?>"><?= e(date('d M Y, h:i A')); ?></span></p>
                </div>
                <div class="invoice-accent min-w-40 border-t border-stone-400 pt-2 text-center font-bold uppercase tracking-wide lang-el" data-en="Authorized Signatory" data-gu="અધિકૃત સહી કરનાર">Authorized Signatory</div>
            </footer>
        </main>
    <?php endif; ?>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
window.RKM_CUST_LOGGED_IN = <?= json_encode($is_customer_actor); ?>;
window.RKM_CUST_PHONE = <?= json_encode($is_customer_actor ? current_customer_phone() : ''); ?>;
window.RKM_CUST_NAME = <?= json_encode($is_customer_actor ? current_customer_name() : ''); ?>;
window.RKM_CSRF_TOKEN = <?= json_encode(generate_csrf_token()); ?>;
window.RKM_BASE_URL = <?= json_encode(BASE_URL); ?>;
function logInvoiceCustomerEvent(event) {
    if (!window.RKM_CUST_LOGGED_IN) return;
    fetch(<?= json_encode(app_url('api/customer_activity.php')); ?>, {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'X-CSRF-Token': window.RKM_CSRF_TOKEN},
        body: JSON.stringify({event: event, tracking_id: <?= json_encode($order['tracking_id'] ?? ''); ?>})
    }).then(function (response) {
        if (!response.ok) console.warn('Invoice activity could not be recorded:', event);
    }).catch(function () {
        console.warn('Invoice activity request failed:', event);
    });
}
</script>
<script src="<?= e(app_url('assets/js/main.js')); ?>"></script>
<script>
const invoicePaymentQr = document.getElementById('invoicePaymentQr');
if (invoicePaymentQr && typeof window.QRCode === 'function') {
    new window.QRCode(invoicePaymentQr, {
        text: invoicePaymentQr.getAttribute('data-upi-uri') || '',
        width: 128,
        height: 128,
        colorDark: '#000000',
        colorLight: '#ffffff',
        correctLevel: window.QRCode.CorrectLevel.M
    });
} else if (invoicePaymentQr) {
    invoicePaymentQr.textContent = 'QR unavailable';
    invoicePaymentQr.classList.add('text-xs', 'text-red-700');
}
<?php if ($order): ?>
function downloadInvoicePdf() {
    logInvoiceCustomerEvent('invoice_download');
    const el = document.getElementById('invoiceCapture');
    if (!el || typeof window.html2pdf !== 'function') {
        window.print();
        return;
    }
    window.html2pdf().set({
        margin: [8, 8, 8, 8],
        filename: <?= json_encode('Invoice-' . ($order['invoice_no'] ?: 'RKM') . '.pdf'); ?>,
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, backgroundColor: '#ffffff', useCORS: true },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    }).from(el).save();
}
async function shareInvoicePdf(event) {
    logInvoiceCustomerEvent('invoice_share');
    if (!window.html2pdf || !navigator.share || !navigator.canShare) return;
    event.preventDefault();
    const fallbackUrl = event.currentTarget.href;
    const el = document.getElementById('invoiceCapture');
    if (!el) return;
    const filename = <?= json_encode('Invoice-' . ($order['invoice_no'] ?: 'RKM') . '.pdf'); ?>;
    try {
        const blob = await window.html2pdf().set({
            margin: [8, 8, 8, 8],
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: { scale: 2, backgroundColor: '#ffffff', useCORS: true },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
        }).from(el).outputPdf('blob');
        const file = new File([blob], filename, { type: 'application/pdf' });
        if (!navigator.canShare({ files: [file] })) {
            window.location.href = fallbackUrl;
            return;
        }
        await navigator.share({ files: [file], title: 'Raj Krupa Tax Invoice' });
    } catch (error) {
        if (error && error.name === 'AbortError') return;
        window.location.href = fallbackUrl;
    }
}
async function sendInvoiceEmail(e) {
    e.preventDefault();
    const box = document.getElementById('emailInvStatus');
    box.classList.remove('hidden');
    const res = await fetch(<?= json_encode(app_url('api/send_invoice_email.php')); ?>, { method: 'POST', body: new FormData(e.target) });
    const data = await res.json();
    box.className = data.success ? 'text-xs text-emerald-300' : 'text-xs text-amber-300';
    box.textContent = data.message;
}
<?php endif; ?>
</script>
</body>
</html>
