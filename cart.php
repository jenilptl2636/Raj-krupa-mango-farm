<?php
/**
 * cart.php
 * Dedicated Full Cart & Checkout Flow:
 * Cart -> Customer Details -> Mobile Verification OTP -> UPI/COD Payment -> Order Confirmation.
 * Requires customer login.
 */
require_once __DIR__ . '/config/app.php';
$conn = get_db_connection();

if (!is_customer_logged_in()) {
    header("Location: " . app_url('customer/login.php?redirect=' . urlencode(app_url('cart.php'))));
    exit();
}

$cid = current_customer_id();
$cust_profile = null;
if ($conn) {
    $cp = $conn->prepare("SELECT * FROM `customers` WHERE `id` = ? LIMIT 1");
    $cp->bind_param('i', $cid);
    $cp->execute();
    $cust_profile = $cp->get_result()->fetch_assoc();
    $cp->close();
}

$page_title_en = 'Your Cart & Checkout | Raj Krupa Mango Farm';
$active_nav = 'cart';
require_once __DIR__ . '/includes/header.php';
?>

<main class="max-w-5xl mx-auto w-full px-4 sm:px-6 py-8 space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl sm:text-3xl font-black text-white lang-el" data-en="Shopping Cart &amp; Checkout" data-gu="શોપિંગ કાર્ટ અને ચેકઆઉટ">Shopping Cart &amp; Checkout</h1>
            <p class="text-xs text-stone-400 lang-el" data-en="Adjust quantities, apply harvest coupons, verify OTP &amp; complete payment" data-gu="જથ્થો બદલો, કૂપન વાપરો, OTP ચકાસો અને પેમેન્ટ પૂર્ણ કરો">Adjust quantities, apply harvest coupons, verify OTP &amp; complete payment</p>
        </div>
        <a href="<?= e(app_url('index.php#catalog')); ?>" data-lang-link class="px-4 py-2 rounded-xl bg-onyx-850 border border-stone-700 text-xs font-bold text-stone-200 hover:border-gold-500 lang-el" data-en="+ Add More Products" data-gu="+ વધુ કેરી ઉમેરો">+ Add More Products</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Full Cart Items + Coupon -->
        <section class="lg:col-span-6 glass-card rounded-3xl p-6 space-y-4">
            <h2 class="text-base font-black text-gold-300 lang-el" data-en="Selected Products" data-gu="પસંદ કરેલ ઉત્પાદનો">Selected Products</h2>
            <div id="cartItemsContainer" class="space-y-3"></div>

            <div class="border-t border-stone-800 pt-4 space-y-2.5 text-xs">
                <div class="flex gap-2">
                    <input type="text" id="cartCouponInput" data-ph-en="Coupon code (e.g. GIRKESAR100)" data-ph-gu="કૂપન કોડ (દા.ત. GIRKESAR100)" placeholder="Coupon code (e.g. GIRKESAR100)" class="rkm-input flex-1 px-3 py-2.5 font-mono uppercase">
                    <button type="button" onclick="window.RKM.applyCouponCode()" class="px-4 py-2.5 rounded-xl bg-onyx-850 border border-gold-500/40 text-gold-300 font-bold shrink-0 lang-el" data-en="Apply" data-gu="લાગુ કરો">Apply</button>
                </div>
                <div id="couponMsgBox" class="hidden"></div>
                <div class="flex justify-between text-stone-400"><span class="lang-el" data-en="Subtotal" data-gu="કુલ કિંમત">Subtotal</span><strong id="cartSubtotal" class="text-white">₹0</strong></div>
                <div id="cartDiscountRow" class="hidden flex justify-between text-emerald-400"><span class="lang-el" data-en="Coupon Discount" data-gu="કૂપન વળતર">Coupon Discount</span><strong id="cartDiscountAmount">-₹0</strong></div>
                <div id="cartGstRow" class="hidden flex justify-between text-stone-400"><span class="lang-el" data-en="GST" data-gu="GST">GST</span><strong id="cartGstAmount" class="text-white">₹0</strong></div>
                <div class="flex justify-between text-stone-400"><span class="lang-el" data-en="Delivery Charge" data-gu="ડિલિવરી ચાર્જ">Delivery Charge</span><strong id="cartDeliveryFee" class="text-emerald-400">FREE</strong></div>
                <div class="flex justify-between text-base font-black text-white pt-2 border-t border-stone-800"><span class="lang-el" data-en="Grand Total" data-gu="કુલ રકમ">Grand Total</span><strong id="cartGrandTotal" class="text-gold-400">₹0</strong></div>
            </div>
        </section>

        <!-- Right: 3-Step Verified Checkout -->
        <section class="lg:col-span-6 glass-card rounded-3xl p-6 space-y-5">
            <h2 class="text-base font-black text-white lang-el" data-en="3-Step Verified Checkout" data-gu="૩-પગલાંનું સુરક્ષિત ચેકઆઉટ">3-Step Verified Checkout</h2>
            <div class="flex flex-wrap items-center gap-2">
                <span id="stepPill1" class="px-3 py-1 rounded-full text-[11px] font-bold bg-gold-500 text-onyx-950 lang-el" data-en="1. Address" data-gu="૧. સરનામું">1. Address</span>
                <span id="stepPill2" class="px-3 py-1 rounded-full text-[11px] font-bold bg-onyx-800 text-stone-400 lang-el" data-en="2. Mobile OTP" data-gu="૨. મોબાઈલ OTP">2. Mobile OTP</span>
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
                <button type="button" onclick="window.RKM.continueToOtp()" class="gold-btn w-full py-3.5 text-xs">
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
                    <div class="space-y-2 text-left pt-2 border-t border-stone-800">
                        <input type="file" id="upiProofFile" accept="image/jpeg,image/png,image/webp" class="block w-full text-[11px] text-stone-400">
                        <div class="flex gap-2">
                            <input type="text" id="upiUtrInput" maxlength="22" data-ph-en="Enter UPI Reference *" data-ph-gu="UPI રેફરન્સ દાખલ કરો *" placeholder="Enter UPI Reference *" class="rkm-input flex-1 px-3 py-2.5">
                            <button type="button" onclick="window.RKM.submitUtrRef()" class="px-4 py-2.5 rounded-xl bg-gold-500 text-onyx-950 font-black text-xs shrink-0 lang-el" data-en="Submit UTR" data-gu="UTR મોકલો">Submit UTR</button>
                        </div>
                        <div id="utrStatusBox" class="hidden"></div>
                    </div>
                </div>

                <button type="button" id="placeOrderBtn" onclick="window.RKM.submitOrder()" class="gold-btn w-full py-3.5 text-sm">
                    <span class="lang-el" data-en="Confirm &amp; Submit Order" data-gu="ઓર્ડર સબમિટ કરો">Confirm &amp; Submit Order</span>
                </button>
            </div>
        </section>
    </div>
</main>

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
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
