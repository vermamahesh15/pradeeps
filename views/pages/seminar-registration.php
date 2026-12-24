<?php
declare(strict_types=1);

$seminar = $seminar ?? [];
$donation_settings = $donation_settings ?? [];
$seminarSuccess = $seminarSuccess ?? null;
$seminars = $seminars ?? [];
$seminarId = (int)($seminar['id'] ?? 1);

$seminarTitle = trim((string)($seminar['title'] ?? '')) ?: ps_text('ऑनलाइन संगोष्ठी एवं विचार विमर्श (Online Seminar)', 'Online Seminar & Interactive Session');
$seminarSubtitle = trim((string)($seminar['subtitle'] ?? '')) ?: ps_text('पर्यावरण संरक्षण, ग्रीन गैंग अभियान एवं सामाजिक चेतना पर विशेष संवादात्मक सत्र', 'Special interactive session on environmental conservation, Green Gang & social awareness');
$seminarDate = trim((string)($seminar['seminar_date'] ?? '')) ?: ps_text('आगामी रविवार', 'Upcoming Sunday');
$seminarTime = trim((string)($seminar['seminar_time'] ?? '')) ?: ps_text('सायं 05:00 बजे से 06:30 बजे तक', '05:00 PM – 06:30 PM');
$meetingPlatform = trim((string)($seminar['meeting_platform'] ?? '')) ?: 'Google Meet / Zoom';
$feeAmount = (float)($seminar['fee_amount'] ?? 100);
$isPaid = $feeAmount > 0;
$isActive = (int)($seminar['is_active'] ?? 1) === 1;

$upiId = trim((string)($seminar['upi_id'] ?? '')) ?: (trim((string)($donation_settings['upi_id'] ?? '')) ?: 'pradeepsarang@upi');
$qrCode = trim((string)($seminar['qr_code'] ?? '')) ?: trim((string)($donation_settings['qr_code'] ?? ''));
$accountName = trim((string)($donation_settings['account_name'] ?? '')) ?: 'Pradeep Sarang';

$flashError = flash('error');
$flashSuccess = flash('success');
?>

<div class="flex flex-col w-full min-h-screen bg-cream-canvas">
  <!-- HEADER BANNER -->
  <section class="relative w-full bg-soft-meadow py-5 sm:py-6 border-b border-border-warm">
    <div class="max-w-container-max mx-auto px-4 sm:px-8">
      <nav class="flex items-center gap-2 font-label-md text-label-md text-text-muted mb-3" aria-label="Breadcrumb">
        <a href="<?= e(base_url('/')) ?>" class="hover:text-primary transition-colors flex items-center gap-1">
          <span class="material-symbols-outlined text-[16px]">home</span>
          <span><?= e(ps_text('होम', 'Home')) ?></span>
        </a>
        <span class="opacity-40">/</span>
        <span class="text-deep-forest font-semibold"><?= e(ps_text('ऑनलाइन संगोष्ठी पंजीकरण', 'Online Seminar Registration')) ?></span>
      </nav>

      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="max-w-3xl">
          <div class="inline-flex items-center gap-1.5 bg-primary-fixed/40 text-deep-forest px-3 py-1 rounded-full font-label-sm text-label-sm font-bold mb-2.5 border border-border-warm">
            <span class="material-symbols-outlined text-[16px] text-primary">videocam</span>
            <span><?= e($meetingPlatform) ?> • <?= e(ps_text('लाइव ऑनलाइन सत्र', 'Live Online Session')) ?></span>
          </div>
          <h1 class="font-display-hero text-headline-lg md:text-headline-lg text-deep-forest leading-tight font-bold">
            <?= e($seminarTitle) ?>
          </h1>
          <p class="font-body-md text-body-md text-text-muted mt-2">
            <?= e($seminarSubtitle) ?>
          </p>
        </div>

        <div class="flex flex-wrap sm:flex-nowrap items-center gap-3 self-start lg:self-center">
          <div class="bg-[#14532D] text-white px-5 py-3 rounded-2xl shadow-sm flex flex-col">
            <span class="text-[11px] uppercase tracking-wider text-emerald-200 font-semibold"><?= e(ps_text('पंजीकरण शुल्क', 'Registration Fee')) ?></span>
            <span class="text-2xl font-extrabold leading-tight">
              <?= $feeAmount > 0 ? '₹' . number_format($feeAmount, 0) : e(ps_text('निःशुल्क', 'Free')) ?>
            </span>
          </div>
        </div>
      </div>

      <!-- Seminar Schedule Pills -->
      <div class="flex flex-wrap gap-2 mt-3">
        <div class="inline-flex items-center gap-2 bg-pure-white px-4 py-2 rounded-xl border border-border-warm text-sm text-deep-forest font-semibold shadow-xs">
          <span class="material-symbols-outlined text-[18px] text-primary">calendar_month</span>
          <span><?= e($seminarDate) ?></span>
        </div>
        <div class="inline-flex items-center gap-2 bg-pure-white px-4 py-2 rounded-xl border border-border-warm text-sm text-deep-forest font-semibold shadow-xs">
          <span class="material-symbols-outlined text-[18px] text-primary">schedule</span>
          <span><?= e($seminarTime) ?></span>
        </div>
        <div class="inline-flex items-center gap-2 bg-pure-white px-4 py-2 rounded-xl border border-border-warm text-sm text-deep-forest font-semibold shadow-xs">
          <span class="material-symbols-outlined text-[18px] text-secondary">groups</span>
          <span><?= e(ps_text('डॉ. प्रदीप सारंग के साथ सीधा संवाद', 'Live Interaction with Dr. Pradeep Sarang')) ?></span>
        </div>
      </div>
      <?php if (count($seminars) > 1): ?>
        <form method="get" action="<?= e(base_url('/seminar-registration')) ?>" class="mt-3 max-w-md">
          <label for="seminar-choice" class="sr-only"><?= e(ps_text('संगोष्ठी चुनें', 'Choose a seminar')) ?></label>
          <select id="seminar-choice" name="seminar_id" onchange="this.form.submit()" class="w-full rounded-xl border border-border-warm bg-pure-white px-4 py-2.5 text-deep-forest">
            <?php foreach ($seminars as $availableSeminar): ?>
              <option value="<?= (int)$availableSeminar['id'] ?>" <?= (int)$availableSeminar['id'] === $seminarId ? 'selected' : '' ?>><?= e($availableSeminar['title']) ?> — <?= e($availableSeminar['seminar_date'] ?? '') ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      <?php endif; ?>
    </div>
  </section>

  <!-- MAIN CONTENT -->
  <section class="w-full py-5 md:py-8">
    <div class="max-w-container-max mx-auto px-4 sm:px-8">

      <?php if ($flashError): ?>
        <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 flex items-center gap-3 shadow-xs">
          <span class="material-symbols-outlined text-red-600">error</span>
          <span class="font-body-md text-body-md font-medium"><?= e($flashError) ?></span>
        </div>
      <?php endif; ?>

      <?php if (!$isActive): ?>
        <div class="bg-pure-white rounded-3xl p-8 sm:p-12 text-center border border-border-warm shadow-sm max-w-2xl mx-auto">
          <span class="material-symbols-outlined text-5xl text-secondary mb-3">event_busy</span>
          <h2 class="font-headline-md text-headline-md text-deep-forest font-bold mb-2">
            <?= e(ps_text('वर्तमान में पंजीकरण बंद है', 'Registrations Currently Closed')) ?>
          </h2>
          <p class="font-body-md text-body-md text-text-muted mb-6">
            <?= e(ps_text('आगामी संगोष्ठी की तिथि घोषित होते ही पंजीकरण पुनः प्रारंभ किया जाएगा। कृपया संपर्क पृष्ठ के माध्यम से जुड़ें।', 'Registrations will reopen once the next seminar schedule is announced.')) ?>
          </p>
          <a href="<?= e(base_url('/')) ?>" class="inline-flex items-center gap-2 bg-[#14532D] text-white px-6 py-3 rounded-xl font-bold hover:bg-[#0F3D21] transition-colors">
            <span class="material-symbols-outlined text-[18px]">home</span>
            <span><?= e(ps_text('मुख्य पृष्ठ पर लौटें', 'Return Home')) ?></span>
          </a>
        </div>
      <?php else: ?>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        <!-- LEFT COLUMN: UPI QR PAYMENT BOX & INSTRUCTIONS (5 COLS) -->
        <div class="lg:col-span-5 flex flex-col space-y-4">
          <?php if ($isPaid): ?>
          <div class="bg-surface-container-lowest rounded-2xl p-4 sm:p-5 shadow-sm border border-border-warm text-center relative overflow-hidden">
            <div class="inline-flex items-center gap-1.5 bg-primary-fixed/40 text-deep-forest px-3 py-1 rounded-full font-label-sm text-label-sm font-bold mb-4 border border-border-warm">
              <span class="material-symbols-outlined text-[16px]">qr_code_scanner</span>
              <span><?= e(ps_text('चरण 1: UPI QR से भुगतान करें', 'Step 1: Pay via UPI QR')) ?></span>
            </div>

            <div class="bg-soft-meadow p-3 sm:p-4 rounded-2xl border border-border-warm inline-flex items-center justify-center mb-3 shadow-inner max-w-full">
              <?php if (!empty($qrCode)): ?>
                <img src="<?= e(base_url($qrCode)) ?>" alt="<?= e(ps_text('आधिकारिक UPI QR कोड', 'Official UPI QR Code')) ?>" class="w-44 h-44 sm:w-48 sm:h-48 object-contain mx-auto rounded-xl shadow-xs bg-white p-2">
              <?php else:
                $upiParams = [
                    'pa' => $upiId,
                    'pn' => $accountName,
                    'cu' => 'INR',
                    'tn' => 'Online Seminar Registration',
                    'am' => number_format($feeAmount, 2, '.', ''),
                ];
                $dynamicQr = 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=' . urlencode('upi://pay?' . http_build_query($upiParams));
              ?>
                <img src="<?= e($dynamicQr) ?>" alt="<?= e(ps_text('आधिकारिक UPI QR कोड', 'Official UPI QR Code')) ?>" class="w-44 h-44 sm:w-48 sm:h-48 object-contain mx-auto rounded-xl shadow-xs bg-white p-2">
              <?php endif; ?>
            </div>

            <h3 class="font-title-lg text-title-lg text-deep-forest font-bold mb-1">
              <?= e(ps_text('शुल्क राशि:', 'Fee Amount:')) ?>
              <span class="text-primary">₹<?= number_format($feeAmount, 0) ?></span>
            </h3>
            <p class="font-body-sm text-body-sm text-text-muted mb-3">
              <?= e(ps_text('GPay, PhonePe, Paytm, BHIM या किसी भी UPI ऐप से स्कैन कर भुगतान करें।', 'Scan & pay using GPay, PhonePe, Paytm, BHIM or any UPI app.')) ?>
            </p>

            <!-- UPI ID Copy Box -->
            <div class="bg-soft-meadow rounded-xl p-3 border border-border-warm flex items-center justify-between gap-2 text-left">
              <div class="flex items-center gap-2 overflow-hidden">
                <span class="material-symbols-outlined text-primary text-lg shrink-0">alternate_email</span>
                <span class="font-title-md text-title-md text-on-surface font-mono font-bold truncate"><?= e($upiId) ?></span>
              </div>
              <button type="button" onclick="copySeminarText('<?= e($upiId) ?>', this)" class="text-primary hover:text-deep-forest font-label-sm text-label-sm bg-pure-white px-3 py-1.5 rounded-lg shadow-sm border border-border-warm flex items-center gap-1 transition-all font-semibold shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-[14px]">content_copy</span>
                <span><?= e(ps_text('कॉपी', 'Copy')) ?></span>
              </button>
            </div>
          </div>
          <?php endif; ?>

          <!-- Instructions Card -->
          <div class="bg-surface-container-lowest rounded-2xl p-4 shadow-sm border border-border-warm space-y-2">
            <h3 class="font-title-md text-title-md text-deep-forest font-bold flex items-center gap-2 border-b border-border-warm pb-2">
              <span class="material-symbols-outlined text-primary">info</span>
              <span><?= e(ps_text('पंजीकरण प्रक्रिया', 'Registration Steps')) ?></span>
            </h3>
            <ul class="space-y-2 text-sm text-on-surface-variant">
              <?php if ($isPaid): ?>
              <li class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-primary/15 text-primary font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">1</span>
                <span><?= e(ps_text('ऊपर दिए गए UPI QR कोड से निर्धारित शुल्क का भुगतान करें।', 'Pay the registration fee using the UPI QR code above.')) ?></span>
              </li>
              <li class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-primary/15 text-primary font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">2</span>
                <span><?= e(ps_text('फॉर्म में अपना नाम, मोबाइल नंबर, ईमेल पता, UTR नंबर और भुगतान का स्क्रीनशॉट अपलोड करें।', 'Enter your name, mobile number, email address, UTR number, and upload the payment screenshot.')) ?></span>
              </li>
              <li class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-primary/15 text-primary font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">3</span>
                <span><?= e(ps_text('सबमिट करते ही पॉपअप में ऑनलाइन संगोष्ठी का मीटिंग लिंक प्राप्त होगा।', 'Upon submission, you will immediately receive the seminar meeting link in a popup.')) ?></span>
              </li>
              <?php else: ?>
              <li class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-primary/15 text-primary font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">1</span>
                <span><?= e(ps_text('इस संगोष्ठी में प्रवेश पूर्णतः निःशुल्क है।', 'Joining this online seminar is completely free.')) ?></span>
              </li>
              <li class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-primary/15 text-primary font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">2</span>
                <span><?= e(ps_text('फॉर्म में अपना नाम, मोबाइल नंबर और ईमेल पता दर्ज कर सबमिट करें।', 'Enter your name, mobile number, and email address in the form and submit.')) ?></span>
              </li>
              <li class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-primary/15 text-primary font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">3</span>
                <span><?= e(ps_text('सबमिट करते ही पॉपअप में ऑनलाइन संगोष्ठी का मीटिंग लिंक प्राप्त होगा।', 'Upon submission, you will immediately receive the seminar meeting link in a popup.')) ?></span>
              </li>
              <?php endif; ?>
            </ul>
          </div>
        </div>

        <!-- RIGHT COLUMN: REGISTRATION FORM (7 COLS) -->
        <div class="lg:col-span-7">
          <div class="bg-surface-container-lowest rounded-2xl p-4 sm:p-6 shadow-sm border border-border-warm">
            <div class="flex items-center justify-between gap-3 border-b border-border-warm pb-3 mb-4">
              <div>
                <span class="inline-block text-xs font-bold uppercase tracking-wider text-primary mb-1">
                  <?= e($isPaid ? ps_text('चरण 2: विवरण एवं भुगतान प्रमाण', 'Step 2: Details & Payment Proof') : ps_text('निःशुल्क पंजीकरण विवरण', 'Free Registration Details')) ?>
                </span>
                <h2 class="font-headline-md text-headline-md text-deep-forest font-bold">
                  <?= e(ps_text('संगोष्ठी पंजीकरण प्रपत्र', 'Seminar Registration Form')) ?>
                </h2>
              </div>
              <span class="material-symbols-outlined text-3xl text-primary/70">how_to_reg</span>
            </div>

            <form method="post" action="<?= e(base_url('/seminar-registration')) ?>" enctype="multipart/form-data" class="space-y-4">
              <?= csrf_field() ?>
              <?= captcha_field() ?>
              <input type="hidden" name="form_type" value="seminar_registration">
              <input type="hidden" name="seminar_id" value="<?= $seminarId ?>">

              <!-- Name & Phone -->
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">
                    <?= e(ps_text('पूरा नाम *', 'Full Name *')) ?>
                  </label>
                  <input type="text" name="full_name" required placeholder="<?= e(ps_text('अपना पूरा नाम लिखें', 'Enter your full name')) ?>" class="w-full px-4 py-3 rounded-xl bg-surface-container-low text-on-surface font-body-md text-body-md focus:outline-none focus:bg-pure-white focus:ring-2 focus:ring-primary-container border border-border-warm transition-all">
                </div>
                <div>
                  <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">
                    <?= e(ps_text('व्हाट्सएप / मोबाइल नंबर *', 'Mobile / WhatsApp Number *')) ?>
                  </label>
                  <input type="tel" name="phone" required placeholder="+91 98XXXXXXXX" class="w-full px-4 py-3 rounded-xl bg-surface-container-low text-on-surface font-body-md text-body-md focus:outline-none focus:bg-pure-white focus:ring-2 focus:ring-primary-container border border-border-warm transition-all">
                </div>
              </div>

              <!-- Email & City/State -->
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label for="seminar-email" class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">
                    <?= e(ps_text('ईमेल पता *', 'Email Address *')) ?>
                  </label>
                  <input type="email" id="seminar-email" name="email" autocomplete="email" required placeholder="example@email.com" class="w-full px-4 py-3 rounded-xl bg-surface-container-low text-on-surface font-body-md text-body-md focus:outline-none focus:bg-pure-white focus:ring-2 focus:ring-primary-container border border-border-warm transition-all">
                </div>
                <div>
                  <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">
                    <?= e(ps_text('शहर / ज़िला एवं राज्य', 'City / District & State')) ?>
                  </label>
                  <input type="text" name="city_state" placeholder="<?= e(ps_text('उदा. बाराबंकी, उत्तर प्रदेश', 'e.g. Barabanki, UP')) ?>" class="w-full px-4 py-3 rounded-xl bg-surface-container-low text-on-surface font-body-md text-body-md focus:outline-none focus:bg-pure-white focus:ring-2 focus:ring-primary-container border border-border-warm transition-all">
                </div>
              </div>

              <!-- Occupation -->
              <div>
                <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">
                  <?= e(ps_text('पेशा / संस्था / विद्यालय (वैकल्पिक)', 'Profession / Organization (Optional)')) ?>
                </label>
                <input type="text" name="occupation" placeholder="<?= e(ps_text('शिक्षक, विद्यार्थी, समाजसेवी, कृषक आदि', 'Student, Educator, Social Worker, etc.')) ?>" class="w-full px-4 py-3 rounded-xl bg-surface-container-low text-on-surface font-body-md text-body-md focus:outline-none focus:bg-pure-white focus:ring-2 focus:ring-primary-container border border-border-warm transition-all">
              </div>

              <?php if ($isPaid): ?>
              <!-- Payment Proof Box -->
              <div class="p-4 sm:p-5 rounded-2xl bg-soft-meadow border border-border-warm space-y-4">
                <div class="flex items-center gap-2 text-deep-forest font-bold text-sm">
                  <span class="material-symbols-outlined text-primary text-[20px]">verified</span>
                  <span><?= e(ps_text('UPI भुगतान विवरण (अनिवार्य)', 'UPI Payment Verification (Required)')) ?></span>
                </div>

                <div>
                  <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">
                    <?= e(ps_text('UPI संदर्भ / UTR नंबर *', 'UPI Reference / UTR Number *')) ?>
                  </label>
                  <input type="text" name="transaction_id" required placeholder="<?= e(ps_text('12 अंकों का UTR / ट्रांजेक्शन आईडी दर्ज करें', 'Enter 12-digit UTR / Transaction ID')) ?>" class="w-full px-4 py-3 rounded-xl bg-pure-white text-on-surface font-body-md text-body-md focus:outline-none focus:ring-2 focus:ring-primary-container font-mono border border-border-warm transition-all">
                </div>

                <div>
                  <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">
                    <?= e(ps_text('भुगतान की रसीद / स्क्रीनशॉट अपलोड करें *', 'Upload Payment Screenshot *')) ?>
                  </label>
                  <input type="file" name="payment_screenshot" id="seminarScreenshotInput" accept="image/*" required class="w-full px-4 py-2.5 rounded-xl bg-pure-white text-on-surface font-body-md text-body-md border border-border-warm cursor-pointer">
                  <div id="screenshotPreviewWrap" class="hidden mt-3">
                    <img id="screenshotPreviewImg" src="" alt="Payment Screenshot Preview" class="max-h-40 rounded-xl border border-border-warm shadow-xs object-contain bg-white p-1">
                  </div>
                </div>
              </div>
              <?php endif; ?>

              <!-- Notes -->
              <div>
                <label class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">
                  <?= e(ps_text('कोई प्रश्न या संदेश (वैकल्पिक)', 'Questions or Message (Optional)')) ?>
                </label>
                <textarea name="notes" rows="2" placeholder="<?= e(ps_text('संगोष्ठी से जुड़ा कोई विषय या प्रश्न लिखें...', 'Any question or topic for the speaker...')) ?>" class="w-full px-4 py-3 rounded-xl bg-surface-container-low text-on-surface font-body-md text-body-md focus:outline-none focus:bg-pure-white focus:ring-2 focus:ring-primary-container border border-border-warm transition-all"></textarea>
              </div>

              <button type="submit" class="w-full bg-[#14532D] hover:bg-[#0F3D21] py-4 px-6 rounded-xl font-headline-sm text-headline-sm font-bold transition-all shadow-md hover:shadow-lg flex items-center justify-center gap-2 cursor-pointer">
                <span class="material-symbols-outlined text-2xl !text-pure-white" aria-hidden="true">check_circle</span>
                <span class="!text-pure-white"><?= e(ps_text('पंजीकरण पूर्ण करें व मीटिंग लिंक प्राप्त करें', 'Complete Registration & Get Meeting Link')) ?></span>
              </button>
            </form>
          </div>
        </div>

      </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<?php if ($seminarSuccess): ?>
<!-- SUCCESS & MEETING LINK POPUP MODAL -->
<div id="seminarSuccessModal" class="fixed inset-0 z-[99999] flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="seminarModalTitle">
  <div class="bg-pure-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-border-warm relative animate-fadeIn">
    <button type="button" onclick="closeSeminarModal()" class="absolute top-4 right-4 w-9 h-9 rounded-full bg-soft-meadow hover:bg-border-warm flex items-center justify-center text-deep-forest transition-colors cursor-pointer" aria-label="Close">
      <span class="material-symbols-outlined text-[20px]">close</span>
    </button>

    <div class="text-center">
      <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto mb-4 border-4 border-emerald-50">
        <span class="material-symbols-outlined text-4xl">task_alt</span>
      </div>

      <span class="inline-block bg-emerald-50 text-emerald-800 border border-emerald-200 px-3 py-1 rounded-full text-xs font-bold mb-2">
        <?= e(ps_text('पंजीकरण सफल!', 'Registration Successful!')) ?> • <?= e($seminarSuccess['registration_code'] ?? '') ?>
      </span>

      <h3 id="seminarModalTitle" class="font-headline-md text-headline-md text-deep-forest font-bold mb-1">
        <?= e(ps_text('धन्यवाद, ', 'Thank you, ')) ?><?= e($seminarSuccess['full_name'] ?? '') ?>!
      </h3>
      <p class="font-body-sm text-body-sm text-text-muted mb-5">
        <?= e(ps_text('आपका ऑनलाइन संगोष्ठी पंजीकरण एवं भुगतान विवरण सफलतापूर्वक प्राप्त हो गया है।', 'Your online seminar registration and payment details have been recorded.')) ?>
      </p>

      <?php if (!empty($seminarSuccess['seminar_date']) || !empty($seminarSuccess['seminar_time'])): ?>
      <div class="bg-soft-meadow rounded-xl p-3 mb-5 border border-border-warm text-xs sm:text-sm text-deep-forest font-semibold flex flex-wrap justify-center gap-3">
        <?php if (!empty($seminarSuccess['seminar_date'])): ?>
          <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[16px] text-primary">calendar_month</span> <?= e($seminarSuccess['seminar_date']) ?></span>
        <?php endif; ?>
        <?php if (!empty($seminarSuccess['seminar_time'])): ?>
          <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-[16px] text-primary">schedule</span> <?= e($seminarSuccess['seminar_time']) ?></span>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <!-- Meeting Link Card -->
      <div class="bg-emerald-50/70 rounded-2xl p-5 border border-emerald-200 text-left space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-bold uppercase tracking-wider text-emerald-900 flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[18px] text-emerald-700">videocam</span>
            <span><?= e($seminarSuccess['meeting_platform'] ?? 'Online Meeting') ?> <?= e(ps_text('लिंक', 'Link')) ?></span>
          </span>
        </div>

        <?php if (!empty($seminarSuccess['meeting_link'])): ?>
          <div class="bg-white rounded-xl p-3 border border-emerald-200 flex items-center justify-between gap-2">
            <a href="<?= e($seminarSuccess['meeting_link']) ?>" target="_blank" rel="noopener noreferrer" class="text-sm font-mono text-emerald-800 font-semibold truncate hover:underline">
              <?= e($seminarSuccess['meeting_link']) ?>
            </a>
            <button type="button" onclick="copySeminarText('<?= e($seminarSuccess['meeting_link']) ?>', this)" class="bg-emerald-100 hover:bg-emerald-200 text-emerald-900 px-3 py-1.5 rounded-lg text-xs font-bold shrink-0 cursor-pointer flex items-center gap-1 transition-colors">
              <span class="material-symbols-outlined text-[14px]">content_copy</span>
              <span><?= e(ps_text('कॉपी', 'Copy')) ?></span>
            </button>
          </div>

          <a href="<?= e($seminarSuccess['meeting_link']) ?>" target="_blank" rel="noopener noreferrer" class="w-full inline-flex items-center justify-center gap-2 bg-[#14532D] hover:bg-[#0F3D21] text-white py-3.5 px-5 rounded-xl font-bold text-sm shadow-sm transition-colors">
            <span class="material-symbols-outlined text-[20px]">video_call</span>
            <span><?= e(ps_text('मीटिंग से जुड़ें (Join Meeting)', 'Join Meeting Now')) ?></span>
          </a>
        <?php else: ?>
          <p class="text-sm text-emerald-900 font-medium">
            <?= e(ps_text('मीटिंग लिंक शीघ्र ही आपके व्हाट्सएप नंबर पर साझा किया जाएगा।', 'The meeting link will be shared shortly on your WhatsApp number.')) ?>
          </p>
        <?php endif; ?>
      </div>

      <button type="button" onclick="closeSeminarModal()" class="mt-5 text-sm font-semibold text-text-muted hover:text-deep-forest cursor-pointer">
        <?= e(ps_text('बंद करें', 'Close Window')) ?>
      </button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
  function copySeminarText(text, btnElement) {
    if (!navigator.clipboard) return;
    navigator.clipboard.writeText(text).then(function() {
      var originalHtml = btnElement.innerHTML;
      btnElement.innerHTML = '<span class="material-symbols-outlined text-[14px]">check</span><span><?= e(ps_text('कॉपी हो गया!', 'Copied!')) ?></span>';
      setTimeout(function() {
        btnElement.innerHTML = originalHtml;
      }, 2000);
    });
  }

  function closeSeminarModal() {
    var modal = document.getElementById('seminarSuccessModal');
    if (modal) modal.remove();
  }

  (function() {
    var fileInput = document.getElementById('seminarScreenshotInput');
    var previewWrap = document.getElementById('screenshotPreviewWrap');
    var previewImg = document.getElementById('screenshotPreviewImg');
    if (fileInput && previewWrap && previewImg) {
      fileInput.addEventListener('change', function(e) {
        var file = e.target.files && e.target.files[0];
        if (!file) {
          previewWrap.classList.add('hidden');
          return;
        }
        var reader = new FileReader();
        reader.onload = function(ev) {
          previewImg.src = ev.target.result;
          previewWrap.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
      });
    }

    var modal = document.getElementById('seminarSuccessModal');
    if (modal) {
      modal.addEventListener('click', function(e) {
        if (e.target === modal) closeSeminarModal();
      });
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeSeminarModal();
      });
    }
  })();
</script>
