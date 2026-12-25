<?php
/**
 * includes/legal_shell.php
 * Shared Bilingual Legal & Compliance Renderer for Privacy, Terms, Refund, Shipping & Cookie Policies.
 */
function render_legal_policy_page($policy_key) {
    require_once __DIR__ . '/../config/app.php';
    $policies = [
        'privacy' => [
            'title_en' => 'Privacy Policy',
            'title_gu' => 'પ્રાઇવસી પોલિસી (ગોપનીયતા નીતિ)',
            'sections' => [
                ['Information We Collect', 'અમે કઈ માહિતી એકત્રિત કરીએ છીએ', 'Raj Krupa Mango Farm collects only your full name, 10-digit mobile number, delivery address, PIN code, and email address strictly needed to verify OTP, process orders, generate invoices, and send shipping updates.', 'રાજ કૃપા મેંગો ફાર્મ ફક્ત ઓર્ડર OTP ચકાસણી, બિલિંગ, ડિલિવરી અને ઓર્ડર અપડેટ માટે જ તમારું નામ, મોબાઈલ નંબર, સરનામું અને ઈમેઈલ સુરક્ષિત રીતે સંગ્રહ કરે છે.'],
                ['Data Security & Encryption', 'ડેટા સુરક્ષા અને ગોપનીયતા', 'Passwords are encrypted with Bcrypt hashing. Database queries use Prepared Statements and CSRF protection. We never sell, rent, or trade your personal details to third-party marketers.', 'તમારા પાસવર્ડ Bcrypt વડે સુરક્ષિત છે. અમે તમારી કોઈપણ અંગત માહિતી ત્રીજા પક્ષને વેચતા કે વહેંચતા નથી.']
            ]
        ],
        'terms' => [
            'title_en' => 'Terms & Conditions',
            'title_gu' => 'નિયમો અને શરતો',
            'sections' => [
                ['Order Acceptance & OTP', 'ઓર્ડર સ્વીકૃતિ અને OTP ચકાસણી', 'All online orders require customer login, mobile OTP verification, and valid payment verification via UPI or approved Cash on Delivery areas.', 'દરેક ઓનલાઈન ઓર્ડર માટે ગ્રાહક લોગિન, મોબાઈલ OTP ચકાસણી અને માન્ય UPI/COD પેમેન્ટ જરૂરી છે.'],
                ['Intellectual Property', 'બૌદ્ધિક સંપદા અને કોપીરાઇટ', 'All photography, Gir orchard branding, code, and content belong exclusively to Raj Krupa Mango Farm. Unauthorized copying or redistribution is strictly prohibited.', 'વેબસાઇટના તમામ ફોટા, લોગો અને સામગ્રી રાજ કૃપા મેંગો ફાર્મની માલિકીની છે.']
            ]
        ],
        'refund' => [
            'title_en' => 'Return, Replacement & Refund Policy',
            'title_gu' => 'રીટર્ન, રિપ્લેસમેન્ટ અને રિફંડ પોલિસી',
            'sections' => [
                ['Fresh Mangoes', 'તાજી કેરી', 'Kesar mangoes are perishable products, so general returns are not accepted after delivery.', 'કેસર કેરી નાશવંત પ્રોડક્ટ હોવાથી ડિલિવરી પછી સામાન્ય રિટર્ન સ્વીકારવામાં આવશે નહીં.'],
                ['When a Replacement Is Available', 'રિપ્લેસમેન્ટ ક્યારે મળશે', 'A replacement may be considered if the wrong product was sent; the box was seriously damaged during transport; a significant quantity of mangoes arrived rotten or spoiled; or items were missing from the order. Our team will review each claim.', 'ખોટો પ્રોડક્ટ મોકલાયો હોય, ટ્રાન્સપોર્ટ દરમિયાન બોક્સને ગંભીર નુકસાન થયું હોય, નોંધપાત્ર પ્રમાણમાં કેરી સડી ગયેલી કે બગડેલી હોય, અથવા ઓર્ડરમાંથી વસ્તુઓ ઓછી કે ગુમ હોય તો રિપ્લેસમેન્ટ માટે વિચારણા થઈ શકે છે. દરેક ફરિયાદની અમારી ટીમ તપાસ કરશે.'],
                ['How to Make a Complaint', 'ફરિયાદ કેવી રીતે કરવી?', 'Register your complaint within 24 hours of delivery. Share your order ID and clear photos or a video of the box and mangoes. Our team will investigate and decide on the claim.', 'ડિલિવરી પછી ૨૪ કલાકની અંદર ફરિયાદ નોંધાવો. ઓર્ડર આઈડી સાથે બોક્સ અને કેરીના સ્પષ્ટ ફોટા અથવા વિડિયો મોકલો. ત્યારબાદ અમારી ટીમ તપાસ કરીને નિર્ણય કરશે.'],
                ['Refunds', 'રિફંડ', 'If your complaint is accepted, we will arrange either a replacement or a refund to the original payment method.', 'ફરિયાદ યોગ્ય જણાશે તો રિપ્લેસમેન્ટ મોકલવામાં આવશે અથવા મૂળ પેમેન્ટ પદ્ધતિ દ્વારા રિફંડ આપવામાં આવશે.'],
                ['When a Claim Is Not Accepted', 'રિટર્ન અથવા રિફંડ નહીં મળે જો', 'A claim may not be accepted if it is made more than 24 hours after delivery; the mangoes were stored improperly by the customer; the issue is a natural variation in colour, size, or ripening; or an incorrect address was provided or delivery was refused.', 'ડિલિવરીના ૨૪ કલાક પછી ફરિયાદ કરવામાં આવે, ગ્રાહકે કેરીને ખોટી રીતે સંગ્રહ કરી હોય, કુદરતી રંગ, કદ અથવા પાકવાની સામાન્ય ભિન્નતા હોય, અથવા ગ્રાહકે ખોટું સરનામું આપ્યું હોય કે ડિલિવરી સ્વીકારી ન હોય તો ફરિયાદ સ્વીકારવામાં આવશે નહીં.'],
                ['Cancellations', 'ઓર્ડર રદ કરવો', 'An order may be cancelled before dispatch. Cancellation is not available after dispatch.', 'ડિસ્પેચ પહેલાં ઓર્ડર રદ કરી શકાય છે. ડિસ્પેચ પછી ઓર્ડર રદ કરી શકાશે નહીં.'],
                ['Delivery', 'ડિલિવરી', 'Delivery time may vary by location. Delays may occur because of natural conditions, heavy rain, or other unforeseen circumstances.', 'ડિલિવરીનો સમય વિસ્તાર પ્રમાણે બદલાઈ શકે છે. કુદરતી પરિસ્થિતિ, ભારે વરસાદ અથવા અન્ય અણધાર્યા કારણોસર વિલંબ થઈ શકે છે.'],
                ['Support', 'સપોર્ટ', 'For any questions, contact Customer Support and share your order ID.', 'કોઈપણ પ્રશ્ન માટે ઓર્ડર આઈડી સાથે અમારી કસ્ટમર સપોર્ટનો સંપર્ક કરો.']
            ]
        ],
        'shipping' => [
            'title_en' => 'Shipping & Delivery Policy',
            'title_gu' => 'શિપિંગ અને ડિલિવરી નીતિ',
            'sections' => [
                ['Dispatch From Talala (Gir)', 'તલાલા (ગીર) થી સીધું ડિસ્પેચ', 'Every crate is hand-sorted at Jashapur (Talala, Gir Somnath) and dispatched in breathable orchard corrugated boxes to preserve natural aroma and quality.', 'દરેક બોક્સ જશાપુર (તલાલા-ગીર) થી તાજી હવાની અવરજવર વાળા મજબૂત બોક્સમાં રવાના થાય છે.'],
                ['Delivery Timelines', 'ડિલિવરી સમયમર્યાદા', 'Same-day delivery across Talala & Junagadh; 1-2 business days for major Gujarat cities depending on courier connectivity and serviceable PIN codes.', 'તલાલા અને જૂનાગઢમાં તે જ દિવસે તથા ગુજરાતના અન્ય મુખ્ય શહેરોમાં ૧-૨ દિવસમાં ડિલિવરી મળે છે.']
            ]
        ],
        'cookies' => [
            'title_en' => 'Cookie Policy',
            'title_gu' => 'કૂકી પોલિસી',
            'sections' => [
                ['Essential Security Cookies', 'સુરક્ષા અને સેશન કૂકીઝ', 'We use strictly necessary HTTPOnly cookies (`PHPSESSID`, role isolation cookies) and local browser storage to keep your login active, maintain language preference (English/Gujarati), and preserve your shopping cart.', 'વેબસાઇટ લોગિન સુરક્ષા, ભાષા પસંદગી (અંગ્રેજી/ગુજરાતી) અને કાર્ટ સાચવવા માટે જરૂરી સુરક્ષિત સેશન કૂકીઝ વપરાય છે.']
            ]
        ]
    ];

    $doc = $policies[$policy_key] ?? $policies['privacy'];
    $page_title_en = $doc['title_en'] . ' | Raj Krupa Mango Farm';
    require_once __DIR__ . '/header.php';
    ?>
    <main class="max-w-4xl mx-auto w-full px-4 sm:px-6 py-10 space-y-6">
        <div class="glass-card rounded-3xl p-6 sm:p-10 space-y-6">
            <div class="border-b border-stone-800 pb-4 space-y-1">
                <span class="text-[11px] font-bold uppercase text-gold-400 lang-el" data-en="Legal &amp; Compliance" data-gu="કાયદાકીય અને નીતિ માહિતી">Legal &amp; Compliance</span>
                <h1 class="text-2xl sm:text-3xl font-black text-white lang-el" data-en="<?= e($doc['title_en']); ?>" data-gu="<?= e($doc['title_gu']); ?>"><?= e($doc['title_en']); ?></h1>
                <p class="text-xs text-stone-400 lang-el" data-en="Effective Year: 2026 &bull; Raj Krupa Mango Farm, Talala (Gir)" data-gu="અસરકારક વર્ષ: ૨૦૨૬ &bull; રાજ કૃપા મેંગો ફાર્મ, તલાલા (ગીર)">Effective Year: 2026 &bull; Raj Krupa Mango Farm, Talala (Gir)</p>
            </div>
            <div class="space-y-5 text-xs sm:text-sm">
                <?php foreach ($doc['sections'] as $sec): ?>
                <section class="p-4 rounded-2xl bg-onyx-900/75 border border-stone-800 space-y-2">
                    <h2 class="text-base font-bold text-gold-300 lang-el" data-en="<?= e($sec[0]); ?>" data-gu="<?= e($sec[1]); ?>"><?= e($sec[0]); ?></h2>
                    <p class="text-stone-300 leading-relaxed lang-el" data-en="<?= e($sec[2]); ?>" data-gu="<?= e($sec[3]); ?>"><?= e($sec[2]); ?></p>
                </section>
                <?php endforeach; ?>
            </div>
            <?php if ($policy_key === 'refund'): ?>
            <div class="flex flex-wrap gap-3 border-t border-stone-800 pt-5 text-xs">
                <a href="https://wa.me/91<?= e($site_wa); ?>" target="_blank" rel="noopener noreferrer" class="gold-btn inline-flex items-center gap-2 px-4 py-2.5"><i class="fa-brands fa-whatsapp"></i><span class="lang-el" data-en="Contact us on WhatsApp" data-gu="WhatsApp પર સંપર્ક કરો">Contact us on WhatsApp</span></a>
                <a href="<?= e(app_url('index.php#contact-help')); ?>" data-lang-link class="inline-flex items-center gap-2 rounded-xl border border-stone-700 px-4 py-2.5 font-bold text-stone-200 hover:border-gold-500"><i class="fa-solid fa-envelope"></i><span class="lang-el" data-en="Contact Orchard Support" data-gu="ફાર્મ સપોર્ટનો સંપર્ક કરો">Contact Orchard Support</span></a>
            </div>
            <?php endif; ?>
            <div class="flex flex-wrap gap-2 pt-2 text-xs">
                <a href="<?= e(app_url('privacy.php')); ?>" data-lang-link class="px-3 py-1.5 rounded-xl bg-onyx-850 border border-stone-700 hover:border-gold-500">Privacy</a>
                <a href="<?= e(app_url('terms.php')); ?>" data-lang-link class="px-3 py-1.5 rounded-xl bg-onyx-850 border border-stone-700 hover:border-gold-500">Terms</a>
                <a href="<?= e(app_url('refund.php')); ?>" data-lang-link class="px-3 py-1.5 rounded-xl bg-onyx-850 border border-stone-700 hover:border-gold-500">Refund</a>
                <a href="<?= e(app_url('shipping.php')); ?>" data-lang-link class="px-3 py-1.5 rounded-xl bg-onyx-850 border border-stone-700 hover:border-gold-500">Shipping</a>
                <a href="<?= e(app_url('cookies.php')); ?>" data-lang-link class="px-3 py-1.5 rounded-xl bg-onyx-850 border border-stone-700 hover:border-gold-500">Cookies</a>
            </div>
        </div>
    </main>
    <?php
    require_once __DIR__ . '/footer.php';
}
