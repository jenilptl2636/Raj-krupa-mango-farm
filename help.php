<?php
/**
 * help.php
 * Tables used: `faqs`, `settings`
 * Dedicated Customer Help Center featuring Dynamic FAQs, Help Articles, FAQ Images & Support Actions.
 */
require_once __DIR__ . '/config/app.php';
$conn = get_db_connection();

$faqs = [];
$articles = [];
if ($conn) {
    $res = @mysqli_query($conn, "SELECT * FROM `faqs` WHERE `is_active` = 1 ORDER BY `sort_order` ASC, `id` ASC");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            if (($row['entry_type'] ?? 'faq') === 'article') $articles[] = $row;
            else $faqs[] = $row;
        }
    }
}

$page_title_en = 'Help Center & FAQs | Raj Krupa Mango Farm';
$active_nav = 'help';
require_once __DIR__ . '/includes/header.php';
?>

<main class="max-w-5xl mx-auto w-full px-4 sm:px-6 py-8 space-y-10">
    <section class="glass-card rounded-3xl p-6 sm:p-8 text-center space-y-3">
        <span class="px-3 py-1 rounded-full bg-gold-500/15 border border-gold-500/35 text-gold-300 text-xs font-bold inline-block lang-el"
              data-en="Raj Krupa Customer Support Desk" data-gu="રાજ કૃપા ગ્રાહક સહાય કેન્દ્ર">Raj Krupa Customer Support Desk</span>
        <h1 class="text-2xl sm:text-4xl font-black text-white lang-el" data-en="Help Center, Guides &amp; FAQs" data-gu="મદદ કેન્દ્ર, માર્ગદર્શિકા અને પ્રશ્નોત્તરી">Help Center, Guides &amp; FAQs</h1>
        <div class="max-w-lg mx-auto pt-2">
            <input type="text" id="helpSearchInput" oninput="filterHelp()"
                   data-ph-en="Search FAQs or help articles..." data-ph-gu="પ્રશ્નો અથવા મદદ લેખો શોધો..."
                   placeholder="Search FAQs or help articles..." class="rkm-input w-full px-4 py-3 text-sm">
        </div>
    </section>

    <?php if (!empty($articles)): ?>
    <section class="space-y-4">
        <h2 class="text-xl font-black text-gold-300 lang-el" data-en="Orchard Help Articles" data-gu="ઉપયોગી માર્ગદર્શિકા લેખો">Orchard Help Articles</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <?php foreach ($articles as $art): ?>
            <article class="help-card glass-card rounded-3xl p-6 space-y-3 text-xs"
                     data-search="<?= e($art['question_en'] . ' ' . $art['question_gu'] . ' ' . $art['answer_en'] . ' ' . $art['answer_gu']); ?>">
                <?php if (!empty($art['image_url'])): ?>
                    <img src="<?= e(resolve_media_url($art['image_url'], 'banner')); ?>" alt="Help Article Image" class="w-full h-44 object-cover rounded-2xl border border-stone-800">
                <?php endif; ?>
                <h3 class="text-base font-black text-white lang-el" data-en="<?= e($art['question_en']); ?>" data-gu="<?= e($art['question_gu']); ?>"><?= e($art['question_en']); ?></h3>
                <p class="text-stone-300 leading-relaxed lang-el" data-en="<?= e($art['answer_en']); ?>" data-gu="<?= e($art['answer_gu']); ?>"><?= e($art['answer_en']); ?></p>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="glass-card rounded-3xl p-6 sm:p-8 space-y-4">
        <h2 class="text-xl font-black text-white lang-el" data-en="Frequently Asked Questions" data-gu="વારંવાર પૂછાતા પ્રશ્નો">Frequently Asked Questions</h2>
        <div class="space-y-3 text-xs">
            <?php if (empty($faqs)): ?>
                <p class="text-stone-400">No FAQs published yet.</p>
            <?php else: foreach ($faqs as $idx => $fq): ?>
            <details <?= $idx === 0 ? 'open' : ''; ?> class="help-card p-4 rounded-2xl bg-onyx-900 border border-stone-800 space-y-2"
                     data-search="<?= e($fq['question_en'] . ' ' . $fq['question_gu'] . ' ' . $fq['answer_en'] . ' ' . $fq['answer_gu']); ?>">
                <summary class="font-bold text-gold-300 cursor-pointer text-sm lang-el" data-en="<?= e($fq['question_en']); ?>" data-gu="<?= e($fq['question_gu']); ?>"><?= e($fq['question_en']); ?></summary>
                <p class="text-stone-300 leading-relaxed mt-2 lang-el" data-en="<?= e($fq['answer_en']); ?>" data-gu="<?= e($fq['answer_gu']); ?>"><?= e($fq['answer_en']); ?></p>
                <?php if (!empty($fq['image_url'])): ?>
                    <img src="<?= e(resolve_media_url($fq['image_url'], 'banner')); ?>" alt="FAQ visual" class="w-full max-w-md h-44 object-cover rounded-xl border border-stone-700 mt-2">
                <?php endif; ?>
            </details>
            <?php endforeach; endif; ?>
        </div>
    </section>
</main>

<script>
function filterHelp() {
    const q = (document.getElementById('helpSearchInput').value || '').trim().toLowerCase();
    document.querySelectorAll('.help-card').forEach((el) => {
        const txt = (el.getAttribute('data-search') || '').toLowerCase();
        el.classList.toggle('hidden', q && !txt.includes(q));
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
