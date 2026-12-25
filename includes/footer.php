<?php
/**
 * includes/footer.php
 * Luxury Gir Forest Footer with Newsletter Subscription, Floating WhatsApp Chat & Exact Copyright Notice.
 * Zero Admin Login links. Strict EN/GU isolation.
 */
$site_settings = $site_settings ?? get_all_settings(get_db_connection());
$site_phone = preg_replace('/\D/', '', (string)($site_settings['phone'] ?? '9904200283'));
$site_wa = preg_replace('/\D/', '', (string)($site_settings['whatsapp'] ?? '9904200283'));
$site_email = $site_settings['email'] ?? 'rajkrupamangofarm@gmail.com';
$site_address_en = 'Raj Krupa Mango Farm, At Jashapur (Gir), Talala, Dist. Gir Somnath, Gujarat - 362150';
$site_address_gu = $site_settings['address'] ?? 'રાજ કૃપા મેંગો ફાર્મ, મુ. જશાપુર (ગીર), તા. તલાલા, જિલ્લો: ગીર સોમનાથ, ગુજરાત - ૩૬૨૧૫૦';
?>
<footer class="mt-auto border-t border-gold-500/25 bg-onyx-950/95 pt-12 pb-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 md:grid-cols-4 gap-8 text-xs text-stone-400 pb-10 border-b border-stone-800/80">
        <div class="space-y-3">
            <div class="flex items-center gap-2.5">
                <img src="<?= e(resolve_media_url($site_settings['logo_url'] ?? '', 'logo')); ?>" alt="Raj Krupa Logo"
                     class="w-10 h-10 rounded-xl bg-onyx-900 border border-gold-500/40 p-0.5 object-contain"
                     onerror="this.onerror=null;this.src='<?= e(app_url('assets/images/gir-lion-crest.svg')); ?>';">
                <h4 class="text-sm font-black text-white lang-el" data-en="Raj Krupa Mango Farm" data-gu="રાજ કૃપા મેંગો ફાર્મ">Raj Krupa Mango Farm</h4>
            </div>
            <?php $footer_tagline = trim((string)($site_settings['cms_footer_tagline_en'] ?? '')); if ($footer_tagline !== ''): ?>
                <p class="text-[11px] text-emerald-300 font-semibold"><?= e($footer_tagline); ?></p>
            <?php endif; ?>
            <p class="leading-relaxed lang-el" data-en="<?= e($site_address_en); ?>" data-gu="<?= e($site_address_gu); ?>"><?= e($site_address_en); ?></p>
            <p><i class="fa-solid fa-phone text-gold-400 mr-1.5"></i> <span class="num-fmt" data-num="+91 <?= e($site_phone); ?>">+91 <?= e($site_phone); ?></span></p>
            <p><i class="fa-solid fa-envelope text-gold-400 mr-1.5"></i> <?= e($site_email); ?></p>
        </div>

        <div class="space-y-2.5">
            <h4 class="text-sm font-black text-white lang-el" data-en="Quick Links &amp; Legal" data-gu="ઝડપી લિંક્સ અને નિયમો">Quick Links &amp; Legal</h4>
            <ul class="space-y-1.5">
                <li><a href="<?= e(app_url('index.php#catalog')); ?>" data-lang-link class="hover:text-gold-400 transition lang-el" data-en="Gir Kesar Mangoes &amp; Pulp" data-gu="ગીર કેસર કેરી અને રસ">Gir Kesar Mangoes &amp; Pulp</a></li>
                <li><a href="<?= e(app_url('cart.php')); ?>" data-lang-link class="hover:text-gold-400 transition lang-el" data-en="Shopping Cart &amp; Checkout" data-gu="શોપિંગ કાર્ટ અને ચેકઆઉટ">Shopping Cart &amp; Checkout</a></li>
                <li><a href="<?= e(app_url('track.php')); ?>" data-lang-link class="hover:text-gold-400 transition lang-el" data-en="Live Order Tracking" data-gu="લાઇવ ઓર્ડર ટ્રેકિંગ">Live Order Tracking</a></li>
                <li><a href="<?= e(app_url('customer/my_orders.php')); ?>" data-lang-link class="hover:text-gold-400 transition lang-el" data-en="My Profile, Orders &amp; Wishlist" data-gu="મારી પ્રોફાઇલ, ઓર્ડર્સ અને વિશલિસ્ટ">My Profile, Orders &amp; Wishlist</a></li>
                <li><a href="<?= e(app_url('help.php')); ?>" data-lang-link class="hover:text-gold-400 transition lang-el" data-en="Help Center &amp; FAQs" data-gu="મદદ કેન્દ્ર અને પ્રશ્નો">Help Center &amp; FAQs</a></li>
                <li class="pt-1 flex flex-wrap gap-2 text-[11px]">
                    <a href="<?= e(app_url('privacy.php')); ?>" data-lang-link class="text-gold-300 hover:underline lang-el" data-en="Privacy" data-gu="પ્રાઇવસી">Privacy</a>
                    <span>&bull;</span>
                    <a href="<?= e(app_url('terms.php')); ?>" data-lang-link class="text-gold-300 hover:underline lang-el" data-en="Terms" data-gu="નિયમો">Terms</a>
                    <span>&bull;</span>
                    <a href="<?= e(app_url('refund.php')); ?>" data-lang-link class="text-gold-300 hover:underline lang-el" data-en="Refund" data-gu="રિફંડ">Refund</a>
                    <span>&bull;</span>
                    <a href="<?= e(app_url('shipping.php')); ?>" data-lang-link class="text-gold-300 hover:underline lang-el" data-en="Shipping" data-gu="શિપિંગ">Shipping</a>
                    <span>&bull;</span>
                    <a href="<?= e(app_url('cookies.php')); ?>" data-lang-link class="text-gold-300 hover:underline lang-el" data-en="Cookies" data-gu="કૂકીઝ">Cookies</a>
                </li>
            </ul>
        </div>

        <div class="space-y-3">
            <h4 class="text-sm font-black text-white lang-el" data-en="Follow Gir Orchard" data-gu="અમારી સાથે જોડાઓ">Follow Gir Orchard</h4>
            <div class="flex items-center gap-2.5">
                <a href="https://wa.me/91<?= e($site_wa); ?>" target="_blank" class="w-9 h-9 rounded-xl bg-emerald-600/20 border border-emerald-500/40 text-emerald-400 flex items-center justify-center hover:bg-emerald-600 hover:text-white transition" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                <a href="<?= e($site_settings['facebook'] ?? 'https://facebook.com'); ?>" target="_blank" class="w-9 h-9 rounded-xl bg-onyx-850 border border-stone-700 text-stone-300 flex items-center justify-center hover:text-gold-400 transition" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="<?= e($site_settings['instagram'] ?? 'https://instagram.com'); ?>" target="_blank" class="w-9 h-9 rounded-xl bg-onyx-850 border border-stone-700 text-stone-300 flex items-center justify-center hover:text-gold-400 transition" title="Instagram"><i class="fa-brands fa-instagram"></i></a>
                <a href="<?= e($site_settings['youtube'] ?? 'https://youtube.com'); ?>" target="_blank" class="w-9 h-9 rounded-xl bg-onyx-850 border border-stone-700 text-stone-300 flex items-center justify-center hover:text-gold-400 transition" title="YouTube"><i class="fa-brands fa-youtube"></i></a>
                <a href="<?= e($site_settings['google_map'] ?? 'https://maps.google.com/?q=Talala+Gir+Gujarat'); ?>" target="_blank" class="w-9 h-9 rounded-xl bg-onyx-850 border border-stone-700 text-stone-300 flex items-center justify-center hover:text-gold-400 transition" title="Google Map"><i class="fa-solid fa-location-dot"></i></a>
            </div>
        </div>

        <div class="space-y-3">
            <h4 class="text-sm font-black text-white lang-el" data-en="Harvest Newsletter" data-gu="પાક અને ઓફર સમાચાર">Harvest Newsletter</h4>
            <p class="text-[11px] text-stone-400 lang-el" data-en="Join the harvest updates list. Email alerts are not sent automatically yet." data-gu="પાકની માહિતી માટે યાદીમાં જોડાઓ. હાલમાં ઈમેઈલ અપડેટ આપમેળે મોકલાતા નથી.">Join the harvest updates list. Email alerts are not sent automatically yet.</p>
            <form onsubmit="submitNewsletter(event)" class="flex gap-2">
                <input type="email" id="nlEmail" required data-ph-en="Your email..." data-ph-gu="તમારું ઈમેઈલ..." placeholder="Your email..." class="rkm-input flex-1 px-3 py-2 text-xs">
                <button type="submit" class="gold-btn px-3.5 py-2 text-xs shrink-0 lang-el" data-en="Join" data-gu="જોડાઓ">Join</button>
            </form>
            <div id="nlMsg" class="hidden text-[11px]"></div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-5 text-center space-y-1 text-[11px] text-stone-500">
        <p class="font-bold text-stone-300 lang-el"
           data-en="© 2026 Raj Krupa Mango Farm"
           data-gu="© ૨૦૨૬ રાજ કૃપા મેંગો ફાર્મ">© 2026 Raj Krupa Mango Farm</p>
        <p class="font-semibold text-stone-400 lang-el"
           data-en="All Rights Reserved."
           data-gu="સર્વ હક્ક અબાધિત.">All Rights Reserved.</p>
        <p class="lang-el"
           data-en="Unauthorized copying, reproduction, redistribution or modification is prohibited."
           data-gu="અનધિકૃત નકલ, પુનઃઉત્પાદન, પુનઃવિતરણ અથવા ફેરફાર પ્રતિબંધિત છે.">Unauthorized copying, reproduction, redistribution or modification is prohibited.</p>
    </div>
</footer>

<!-- Floating WhatsApp Chat Button (Bottom-Left) -->
<a href="https://wa.me/91<?= e($site_wa); ?>" target="_blank"
   title="WhatsApp Chat with Raj Krupa Mango Farm"
   class="fixed bottom-5 left-5 z-40 px-4 py-3 rounded-full bg-emerald-500 hover:bg-emerald-400 text-onyx-950 font-black text-xs shadow-2xl flex items-center gap-2 transition hover:scale-105">
    <i class="fa-brands fa-whatsapp text-xl"></i>
    <span class="hidden sm:inline lang-el" data-en="Chat on WhatsApp" data-gu="વોટ્સએપ ચેટ">Chat on WhatsApp</span>
</a>

<!-- Floating Scroll To Top Button (Bottom-Right) -->
<button type="button" id="scrollTopBtn" onclick="window.scrollTo({top:0,behavior:'smooth'})"
        title="Scroll To Top"
        class="fixed bottom-5 right-5 z-40 w-12 h-12 rounded-full gold-btn shadow-2xl flex items-center justify-center text-base transition hover:scale-110">
    <i class="fa-solid fa-arrow-up"></i>
</button>

<!-- Privacy Policy & Terms Modal -->
<div id="legalModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-sm">
    <div class="glass-card rounded-3xl max-w-lg w-full p-6 space-y-4 text-xs">
        <div class="flex justify-between items-center border-b border-stone-800 pb-3">
            <h3 id="legalModalTitle" class="text-base font-black text-gold-300">-</h3>
            <button type="button" onclick="document.getElementById('legalModal').classList.add('hidden')" class="text-stone-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div id="legalModalBody" class="text-stone-300 leading-relaxed space-y-2 max-h-72 overflow-y-auto"></div>
    </div>
</div>

<script>
function openLegalModal(type) {
    const lang = window.RKM ? window.RKM.getLang() : 'en';
    const titleEl = document.getElementById('legalModalTitle');
    const bodyEl = document.getElementById('legalModalBody');
    if (type === 'privacy') {
        titleEl.textContent = lang === 'gu' ? 'પ્રાઇવસી પોલિસી - રાજ કૃપા મેંગો ફાર્મ' : 'Privacy Policy - Raj Krupa Mango Farm';
        bodyEl.textContent = lang === 'gu'
            ? 'તમારો મોબાઈલ નંબર, સરનામું અને ઓર્ડરની વિગતો માત્ર કેરીની ડિલિવરી, OTP ચકાસણી અને બિલિંગ માટે જ સુરક્ષિત રીતે વપરાય છે. તમારી માહિતી કોઈ ત્રીજા પક્ષને વહેંચવામાં આવતી નથી.'
            : 'Your name, mobile number, delivery address, and email are securely used strictly for SMS/Email OTP verification, order dispatch, GST/UPI invoicing, and delivery alerts. We never sell or share customer data with third parties.';
    } else {
        titleEl.textContent = lang === 'gu' ? 'નિયમો અને શરતો - રાજ કૃપા મેંગો ફાર્મ' : 'Terms & Conditions - Raj Krupa Mango Farm';
        bodyEl.textContent = lang === 'gu'
            ? 'દરેક ઓર્ડર OTP અને UPI/COD ચકાસણી પછી કન્ફર્મ થાય છે. કુદરતી તાજી કેસર કેરી હોવાથી પેકિંગ સમયે ગુણવત્તા તપાસવામાં આવે છે. સહાય માટે +91 9904200283 પર સંપર્ક કરો.'
            : 'Orders require mobile OTP verification and payment confirmation via UPI or eligible COD. Perishable fresh Kesar mangoes are inspected before dispatch from Talala (Gir). For support call +91 9904200283.';
    }
    document.getElementById('legalModal').classList.remove('hidden');
}
async function submitNewsletter(e) {
    e.preventDefault();
    const email = document.getElementById('nlEmail').value.trim();
    const msg = document.getElementById('nlMsg');
    msg.classList.remove('hidden');
    const lang = window.RKM ? window.RKM.getLang() : 'en';
    try {
        const baseUrl = <?= json_encode(rtrim(BASE_URL, '/')); ?>;
        const res = await fetch(baseUrl + '/api/newsletter.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json', 'X-CSRF-Token': window.RKM_CSRF_TOKEN || ''},
            body: JSON.stringify({ email })
        });
        const data = await res.json();
        msg.className = data.success ? 'text-[11px] text-emerald-300' : 'text-[11px] text-red-300';
        msg.textContent = lang === 'gu' ? data.message_gu : data.message_en;
        if (data.success) document.getElementById('nlEmail').value = '';
    } catch (error) {
        msg.className = 'text-[11px] text-red-300';
        msg.textContent = lang === 'gu'
            ? 'હાલમાં નોંધણી થઈ શકતી નથી. કૃપા કરીને ફરી પ્રયાસ કરો.'
            : 'Could not submit your signup. Please try again.';
    }
}
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="<?= e(app_url('assets/js/main.js')); ?>"></script>
</body>
</html>
