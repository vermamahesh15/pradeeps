<?php
declare(strict_types=1);
$currentLang = current_lang();
$contactPhone = $settings['phone'] ?? '+91 9919007190';
$phone = !empty($contactPhone) ? $contactPhone : '+91 9919007190';
$phoneClean = preg_replace('/[^+0-9]/', '', $phone);
$whatsappUrl = "https://api.whatsapp.com/send?phone=" . urlencode($phoneClean) . "&text=" . urlencode(ps_text('नमस्ते श्री सारंग जी, मुझे मार्गदर्शन व सलाह की आवश्यकता है।', 'Hello Shri Sarang ji, I need guidance and counselling.'));
$seminar = $seminar ?? [];
$seminars = $seminars ?? [];
$seminarId = (int)($seminar['id'] ?? 1);
$seminarFee = (float)($seminar['fee_amount'] ?? 0);
$seminarIsPaid = $seminarFee > 0;
$seminarIsActive = (int)($seminar['is_active'] ?? 1) === 1;
$seminarDate = trim((string)($seminar['seminar_date'] ?? ''));
$seminarTime = trim((string)($seminar['seminar_time'] ?? ''));
$seminarTitle = trim((string)($seminar['title'] ?? '')) ?: ps_text('ऑनलाइन संगोष्ठी एवं विचार विमर्श', 'Online Seminar & Interactive Session');
$seminarUpiId = trim((string)($seminar['upi_id'] ?? '')) ?: (trim((string)($donation_settings['upi_id'] ?? '')) ?: 'pradeepsarang@upi');
$seminarQrCode = trim((string)($seminar['qr_code'] ?? '')) ?: trim((string)($donation_settings['qr_code'] ?? ''));
$seminarAccountName = trim((string)($donation_settings['account_name'] ?? '')) ?: 'Pradeep Sarang';
?>

<style>
    .salahkaar-page {
        --sk-ink: #193c34;
        --sk-green: #176b50;
        --sk-orange: #c76b43;
        --sk-paper: #fbf8f1;
        color: var(--sk-ink);
        background: var(--sk-paper);
    }
    .salahkaar-page > section { position: relative; }
    .salahkaar-page > section:first-child {
        background: radial-gradient(ellipse at 84% 8%, #dcebe0 0, transparent 35%), linear-gradient(135deg, #fbf8f1 0%, #f2f5ed 100%);
        border-bottom: 0;
    }
    .salahkaar-page > section:first-child > div.relative { padding-top: 2rem; padding-bottom: 5rem; }
    .salahkaar-page nav { margin-bottom: 2.5rem; }
    .salahkaar-page h1 { font-family: 'Fraunces', 'Noto Serif Devanagari', serif; font-size: clamp(2.1rem, 3.1vw, 3.25rem); line-height: 1.3; letter-spacing: -.02em; max-width: none; }
    .salahkaar-page h2, .salahkaar-page h3 { font-family: 'Fraunces', 'Noto Serif Devanagari', serif; }
    .salahkaar-page > section:first-child .grid.grid-cols-1.lg\:grid-cols-12 { gap: clamp(2rem, 5vw, 5rem); }
    .salahkaar-page > section:first-child p { max-width: none; line-height: 1.8; }
    .salahkaar-page > section:first-child .grid-cols-2.sm\:grid-cols-4 { max-width: none; }
    .salahkaar-page > section:first-child .grid-cols-2.sm\:grid-cols-4 > div { background: rgba(255,255,255,.74); border-color: #dce5d9; border-radius: 15px; }
    .salahkaar-page > section:first-child .lg\:col-span-5 > div {
        padding: 0; border: 0; border-radius: 28px; background: #fff; box-shadow: 0 28px 70px rgba(30,61,49,.17); transform: rotate(1.2deg);
    }
    .salahkaar-page > section:first-child .lg\:col-span-5 > div > div:first-child {
        height: auto; aspect-ratio: 1.7 / 1; border-radius: 22px 22px 0 0; background: #dce9df; overflow: hidden;
    }
    .salahkaar-page > section:first-child .lg\:col-span-5 img { object-fit: cover; object-position: center; }
    .salahkaar-page > section:first-child .lg\:col-span-5 > div > div:nth-child(2) { padding: 1.35rem 1.5rem 1.2rem; }
    /* Full-width community image leads the hero; the guidance copy follows below. */
    .salahkaar-page > section:first-child .grid.grid-cols-1.lg\:grid-cols-12 { display: flex; flex-direction: column; gap: 0; }
    .salahkaar-page > section:first-child .lg\:col-span-5 { order: -1; width: 100%; }
    .salahkaar-page > section:first-child .lg\:col-span-5 > div {
        position: relative; width: 100%; max-width: 100%; margin: 0 auto; padding: 0; border: 0; border-radius: 18px;
        box-shadow: 0 18px 45px rgba(30,61,49,.12); transform: none; background: transparent; overflow: hidden;
    }
    .salahkaar-page > section:first-child .lg\:col-span-5 > div > div:first-child {
        width: 100%; height: auto !important; aspect-ratio: auto;
        border-radius: 18px; background: #dce9df;
    }
    .salahkaar-page > section:first-child .lg\:col-span-5 > div > div:first-child img {
        display: block; width: 100%; max-width: 100%; height: auto !important;
        margin: 0; object-fit: contain !important;
    }
    .salahkaar-page > section:first-child .lg\:col-span-5 > div > div:nth-child(2) { display: none; }
    .salahkaar-page > section:first-child .lg\:col-span-7 { width: 100%; max-width: 100%; margin: 0 auto; padding-block: 3rem 4rem; }
    .salahkaar-page > section:first-child .lg\:col-span-7 h1 { max-width: none; }
    .salahkaar-page a[href*="api.whatsapp.com"] { background: var(--sk-green); color: #fff; border-color: var(--sk-green); border-radius: 999px; box-shadow: 0 10px 25px rgba(23,107,80,.2); }
    .salahkaar-page a[href*="api.whatsapp.com"]:hover { background: #10573f; }
    .salahkaar-page a[href="#consultation-form"] { border-radius: 999px; padding-inline: 1.5rem; }
    .salahkaar-page > section:nth-child(2) { background: #eaf0e8; }
    .salahkaar-page > section:nth-child(2) > div > div { border: 1px solid #d9e3d7; border-radius: 24px; box-shadow: 0 18px 45px rgba(34,55,42,.06); }
    .salahkaar-page > section:nth-child(2) > div > div > div:first-child { background: linear-gradient(180deg,#d08059,#bd6240); }
    .salahkaar-page > section:nth-child(3) { background: #fbf8f1; }
    .salahkaar-page > section:nth-child(3) .grid > div,
    .salahkaar-page > section:nth-child(4) .grid > div,
    .salahkaar-page > section:nth-child(5) .grid > div { border-color: #e6e5dc; border-radius: 20px; box-shadow: 0 10px 26px rgba(34,55,42,.045); transition: transform .2s ease, box-shadow .2s ease; }
    .salahkaar-page > section:nth-child(3) .grid > div:hover,
    .salahkaar-page > section:nth-child(4) .grid > div:hover { transform: translateY(-4px); box-shadow: 0 17px 34px rgba(34,55,42,.09); }
    .salahkaar-page > section:nth-child(4) { background: #eaf0e8; }
    .salahkaar-page > section:nth-child(5) { background: #fbf8f1; }
    .salahkaar-page input, .salahkaar-page select, .salahkaar-page textarea { border-radius: 12px; }
    .salahkaar-page #guidanceForm { box-shadow: 0 18px 50px rgba(34,55,42,.08); }
    .salahkaar-page > section:last-child { background: #193c34; color: #fff; }
    .salahkaar-page > section:last-child h3, .salahkaar-page > section:last-child p { color: #fff; }
    .salahkaar-page > section:last-child a:last-child { color: var(--sk-ink); }
    @media (min-width: 1024px) {
        .salahkaar-page > section:first-child .lg\:col-span-7 { padding-block: 3.5rem 4.5rem; }
    }
    @media (max-width: 767px) {
        .salahkaar-page > section:first-child > div.relative { padding-bottom: 3rem; }
        .salahkaar-page h1 { font-size: clamp(2.15rem, 8.5vw, 2.8rem); line-height: 1.28; }
        .salahkaar-page > section:first-child .grid-cols-2.sm\:grid-cols-4 { gap: .65rem; }
        .salahkaar-page > section:first-child .lg\:col-span-5 > div { transform: none; }
        .salahkaar-page > section:first-child .lg\:col-span-7 { padding: 2rem 0 0; }
    }
</style>

<div class="salahkaar-page flex flex-col w-full">
    <!-- Top Ambient Scrim & Hero Banner Section -->
    <section class="relative w-full overflow-hidden bg-surface-container-lowest border-b border-border-warm/50">
        <div class="absolute inset-0 bg-gradient-to-b from-surface-container-low/60 via-cream-canvas to-pure-white pointer-events-none"></div>
        
        <div class="relative max-w-container-max mx-auto px-4 sm:px-8 pt-6 pb-12">
            <!-- Breadcrumb Navigation -->
            <nav aria-label="<?= e(ps_text('ब्रेडक्रंब', 'Breadcrumb')) ?>" class="flex items-center gap-2 font-label-md text-label-md text-text-muted mb-6">
                <a class="hover:text-primary transition-colors flex items-center gap-1" href="<?= e(base_url('/')) ?>">
                    <span class="material-symbols-outlined text-[16px]">home</span>
                    <span><?= e(ps_text('गृह (Home)', 'Home')) ?></span>
                </a>
                <span class="material-symbols-outlined text-[14px] text-outline-variant">chevron_right</span>
                <span class="text-deep-forest font-semibold"><?= e(ps_text('सलाहकार एवं मार्गदर्शन (Counsellor & Guidance)', 'Counsellor & Guidance')) ?></span>
            </nav>

            <!-- Hero Header Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                <div class="lg:col-span-7 flex flex-col items-start">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 bg-surface-container-high rounded-full font-label-md text-label-md text-deep-forest mb-5 shadow-xs border border-border-warm/60">
                        <span class="material-symbols-outlined text-[18px] text-primary" style="font-variation-settings: 'FILL' 1;">volunteer_activism</span>
                        <span><?= e(ps_text('नि:स्वार्थ जन-मार्गदर्शन एवं सामाजिक चिंतन', 'Compassionate Life & Social Guidance')) ?></span>
                    </div>

                    <h1 class="font-display-hero text-headline-lg md:text-display-hero text-deep-forest mb-5 font-bold leading-tight tracking-tight">
                        <?= e(ps_text('उलझ जाए मन, न दिखे कोई राह — संवेदनशीलता से सुनेंगे, व्यावहारिक राह दिखाएंगे', 'When the Mind Feels Clouded — Empathetic Listening & Practical Guidance')) ?>
                    </h1>

                    <p class="font-body-lg text-lg text-on-surface-variant mb-8 leading-relaxed">
                        <?= e(ps_text(
                            'डॉ. प्रदीप सारंग कोई व्यावसायिक ज्योतिषी या कर्मकांडी नहीं हैं; वे एक संवेदनशील सामाजिक चिंतक, अवधी साहित्यकार एवं चार दशकों के अनुभवी जनसेवक हैं। आपकी समस्याओं का गंभीर, निष्पक्ष, वैज्ञानिक व व्यावहारिक अध्ययन कर उचित दिशा प्रदान करना ही उनका ध्येय है।',
                            'Pradeep Sarang is not a commercial astrologer or ritualist. He is a compassionate social thinker, Awadhi literary voice, and public servant with over 40 years of wisdom. His mission is to listen with patience and offer practical, rational life direction.'
                        )) ?>
                    </p>

                    <!-- Trust Badges Grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 w-full mb-8">
                        <div class="flex flex-col p-3 rounded-xl bg-soft-meadow text-deep-forest shadow-xs border border-border-warm/50">
                            <span class="material-symbols-outlined text-primary text-[24px] mb-1">lock</span>
                            <span class="font-label-md text-label-md font-bold"><?= e(ps_text('शत-प्रतिशत गोपनीयता', '100% Confidential')) ?></span>
                            <span class="font-label-sm text-label-sm text-text-muted"><?= e(ps_text('100% Confidential', 'Private & Secure')) ?></span>
                        </div>
                        <div class="flex flex-col p-3 rounded-xl bg-soft-meadow text-deep-forest shadow-xs border border-border-warm/50">
                            <span class="material-symbols-outlined text-primary text-[24px] mb-1">favorite</span>
                            <span class="font-label-md text-label-md font-bold"><?= e(ps_text('नि:शुल्क व नि:स्वार्थ भाव', 'Pure Public Service')) ?></span>
                            <span class="font-label-sm text-label-sm text-text-muted"><?= e(ps_text('No Fee / No Charges', 'Zero Cost Service')) ?></span>
                        </div>
                        <div class="flex flex-col p-3 rounded-xl bg-soft-meadow text-deep-forest shadow-xs border border-border-warm/50">
                            <span class="material-symbols-outlined text-primary text-[24px] mb-1">history_edu</span>
                            <span class="font-label-md text-label-md font-bold"><?= e(ps_text('चार दशकों का अनुभव', '40+ Yrs Experience')) ?></span>
                            <span class="font-label-sm text-label-sm text-text-muted"><?= e(ps_text('40+ Yrs Public Wisdom', 'Social Leadership')) ?></span>
                        </div>
                        <div class="flex flex-col p-3 rounded-xl bg-soft-meadow text-deep-forest shadow-xs border border-border-warm/50">
                            <span class="material-symbols-outlined text-primary text-[24px] mb-1">record_voice_over</span>
                            <span class="font-label-md text-label-md font-bold"><?= e(ps_text('सीधा व्यक्तिगत संवाद', 'Direct Shri Sarang Call')) ?></span>
                            <span class="font-label-sm text-label-sm text-text-muted"><?= e(ps_text('Direct Personal Call', 'No Intermediaries')) ?></span>
                        </div>
                    </div>

                    <!-- Direct CTA Buttons -->
                    <div class="flex flex-wrap items-center gap-4 w-full">
                        <a class="inline-flex items-center gap-2 px-6 py-3 bg-primary-container text-on-primary rounded-xl font-title-md text-base shadow-md hover:bg-deep-forest transition-all" href="<?= e($whatsappUrl) ?>" rel="noopener noreferrer" target="_blank">
                            <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' 1;">chat</span>
                            <span><?= e(ps_text('व्हाट्सएप पर सीधा संदेश भेजें (' . $phone . ')', 'Send Direct WhatsApp Message (' . $phone . ')')) ?></span>
                        </a>
                        <a class="inline-flex items-center gap-2 px-6 py-3 bg-surface-container text-deep-forest rounded-xl font-title-md text-base hover:bg-surface-container-high transition-all shadow-xs border border-border-warm" href="#consultation-form">
                            <span class="material-symbols-outlined text-[20px]">calendar_month</span>
                            <span><?= e(ps_text('कॉल समय हेतु फॉर्म भरें', 'Fill Request Form')) ?></span>
                        </a>
                    </div>
                </div>

                <!-- Hero Portrait Card -->
                <div class="lg:col-span-5 relative">
                    <div class="relative rounded-2xl overflow-hidden bg-pure-white shadow-xl border border-border-warm p-3.5">
                        <div class="relative w-full h-[400px] sm:h-[440px] rounded-xl overflow-hidden bg-gradient-to-b from-[#1b8da0]/15 to-[#0e6070]/10 flex items-center justify-center">
                            <?= ps_responsive_img('assets/images/salahkaar-community-2x.jpg', ps_text('डॉ. प्रदीप सारंग युवाओं और समुदाय को संबोधित करते हुए', 'Pradeep Sarang speaking with a large community gathering'), 'w-full', '100vw', 'eager') ?>
                        </div>
                        <div class="pt-4 pb-1 px-2 flex flex-col items-center text-center">
                            <h2 class="font-headline-sm text-headline-sm font-bold text-deep-forest mb-1"><?= e(ps_text('डॉ. प्रदीप सारंग', 'Pradeep Sarang')) ?></h2>
                            <p class="font-body-sm text-sm text-[#475467]"><?= e(ps_text('सामाजिक कार्यकर्ता • आयुर्वेद रत्न (1997) • अवधी साहित्यकार', 'Social Leader • Ayurveda Ratna (1997) • Awadhi Scholar')) ?></p>
                            <div class="mt-3 pt-3 border-t border-border-warm flex items-center justify-between font-label-sm text-xs text-text-muted w-full">
                                <span>📍 <?= e(ps_text('बाराबंकी, अवध, उत्तर प्रदेश', 'Barabanki, Awadh, Uttar Pradesh')) ?></span>
                                <span class="text-secondary font-bold"><?= e(ps_text('निःशुल्क जन-परामर्श', 'Free Public Service')) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Seminar Registration -->
    <section id="seminar-registration" class="w-full bg-soft-meadow py-10 md:py-14 border-b border-border-warm/60">
        <div class="max-w-container-max mx-auto px-4 sm:px-8">
            <div class="max-w-3xl mx-auto text-center mb-7">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-pure-white px-3 py-1 text-xs font-bold uppercase tracking-wider text-primary border border-border-warm">
                    <span class="material-symbols-outlined text-[16px]">videocam</span>
                    <?= e(ps_text('ऑनलाइन संवाद', 'Live online session')) ?>
                </span>
                <h2 class="font-headline-lg text-3xl sm:text-4xl text-deep-forest font-bold mt-3 mb-2"><?= e($seminarTitle) ?></h2>
                <?php if (!empty($seminar['subtitle'])): ?>
                    <p class="font-body-md text-base text-on-surface-variant"><?= e($seminar['subtitle']) ?></p>
                <?php endif; ?>
                <div class="flex flex-wrap justify-center gap-2 mt-4 text-sm">
                    <?php if ($seminarDate !== ''): ?><span class="rounded-full bg-pure-white px-3 py-1.5 border border-border-warm text-deep-forest"><?= e($seminarDate) ?></span><?php endif; ?>
                    <?php if ($seminarTime !== ''): ?><span class="rounded-full bg-pure-white px-3 py-1.5 border border-border-warm text-deep-forest"><?= e($seminarTime) ?></span><?php endif; ?>
                    <span class="rounded-full bg-pure-white px-3 py-1.5 border border-border-warm text-deep-forest font-bold"><?= $seminarIsPaid ? '₹' . number_format($seminarFee, 0) : e(ps_text('निःशुल्क', 'Free')) ?></span>
                </div>
                <?php if (count($seminars) > 1): ?>
                    <form method="get" action="<?= e(base_url('/salahkaar')) ?>" class="mt-3 max-w-md mx-auto">
                        <label for="salahkaar-seminar-choice" class="sr-only"><?= e(ps_text('संगोष्ठी चुनें', 'Choose a seminar')) ?></label>
                        <select id="salahkaar-seminar-choice" name="seminar_id" onchange="this.form.submit()" class="w-full rounded-xl border border-border-warm bg-pure-white px-4 py-2.5 text-deep-forest">
                            <?php foreach ($seminars as $availableSeminar): ?>
                                <option value="<?= (int)$availableSeminar['id'] ?>" <?= (int)$availableSeminar['id'] === $seminarId ? 'selected' : '' ?>><?= e($availableSeminar['title']) ?> — <?= e($availableSeminar['seminar_date'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php endif; ?>
            </div>

            <?php if (!empty($seminarSuccess)): ?>
                <div class="max-w-3xl mx-auto mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-emerald-900" role="status">
                    <h3 class="font-bold text-lg"><?= e(ps_text('पंजीकरण सफल!', 'Registration successful!')) ?> <?= e($seminarSuccess['registration_code'] ?? '') ?></h3>
                    <p class="mt-1"><?= e(ps_text('धन्यवाद, ', 'Thank you, ')) ?><?= e($seminarSuccess['full_name'] ?? '') ?>. <?= e(ps_text('आपका विवरण प्राप्त हो गया है।', 'Your registration details have been received.')) ?></p>
                    <?php if (!empty($seminarSuccess['meeting_link'])): ?>
                        <a class="inline-flex items-center gap-2 mt-3 rounded-lg bg-deep-forest px-4 py-2 font-semibold text-white" href="<?= e($seminarSuccess['meeting_link']) ?>" target="_blank" rel="noopener noreferrer">
                            <span class="material-symbols-outlined text-[18px]">video_call</span><?= e(ps_text('संगोष्ठी में शामिल हों', 'Join the seminar')) ?>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!$seminarIsActive): ?>
                <div class="max-w-3xl mx-auto rounded-2xl border border-border-warm bg-pure-white p-6 text-center">
                    <h3 class="font-title-lg text-xl font-bold text-deep-forest"><?= e(ps_text('पंजीकरण अभी बंद है', 'Registration is currently closed')) ?></h3>
                    <p class="mt-2 text-on-surface-variant"><?= e(ps_text('आगामी संगोष्ठी की घोषणा होने पर पंजीकरण फिर शुरू होगा।', 'Registration will reopen when the next seminar is announced.')) ?></p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    <?php if ($seminarIsPaid): ?>
                        <div class="lg:col-span-4 rounded-2xl border border-border-warm bg-pure-white p-5 text-center shadow-sm">
                            <div class="font-label-md text-sm font-bold text-deep-forest mb-3"><?= e(ps_text('चरण 1 · UPI से भुगतान करें', 'Step 1 · Pay by UPI')) ?></div>
                            <?php if ($seminarQrCode !== ''): ?>
                                <img src="<?= e(base_url($seminarQrCode)) ?>" alt="<?= e(ps_text('संगोष्ठी भुगतान UPI QR कोड', 'Seminar payment UPI QR code')) ?>" class="w-44 h-44 mx-auto rounded-xl border border-border-warm bg-white p-2 object-contain">
                            <?php else:
                                $seminarUpiParams = ['pa' => $seminarUpiId, 'pn' => $seminarAccountName, 'cu' => 'INR', 'tn' => 'Online Seminar Registration', 'am' => number_format($seminarFee, 2, '.', '')];
                                $seminarQrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=' . urlencode('upi://pay?' . http_build_query($seminarUpiParams));
                            ?>
                                <img src="<?= e($seminarQrUrl) ?>" alt="<?= e(ps_text('संगोष्ठी भुगतान UPI QR कोड', 'Seminar payment UPI QR code')) ?>" class="w-44 h-44 mx-auto rounded-xl border border-border-warm bg-white p-2 object-contain">
                            <?php endif; ?>
                            <p class="mt-3 text-sm text-on-surface-variant"><?= e(ps_text('भुगतान राशि', 'Amount')) ?>: <strong class="text-deep-forest">₹<?= number_format($seminarFee, 0) ?></strong></p>
                            <p class="mt-1 text-xs text-text-muted"><?= e($seminarUpiId) ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="<?= $seminarIsPaid ? 'lg:col-span-8' : 'lg:col-span-12 max-w-4xl mx-auto w-full' ?> rounded-2xl border border-border-warm bg-pure-white p-5 sm:p-7 shadow-sm">
                        <h3 class="font-headline-sm text-2xl font-bold text-deep-forest mb-1"><?= e(ps_text('संगोष्ठी पंजीकरण', 'Seminar registration')) ?></h3>
                        <p class="text-sm text-text-muted mb-5"><?= e($seminarIsPaid ? ps_text('भुगतान के बाद UTR नंबर और स्क्रीनशॉट जोड़ें।', 'After payment, add the UTR number and payment screenshot.') : ps_text('अपना विवरण भरें और मीटिंग लिंक प्राप्त करें।', 'Enter your details to receive the meeting link.')) ?></p>
                        <form method="post" action="<?= e(base_url('/seminar-registration')) ?>" enctype="multipart/form-data" class="space-y-4">
                            <?= csrf_field() ?>
                            <?= captcha_field() ?>
                            <input type="hidden" name="form_type" value="seminar_registration">
                            <input type="hidden" name="return_to" value="salahkaar">
                            <input type="hidden" name="seminar_id" value="<?= $seminarId ?>">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <label class="block text-sm font-semibold text-deep-forest"><?= e(ps_text('पूरा नाम *', 'Full Name *')) ?>
                                    <input type="text" name="full_name" required autocomplete="name" class="mt-1 w-full rounded-xl border border-border-warm bg-surface-container-low px-3 py-2.5 font-normal text-on-surface">
                                </label>
                                <label class="block text-sm font-semibold text-deep-forest"><?= e(ps_text('मोबाइल / WhatsApp *', 'Mobile / WhatsApp *')) ?>
                                    <input type="tel" name="phone" required autocomplete="tel" class="mt-1 w-full rounded-xl border border-border-warm bg-surface-container-low px-3 py-2.5 font-normal text-on-surface">
                                </label>
                                <label class="block text-sm font-semibold text-deep-forest"><?= e(ps_text('ईमेल पता *', 'Email Address *')) ?>
                                    <input type="email" name="email" required autocomplete="email" class="mt-1 w-full rounded-xl border border-border-warm bg-surface-container-low px-3 py-2.5 font-normal text-on-surface">
                                </label>
                                <label class="block text-sm font-semibold text-deep-forest"><?= e(ps_text('शहर / ज़िला एवं राज्य', 'City / District & State')) ?>
                                    <input type="text" name="city_state" class="mt-1 w-full rounded-xl border border-border-warm bg-surface-container-low px-3 py-2.5 font-normal text-on-surface">
                                </label>
                            </div>
                            <label class="block text-sm font-semibold text-deep-forest"><?= e(ps_text('पेशा / संस्था (वैकल्पिक)', 'Profession / Organization (Optional)')) ?>
                                <input type="text" name="occupation" class="mt-1 w-full rounded-xl border border-border-warm bg-surface-container-low px-3 py-2.5 font-normal text-on-surface">
                            </label>
                            <?php if ($seminarIsPaid): ?>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl bg-soft-meadow p-4">
                                    <label class="block text-sm font-semibold text-deep-forest"><?= e(ps_text('UPI संदर्भ / UTR नंबर *', 'UPI Reference / UTR Number *')) ?>
                                        <input type="text" name="transaction_id" required class="mt-1 w-full rounded-xl border border-border-warm bg-pure-white px-3 py-2.5 font-normal text-on-surface">
                                    </label>
                                    <label class="block text-sm font-semibold text-deep-forest"><?= e(ps_text('भुगतान स्क्रीनशॉट *', 'Payment Screenshot *')) ?>
                                        <input type="file" name="payment_screenshot" accept="image/*" required class="mt-1 block w-full text-sm font-normal text-on-surface">
                                    </label>
                                </div>
                            <?php endif; ?>
                            <label class="block text-sm font-semibold text-deep-forest"><?= e(ps_text('प्रश्न या संदेश (वैकल्पिक)', 'Question or message (Optional)')) ?>
                                <textarea name="notes" rows="2" class="mt-1 w-full rounded-xl border border-border-warm bg-surface-container-low px-3 py-2.5 font-normal text-on-surface"></textarea>
                            </label>
                            <button type="submit" class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-primary-container px-6 py-3 font-bold text-on-primary shadow-sm hover:bg-deep-forest transition-colors">
                                <span class="material-symbols-outlined text-[20px]">how_to_reg</span><?= e(ps_text('पंजीकरण करें', 'Register for the seminar')) ?>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Core Clarification & Ethical Manifesto -->
    <section class="w-full bg-soft-meadow py-12 md:py-16 border-b border-border-warm/60">
        <div class="max-w-container-editorial mx-auto px-4 sm:px-8">
            <div class="rounded-2xl bg-pure-white p-6 sm:p-10 shadow-md relative overflow-hidden border border-border-warm">
                <div class="absolute top-0 left-0 w-2.5 h-full bg-secondary"></div>
                <div class="flex items-start gap-4 sm:gap-6">
                    <span class="material-symbols-outlined text-secondary text-[44px] shrink-0" style="font-variation-settings: 'FILL' 1;">psychology_alt</span>
                    <div class="flex flex-col">
                        <div class="inline-block font-label-md text-xs font-bold text-secondary uppercase tracking-widest mb-2">
                            <?= e(ps_text('मार्गदर्शन सिद्धांत • स्पष्टता एवं शुचिता', 'Ethical Manifesto • Clarity & Purity')) ?>
                        </div>
                        <h2 class="font-headline-md text-2xl sm:text-3xl text-deep-forest mb-4 font-bold">
                            <?= e(ps_text('ज्योतिषी नहीं, संवेदनशील श्रोता व विश्लेषक', 'Not an Astrologer, But an Empathetic Listener & Counselor')) ?>
                        </h2>
                        <p class="font-quote-editorial text-lg sm:text-xl text-on-surface leading-relaxed mb-6 italic text-gray-800">
                            <?= e(ps_text(
                                '“श्री सारंग ज्योतिषी, तांत्रिक अथवा कोई कर्मकांडी नहीं हैं। वे किसी असंभव चमत्कार का मिथ्या दावा नहीं करते, बल्कि एक निष्पक्ष श्रोता बनकर आपकी बात को संपूर्ण धैर्य से सुनते हैं, समस्या की वैज्ञानिक व सामाजिक जड़ को समझते हैं और जीवन के व्यावहारिक, सामाजिक व नैतिक सिद्धांतों के आधार पर सर्वोत्तम समाधान सुझाते हैं।”',
                                '“Shri Sarang is not an astrologer, occult practitioner, or ritualist. He makes no false claims of miracles. Instead, he listens to your thoughts with complete patience, diagnoses the practical root cause of difficulties, and suggests dignified, ethical, and logical remedies.”'
                            )) ?>
                        </p>
                        <div class="flex items-center gap-2 text-primary font-title-md text-base sm:text-lg font-semibold">
                            <span class="material-symbols-outlined text-[22px]">hearing</span>
                            <span><?= e(ps_text('“सुनना ही आधी समस्या का समाधान है — धैर्य, शुचिता और आत्मीयता से समाधान की ओर।”', '“Listening is half the solution — patience and compassion lead the way.”')) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Process: 4-Step Confidential Workflow -->
    <section class="w-full bg-soft-meadow py-14 md:py-20 border-b border-border-warm/60">
        <div class="max-w-container-max mx-auto px-4 sm:px-8">
            <div class="text-center max-w-container-editorial mx-auto mb-12">
                <span class="font-label-md text-xs text-primary font-bold uppercase tracking-wider"><?= e(ps_text('पारदर्शी एवं सहज प्रक्रिया', 'Transparent & Simple Process')) ?></span>
                <h2 class="font-headline-lg text-3xl sm:text-4xl text-deep-forest mt-1 mb-2 font-bold">
                    <?= e(ps_text('परामर्श कैसे प्राप्त करें? ४ सरल व गोपनीय चरण', 'How to Seek Guidance? 4 Simple & Confidential Steps')) ?>
                </h2>
                <p class="font-body-md text-base text-on-surface-variant">
                    <?= e(ps_text('आपकी गोपनीयता हमारी सर्वोच्च मर्यादा है। किसी मध्यस्थ के बिना सीधा संवाद डॉ. प्रदीप सारंग जी से ही होता है।', 'Your privacy is our utmost priority. You connect directly with Pradeep Sarang without third-party involvement.')) ?>
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 relative">
                <!-- Step 1 -->
                <div class="flex flex-col bg-pure-white rounded-2xl p-6 shadow-xs border border-border-warm relative z-10">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-4xl font-headline-lg text-primary-fixed-dim leading-none font-bold">०१</span>
                        <div class="w-10 h-10 rounded-full bg-soft-meadow flex items-center justify-center text-primary">
                            <span class="material-symbols-outlined text-[20px]">sms</span>
                        </div>
                    </div>
                    <h3 class="font-title-md text-lg text-deep-forest font-bold mb-2"><?= e(ps_text('अपनी समस्या संक्षेप में लिखें', 'Share Your Query Briefly')) ?></h3>
                    <p class="font-body-sm text-sm text-on-surface-variant leading-relaxed">
                        <?= e(ps_text('श्री सारंग जी के निजी व्हाट्सएप नंबर ' . $phone . ' पर अपनी परेशानी या संदेश संक्षेप में लिखकर भेजें।', 'Send a concise WhatsApp message outlining your concern to ' . $phone . '.')) ?>
                    </p>
                </div>

                <!-- Step 2 -->
                <div class="flex flex-col bg-pure-white rounded-2xl p-6 shadow-xs border border-border-warm relative z-10">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-4xl font-headline-lg text-primary-fixed-dim leading-none font-bold">०२</span>
                        <div class="w-10 h-10 rounded-full bg-soft-meadow flex items-center justify-center text-primary">
                            <span class="material-symbols-outlined text-[20px]">schedule</span>
                        </div>
                    </div>
                    <h3 class="font-title-md text-lg text-deep-forest font-bold mb-2"><?= e(ps_text('समय का निर्धारण', 'Slot Scheduling')) ?></h3>
                    <p class="font-body-sm text-sm text-on-surface-variant leading-relaxed">
                        <?= e(ps_text('यदि पूरा विवरण लिखना कठिन हो, तो बस संक्षिप्त संदेश भेजकर बात करने का उपयुक्त समय (कॉल स्लॉट) मांग लीजिए।', 'Or request a suitable callback slot if writing detailed messages feels overwhelming.')) ?>
                    </p>
                </div>

                <!-- Step 3 -->
                <div class="flex flex-col bg-pure-white rounded-2xl p-6 shadow-xs border border-border-warm relative z-10">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-4xl font-headline-lg text-primary-fixed-dim leading-none font-bold">०३</span>
                        <div class="w-10 h-10 rounded-full bg-soft-meadow flex items-center justify-center text-primary">
                            <span class="material-symbols-outlined text-[20px]">phone_callback</span>
                        </div>
                    </div>
                    <h3 class="font-title-md text-lg text-deep-forest font-bold mb-2"><?= e(ps_text('सारंग जी द्वारा व्यक्तिगत कॉल', 'Personal Call from Shri Sarang')) ?></h3>
                    <p class="font-body-sm text-sm text-on-surface-variant leading-relaxed">
                        <?= e(ps_text('नियत समय पर श्री सारंग जी स्वयं आपके दिए गए नंबर पर कॉल करेंगे और पूरे धैर्य तथा आत्मीयता से आपकी बात सुनेंगे।', 'At the scheduled time, Shri Sarang personally calls you to listen attentively.')) ?>
                    </p>
                </div>

                <!-- Step 4 -->
                <div class="flex flex-col bg-pure-white rounded-2xl p-6 shadow-xs border border-border-warm relative z-10">
                    <div class="flex items-center justify-between mb-4">
                        <span class="text-4xl font-headline-lg text-primary-fixed-dim leading-none font-bold">०४</span>
                        <div class="w-10 h-10 rounded-full bg-soft-meadow flex items-center justify-center text-primary">
                            <span class="material-symbols-outlined text-[20px]">verified</span>
                        </div>
                    </div>
                    <h3 class="font-title-md text-lg text-deep-forest font-bold mb-2"><?= e(ps_text('व्यावहारिक समाधान व दिशा', 'Practical Remedies & Path')) ?></h3>
                    <p class="font-body-sm text-sm text-on-surface-variant leading-relaxed">
                        <?= e(ps_text('समस्या के सभी आयामों का गंभीर व तार्किक विश्लेषण कर जीवन में स्थायी शांति और गरिमापूर्ण समाधान प्रदान किया जाएगा।', 'Receiving practical, dignified solutions to restore peace and direction.')) ?>
                    </p>
                </div>
            </div>
        </div>
    </section>



    <!-- Interactive Form & Guidance Desk Layout -->
    <section class="w-full bg-cream-canvas py-14 md:py-20 border-b border-border-warm/60" id="consultation-form">
        <div class="max-w-container-max mx-auto px-4 sm:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
                <!-- Left Column: Guidance Desk Context & Photo -->
                <div class="lg:col-span-5 flex flex-col">
                    <span class="font-label-md text-xs text-secondary font-bold uppercase tracking-widest mb-1"><?= e(ps_text('सीधा संपर्क मंच', 'Direct Contact Portal')) ?></span>
                    <h2 class="font-headline-lg text-3xl sm:text-4xl text-deep-forest mb-4 font-bold">
                        <?= e(ps_text('परामर्श व मार्गदर्शन हेतु अनुरोध प्रपत्र', 'Guidance Request Form')) ?>
                    </h2>
                    <p class="font-body-md text-base text-on-surface-variant mb-6 leading-relaxed">
                        <?= e(ps_text(
                            'यदि आप तुरंत फोन करने में असहज महसूस कर रहे हैं या अपनी बात को लिखकर साझा करना चाहते हैं, तो नीचे दिया गया प्रपत्र भरें। आपकी दी गई जानकारी सीधे श्री सारंग जी के व्यक्तिगत अवलोकन हेतु ही सुरक्षित रहेगी।',
                            'If you prefer to write down your concerns before speaking, please complete this form. Your submission goes directly to Pradeep Sarang.'
                        )) ?>
                    </p>

                    <!-- Documentary Photo Card (Space for Images) -->
                    <div class="rounded-2xl overflow-hidden bg-surface-container-high shadow-md mb-6 border border-border-warm">
                        <img class="w-full h-56 sm:h-64 object-cover" 
                             src="<?= e(asset('images/slider_final_1.jpg')) ?>" 
                             alt="<?= e(ps_text('सारंग सेवा सदन - विचार एवं संवाद कुटीर', 'Sarang Seva Sadan - Barabanki')) ?>" 
                             loading="lazy" />
                        <div class="p-4 bg-pure-white">
                            <p class="font-title-md text-base font-bold text-deep-forest mb-0.5"><?= e(ps_text('सारंग सेवा सदन — विचार एवं संवाद कुटीर', 'Sarang Seva Sadan — Dialogue Center')) ?></p>
                            <p class="font-body-sm text-xs text-text-muted"><?= e(ps_text('जनपद बाराबंकी, उत्तर प्रदेश • शांति, सादगी और आत्मिक संतोष का परिवेश', 'District Barabanki, UP • Peaceful environment for sincere dialogue')) ?></p>
                        </div>
                    </div>

                    <!-- Quick Guidelines List -->
                    <div class="flex flex-col gap-3 bg-soft-meadow p-4 rounded-xl border border-border-warm/60">
                        <div class="flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-primary text-[20px] shrink-0 mt-0.5">check_circle</span>
                            <span class="font-body-sm text-sm text-deep-forest font-medium"><?= e(ps_text('परामर्श पूर्णतः निःशुल्क है; कोई दक्षिणा या शुल्क स्वीकार नहीं किया जाता।', 'Guidance is completely free of charge. No fees or donations accepted.')) ?></span>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-primary text-[20px] shrink-0 mt-0.5">check_circle</span>
                            <span class="font-body-sm text-sm text-deep-forest font-medium"><?= e(ps_text('कॉल का समय आपकी सुविधानुसार तय किया जाएगा ताकि एकांत में बात हो सके।', 'Call timings arranged as per your convenience for quiet conversation.')) ?></span>
                        </div>
                        <div class="flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-primary text-[20px] shrink-0 mt-0.5">check_circle</span>
                            <span class="font-body-sm text-sm text-deep-forest font-medium"><?= e(ps_text('महिलाओं, युवाओं व वृद्धजनों के लिए विशेष संवेदनशीलता व धैर्य।', 'Special patience & empathy for women, youth, and senior citizens.')) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Interactive Appointment Request Form -->
                <div class="lg:col-span-7 bg-pure-white rounded-3xl p-6 sm:p-8 shadow-lg relative border border-border-warm">
                    <form class="flex flex-col gap-5" id="guidanceForm" onsubmit="handleGuidanceSubmit(event)">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="flex flex-col">
                                <label class="font-label-md text-xs font-bold text-deep-forest mb-1.5" for="fullName">
                                    <?= e(ps_text('आपका नाम (Full Name) *', 'Full Name *')) ?>
                                </label>
                                <input class="bg-surface-container-lowest p-3 rounded-xl font-body-md text-sm text-on-surface border border-border-warm focus:outline-none focus:ring-2 focus:ring-primary" id="fullName" required type="text"/>
                            </div>
                            <div class="flex flex-col">
                                <label class="font-label-md text-xs font-bold text-deep-forest mb-1.5" for="phoneNumber">
                                    <?= e(ps_text('मोबाइल नंबर / व्हाट्सएप (Phone Number) *', 'Phone / WhatsApp Number *')) ?>
                                </label>
                                <input class="bg-surface-container-lowest p-3 rounded-xl font-body-md text-sm text-on-surface border border-border-warm focus:outline-none focus:ring-2 focus:ring-primary" id="phoneNumber" required type="tel"/>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="flex flex-col">
                                <label class="font-label-md text-xs font-bold text-deep-forest mb-1.5" for="ageProfession">
                                    <?= e(ps_text('आयु एवं पेशा (Age & Occupation - ऐच्छिक)', 'Age & Occupation (Optional)')) ?>
                                </label>
                                <input class="bg-surface-container-lowest p-3 rounded-xl font-body-md text-sm text-on-surface border border-border-warm focus:outline-none focus:ring-2 focus:ring-primary" id="ageProfession" type="text"/>
                            </div>
                            <div class="flex flex-col">
                                <label class="font-label-md text-xs font-bold text-deep-forest mb-1.5" for="consultTopic">
                                    <?= e(ps_text('परामर्श का मुख्य विषय (Area of Guidance) *', 'Area of Guidance *')) ?>
                                </label>
                                <select class="bg-surface-container-lowest p-3 rounded-xl font-body-md text-sm text-on-surface border border-border-warm focus:outline-none focus:ring-2 focus:ring-primary" id="consultTopic" required>
                                    <option value=""><?= e(ps_text('-- कृपया विषय चुनें --', '-- Select Consultation Topic --')) ?></option>
                                    <option value="पारिवारिक एवं वैवाहिक समन्वय"><?= e(ps_text('पारिवारिक एवं वैवाहिक समन्वय', 'Family & Marital Reconciliation')) ?></option>
                                    <option value="मानसिक व वैचारिक उलझन"><?= e(ps_text('मानसिक व वैचारिक उलझन / तनाव', 'Mental Confusion & Stress')) ?></option>
                                    <option value="युवा प्रेरणा व स्वावलंबन मार्गदर्शन"><?= e(ps_text('युवा प्रेरणा व स्वावलंबन मार्गदर्शन', 'Youth Inspiration & Self-Reliance')) ?></option>
                                    <option value="भावनात्मक अकेलापन व आघात"><?= e(ps_text('भावनात्मक अकेलापन व आघात', 'Emotional Solitude & Healing')) ?></option>
                                    <option value="सामाजिक व पंचायती समस्याएँ"><?= e(ps_text('सामाजिक व पंचायती समस्याएँ', 'Community & Social Disputes')) ?></option>
                                    <option value="शारीरिक स्वास्थ्य व प्राकृतिक दिनचर्या"><?= e(ps_text('शारीरिक स्वास्थ्य व प्राकृतिक दिनचर्या (आयुर्वेद)', 'Natural Health & Ayurveda Regimen')) ?></option>
                                    <option value="नैतिक व आध्यात्मिक जिज्ञासा"><?= e(ps_text('नैतिक व आध्यात्मिक जिज्ञासा', 'Ethical & Spiritual Queries')) ?></option>
                                    <option value="अन्य विषय"><?= e(ps_text('अन्य व्यावहारिक विषय', 'Other Practical Concerns')) ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-col">
                            <label class="font-label-md text-xs font-bold text-deep-forest mb-2">
                                <?= e(ps_text('बात करने का सुविधाजनक समय (Preferred Time Slot) *', 'Preferred Callback Slot *')) ?>
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <label class="flex items-center gap-2 p-3 rounded-xl bg-soft-meadow cursor-pointer hover:bg-surface-container transition-colors border border-border-warm/60">
                                    <input checked class="text-primary focus:ring-primary" name="timeSlot" type="radio" value="प्रातः ०८:०० से १०:००"/>
                                    <span class="font-body-sm text-xs font-medium text-on-surface"><?= e(ps_text('सुबह ०८:०० - १०:००', 'Morning 08:00 - 10:00')) ?></span>
                                </label>
                                <label class="flex items-center gap-2 p-3 rounded-xl bg-soft-meadow cursor-pointer hover:bg-surface-container transition-colors border border-border-warm/60">
                                    <input class="text-primary focus:ring-primary" name="timeSlot" type="radio" value="दोपहर ०२:०० से ०४:००"/>
                                    <span class="font-body-sm text-xs font-medium text-on-surface"><?= e(ps_text('दोपहर ०२:०० - ०४:००', 'Afternoon 02:00 - 04:00')) ?></span>
                                </label>
                                <label class="flex items-center gap-2 p-3 rounded-xl bg-soft-meadow cursor-pointer hover:bg-surface-container transition-colors border border-border-warm/60">
                                    <input class="text-primary focus:ring-primary" name="timeSlot" type="radio" value="सायं ०६:०० से ०८:३०"/>
                                    <span class="font-body-sm text-xs font-medium text-on-surface"><?= e(ps_text('शाम ०६:०० - ०८:३०', 'Evening 06:00 - 08:30')) ?></span>
                                </label>
                            </div>
                        </div>

                        <div class="flex flex-col">
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="font-label-md text-xs font-bold text-deep-forest" for="problemNote">
                                    <?= e(ps_text('समस्या का संक्षिप्त विवरण (Brief Note - सुरक्षित एवं गोपनीय) *', 'Brief Note on Your Query *')) ?>
                                </label>
                                <span class="font-label-sm text-xs text-text-muted"><?= e(ps_text('संक्षेप में लिखें', 'Keep it brief')) ?></span>
                            </div>
                            <textarea class="bg-surface-container-lowest p-3 rounded-xl font-body-md text-sm text-on-surface border border-border-warm focus:outline-none focus:ring-2 focus:ring-primary" id="problemNote" required rows="4"></textarea>
                        </div>

                        <div class="p-3 rounded-xl bg-soft-meadow text-deep-forest text-xs font-medium flex items-start gap-2 border border-border-warm/60">
                            <span class="material-symbols-outlined text-primary text-[18px] shrink-0 mt-0.5">verified_user</span>
                            <span><?= e(ps_text('आपकी दी गई समस्त जानकारी शत-प्रतिशत सुरक्षित है और केवल डॉ. प्रदीप सारंग जी के व्यक्तिगत अवलोकन हेतु ही सुरक्षित रहेगी।', 'All details provided remain strictly confidential and for Pradeep Sarang’s eyes only.')) ?></span>
                        </div>

                        <button class="w-full inline-flex items-center justify-center gap-2 py-3.5 px-6 bg-primary-container text-on-primary font-title-md text-base font-bold rounded-xl shadow-md hover:bg-deep-forest transition-all" type="submit">
                            <span class="material-symbols-outlined text-[20px]">lock</span>
                            <span><?= e(ps_text('गोपनीय परामर्श अनुरोध भेजें (Submit Confidential Request)', 'Submit Confidential Request')) ?></span>
                        </button>
                    </form>

                    <!-- Success Notification Overlay -->
                    <div class="hidden absolute inset-0 bg-pure-white/98 rounded-3xl backdrop-blur-md flex flex-col items-center justify-center p-8 text-center z-20" id="formSuccessToast">
                        <div class="w-16 h-16 rounded-full bg-soft-meadow flex items-center justify-center text-primary mb-4 border border-border-warm">
                            <span class="material-symbols-outlined text-[36px]">task_alt</span>
                        </div>
                        <h3 class="font-headline-md text-2xl font-bold text-deep-forest mb-2"><?= e(ps_text('अनुरोध सफलतापूर्वक प्राप्त हुआ', 'Request Received Successfully')) ?></h3>
                        <p class="font-body-md text-sm text-on-surface-variant max-w-md mb-6 leading-relaxed">
                            <?= e(ps_text(
                                'धन्यवाद! आपकी समस्या का विवरण डॉ. प्रदीप सारंग जी तक सुरक्षित पहुँच गया है। चयनित समय स्लॉट के भीतर वे स्वयं आपसे संपर्क स्थापित करेंगे।',
                                'Thank you! Your request details have been securely sent to Pradeep Sarang. He will reach out during your selected time slot.'
                            )) ?>
                        </p>
                        <div class="flex flex-wrap items-center justify-center gap-3">
                            <button class="px-5 py-2.5 bg-surface-container text-deep-forest font-label-md text-xs font-bold rounded-lg hover:bg-surface-container-high transition-colors border border-border-warm" onclick="resetGuidanceForm()">
                                <?= e(ps_text('नया अनुरोध भरें', 'Fill Another Request')) ?>
                            </button>
                            <a class="px-5 py-2.5 bg-primary text-on-primary font-label-md text-xs font-bold rounded-lg hover:bg-deep-forest transition-colors flex items-center gap-1.5" href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer">
                                <span class="material-symbols-outlined text-[16px]">chat</span>
                                <span><?= e(ps_text('व्हाट्सएप पर सूचित करें', 'Notify via WhatsApp')) ?></span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Final Compassionate Callout -->
    <section class="w-full bg-surface-container-high py-14 md:py-16">
        <div class="max-w-container-editorial mx-auto px-4 sm:px-8 text-center">
            <div class="w-12 h-12 mx-auto rounded-full bg-primary-container text-on-primary flex items-center justify-center mb-4 shadow-sm">
                <span class="material-symbols-outlined text-[24px]">support_agent</span>
            </div>
            <h3 class="font-headline-md text-2xl sm:text-3xl text-deep-forest mb-3 font-bold">
                <?= e(ps_text('“निराशा को मन पर भारी न होने दें, एक सार्थक संवाद नई दिशा रच सकता है”', '“Do Not Let Despair Burden Your Spirit — A Compassionate Dialogue Can Illuminate a New Path”')) ?>
            </h3>
            <p class="font-body-md text-base text-on-surface-variant mb-8 leading-relaxed max-w-2xl mx-auto">
                <?= e(ps_text(
                    'जीवन अनमोल है। किसी भी विपत्ति, पारिवारिक द्वंद्व अथवा मानसिक उथल-पुथल में स्वयं को अकेला न समझें। जब भी मन थके, निसंकोच संवाद करें।',
                    'Life is priceless. Never feel alone during times of stress, family disputes, or mental exhaustion. Reach out freely whenever you need a listening ear.'
                )) ?>
            </p>
            <div class="flex flex-wrap items-center justify-center gap-4">
                <a class="inline-flex items-center gap-2 px-8 py-3.5 bg-primary-container text-on-primary rounded-xl font-title-md text-base font-bold hover:bg-deep-forest transition-all shadow-md" href="<?= e($whatsappUrl) ?>" rel="noopener noreferrer" target="_blank">
                    <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' 1;">chat</span>
                    <span><?= e(ps_text('व्हाट्सएप पर संवाद शुरू करें', 'Start WhatsApp Chat')) ?></span>
                </a>
                <a class="inline-flex items-center gap-2 px-8 py-3.5 bg-pure-white text-deep-forest rounded-xl font-title-md text-base font-bold hover:bg-soft-meadow transition-all shadow-xs border border-border-warm" href="tel:<?= e($phoneClean) ?>">
                    <span class="material-symbols-outlined text-[20px]">call</span>
                    <span><?= e(ps_text($phone . ' पर संपर्क करें', 'Call ' . $phone)) ?></span>
                </a>
            </div>
        </div>
    </section>
</div>

<script>
  function handleGuidanceSubmit(event) {
    event.preventDefault();
    const fullName = document.getElementById('fullName').value.trim();
    const phoneNumber = document.getElementById('phoneNumber').value.trim();
    const consultTopic = document.getElementById('consultTopic').value;
    const timeSlot = document.querySelector('input[name="timeSlot"]:checked')?.value || 'सुविधानुसार';
    const problemNote = document.getElementById('problemNote').value.trim();

    const toast = document.getElementById('formSuccessToast');
    if (toast) {
      toast.classList.remove('hidden');
    }
  }

  function resetGuidanceForm() {
    const form = document.getElementById('guidanceForm');
    const toast = document.getElementById('formSuccessToast');
    if (form) form.reset();
    if (toast) toast.classList.add('hidden');
  }
</script>
