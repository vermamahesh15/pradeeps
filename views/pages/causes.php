<?php
declare(strict_types=1);

$rawDbItems = $items ?? [];
$phone = trim($settings['phone'] ?? '+91 9919007190');
$phoneClean = preg_replace('/[^+0-9]/', '', $phone);

// Canonical key normalizer for campaign initiatives
if (!function_exists('ps_canonical_campaign_key')) {
    function ps_canonical_campaign_key(string $slug, string $title = ''): string {
        $s = mb_strtolower(trim($slug . ' ' . $title));
        if (str_contains($s, 'acharyakul') || str_contains($s, 'आचार्यकुल')) {
            return 'acharyakul';
        }
        if (str_contains($s, 'patel') || str_contains($s, 'sardar') || str_contains($s, 'पटेल') || str_contains($s, 'एकता')) {
            return 'patel';
        }
        if (str_contains($s, 'aankh') || str_contains($s, 'आँख') || str_contains($s, 'jamuriya') || str_contains($s, 'जमुरिया') || str_contains($s, 'नदी')) {
            return 'aankhen';
        }
        if (str_contains($s, 'bird') || str_contains($s, 'parinda') || str_contains($s, 'gauraiya') || str_contains($s, 'गौरैया') || str_contains($s, 'सकोरा') || str_contains($s, 'परिंदा')) {
            return 'bird';
        }
        if (str_contains($s, 'green') || str_contains($s, 'hariyali') || str_contains($s, 'हरियाली') || str_contains($s, 'गैंग')) {
            return 'hariyali';
        }
        if (str_contains($s, 'guidence') || str_contains($s, 'guidance') || str_contains($s, 'अभिप्रेरण') || str_contains($s, 'मार्गदर्शन') || str_contains($s, 'प्रेरणा')) {
            return 'guidance';
        }
        if (str_contains($s, 'tulsi') || str_contains($s, 'तुलसी')) {
            return 'tulsi';
        }
        if (str_contains($s, 'language') || str_contains($s, 'liturtare') || str_contains($s, 'literature') || str_contains($s, 'awadhi') || str_contains($s, 'भाषा') || str_contains($s, 'साहित्य') || str_contains($s, 'अवधी')) {
            return 'culture';
        }
        if (str_contains($s, 'vinoba') || str_contains($s, 'विनोबा') || str_contains($s, 'भावे') || str_contains($s, 'bhoodan') || str_contains($s, 'भूदान') || str_contains($s, 'sarvodaya') || str_contains($s, 'सर्वोदय')) {
            return 'vinoba';
        }
        return !empty($slug) ? $slug : 'campaign-' . md5($title);
    }
}

// Master initiatives catalog definitions (keyed strictly by canonical initiative)
$defaultCatalog = [
    'patel' => [
        'id' => 1,
        'title' => ps_text('सरदार पटेल अभियान (राष्ट्रीय एकता, समरसता व युवा प्रेरणा)', 'Sardar Patel Integration Drive (Primary Movement)'),
        'slug' => 'sardar-patel-ekta',
        'category' => 'unity',
        'is_primary' => 1,
        'excerpt' => ps_text('लौह पुरुष सरदार वल्लभभाई पटेल के अखंड भारत, राष्ट्रीय एकता और सामाजिक समरसता के संदेश को जन-जन तक पहुँचाने हेतु संचालित प्रमुख अभियान। इसके माध्यम से युवाओं को राष्ट्र निर्माण, निःस्वार्थ जनसेवा और सर्वधर्म सद्भाव के प्रति निरंतर प्रेरित किया जाता है।', 'The flagship national integration initiative promoting Iron Man Sardar Vallabhbhai Patel’s vision of a united India across Uttar Pradesh.'),
        'image' => 'assets/images/sardar_patel.webp',
        'highlights' => [ps_text('NSS 1987-88 प्रेरणा', 'NSS 1987 Legacy'), ps_text('31 अक्टूबर दीपोत्सव', '31 Oct Deepotsav'), ps_text('पटेल चेतना रथ', 'Chetna Rath Drive')]
    ],
    'aankhen' => [
        'id' => 2,
        'title' => ps_text('आँखें फाउंडेशन ("जल और जंगल" संरक्षण, नदी पुनरुद्धार एवं ग्रीन गैंग)', 'Aankhein Foundation (Water & Forest Conservation, River Revival & Green Gang)'),
        'slug' => 'aankhein-foundation',
        'category' => 'eco',
        'is_primary' => 0,
        'excerpt' => ps_text('पंजीकरण सं. BAB/02650/2018-19 • उप रजिस्ट्रार अयोध्या मंडल से पंजीकृत। बाराबंकी की 4 नदियों (गोमती, घाघरा, रेठ, कल्याणी) का संरक्षण, ऐतिहासिक जमुरिया नाला (जम्बू-नद) पुनरुद्धार, जिला गंगा समिति सहभागिता, ग्रीन गैंग पर्यावरण सेना व "ग्रीन मॉर्निंग" शिष्टाचार क्रांति।', 'Registered NGO BAB/02650/2018-19 • Dedicated to water & forest conservation, 4 rivers of Barabanki, historic Jamuriya river revival, District Ganga Committee representation, Green Gang environmental army and Green Morning movement.'),
        'image' => 'uploads/69eddd34de768_pradeepsarang.webp',
        'highlights' => [ps_text('पंजीकृत संस्था (BAB/02650/2018-19)', 'Reg. Society BAB/02650/2018-19'), ps_text('4 नदियाँ व जमुरिया पुनरुद्धार', '4 Rivers & Jamuriya Revival'), ps_text('ग्रीन गैंग व "ग्रीन मॉर्निंग" क्रांति', 'Green Gang & Green Morning')]
    ],
    'hariyali' => [
        'id' => 3,
        'title' => ps_text('हरियाली-अभियान (\'ग्रीन गैंग\' एवं \'ग्रीन मॉर्निंग\')', 'Hariyali Abhiyan (\'Green Gang\' & \'Green Morning\')'),
        'slug' => 'hariyali-campaign',
        'category' => 'eco',
        'is_primary' => 0,
        'excerpt' => ps_text('50,000+ वृक्षारोपण एवं दैनिक जीवन में \'गुड मॉर्निंग\' की जगह \'ग्रीन-मॉर्निंग\' (Green Morning) बोलने का अभिनव शिष्टाचार आंदोलन। 5 जून विश्व पर्यावरण दिवस से संचालित सघन हरित क्रांति।', '50,000+ Trees Planted & Green Morning Greetings across schools and rural panchayats.'),
        'image' => 'assets/images/hariyali_abhiyan.webp',
        'highlights' => [ps_text('50,000+ पौधरोपण', '50k+ Trees Planted'), ps_text('ग्रीन मॉर्निंग शिष्टाचार', 'Green Morning Greetings'), ps_text('ग्रीन गैंग पर्यावरण सेना', 'Green Gang Army')]
    ],
    'bird' => [
        'id' => 4,
        'title' => ps_text('गौरैया बचाओ अभियान (परिंदा संरक्षण)', 'Save Sparrows Campaign (Bird Conservation)'),
        'slug' => 'gauraiya-bachao-abhiyan',
        'category' => 'bird',
        'is_primary' => 0,
        'excerpt' => ps_text('"छत पर और आँगन में आओ सहेजें गौरैया" रखें दाना और पानी। भीषण ग्रीष्म ऋतु में बेजुबान पक्षियों की रक्षा हेतु 10,000+ मिट्टी के सकोरों व घोंसलों का निःशुल्क जनसहयोग से वितरण अभियान।', 'Protect sparrows by keeping food and water on rooftops and courtyards. Distribution of 10,000+ clay water bowls and nesting shelters.'),
        'image' => 'uploads/campaigns/gauriya.webp',
        'highlights' => [ps_text('10,000+ मिट्टी के सकोरे', '10k+ Water Bowls'), ps_text('दाना-पानी व्यवस्था', 'Daily Bird Feeding'), ps_text('गौरैया घोंसला संरक्षण', 'Sparrow Nest Shelters')]
    ],
    'culture' => [
        'id' => 5,
        'title' => ps_text('अवधी भाषा व साहित्य संवर्धन अभियान', 'Awadhi Language & Literature Promotion Campaign'),
        'slug' => 'language-and-literature-promotion-campaign',
        'category' => 'culture',
        'is_primary' => 0,
        'excerpt' => ps_text('मातृभाषा अवधी एवं हिंदी के संरक्षण, सारंग-कुंडलियों, काव्यपाठ, विस्मृत होते ग्रामीण साहित्यिक मूल्यों तथा मासिक चौपाल गोष्ठियों के माध्यम से लोक-संस्कृति का पुनर्जागरण।', 'Preserving Awadhi language, rural idioms, folk poetry, Sarang-Kundaliyan, and literary heritage through monthly chaupals.'),
        'image' => 'uploads/campaigns/6abfe1d8c5a0b_chatgpt-image-oct-2-2026-10-23-33-pm-3.webp',
        'highlights' => [ps_text('सारंग-कुंडलियाँ सृजन', 'Sarang Kundaliyan'), ps_text('मासिक अवधी चौपाल', 'Awadhi Chaupal Sessions'), ps_text('मातृभाषा अवधी-हिंदी गौरव', 'Awadhi-Hindi Revival')]
    ],
    'guidance' => [
        'id' => 6,
        'title' => ps_text('युवा अभिप्रेरण व व्यक्तित्व विकास अभियान', 'Youth Motivation & Guidance Campaign'),
        'slug' => 'guidence',
        'category' => 'guidance',
        'is_primary' => 0,
        'excerpt' => ps_text('युवाओं का मार्गदर्शन, निःस्वार्थ सामाजिक सेवा हेतु प्रेरणा, संगोष्ठी, सेमिनार, प्रेरक कक्षाएं (Motivational Classes) एवं स्वावलंबन मार्गदर्शन।', 'Youth guidance, seminars, motivational classes, leadership workshops, and personality development drives across schools and colleges.'),
        'image' => 'uploads/campaigns/6abfe214be75d_chatgpt-image-oct-2-2026-10-23-35-pm-4.webp',
        'highlights' => [ps_text('युवा मार्गदर्शन सेमिनार', 'Youth Guidance Seminars'), ps_text('प्रेरक व्याख्यान माला', 'Motivational Talks'), ps_text('नेतृत्व व स्वावलंबन', 'Leadership & Self-reliance')]
    ],
    'vinoba' => [
        'id' => 7,
        'title' => ps_text('संत विनोबा भावे अभियान (भूदान, सर्वोदय व ग्राम-स्वराज)', 'Sant Vinoba Bhave Movement (Bhoodan, Sarvodaya & Gram-Swaraj Drive)'),
        'slug' => 'sant-vinoba-bhave',
        'category' => 'sarvodaya',
        'is_primary' => 0,
        'excerpt' => ps_text('भारत रत्न संत विनोबा भावे के भूदान, ग्रामदान, सर्वोदय एवं "जय जगत" के मानवतावादी विचारों को जन-जन तक पहुँचाने का अभियान। भूमिहीनों, किसानों के स्वावलंबन, नैतिक पुनरुत्थान तथा अहिंसक सामाजिक क्रांति की पावन चेतना।', 'Inspiring rural empowerment, non-violent social revolution, Bhoodan, Gramdan, and Sarvodaya ideals of Bharat Ratna Sant Vinoba Bhave across communities.'),
        'image' => 'assets/images/sant_vinoba_bhave.webp',
        'highlights' => [ps_text('भूदान व सर्वोदय विचार', 'Bhoodan & Sarvodaya'), ps_text('"जय जगत" विश्वबंधुत्व', 'Jai Jagat Philosophy'), ps_text('ग्राम-स्वराज व किसान स्वावलंबन', 'Gram Swaraj & Rural Self-reliance')]
    ],
    'acharyakul' => [
        'id' => 8,
        'title' => ps_text('◆◆आचार्यकुल◆◆', '◆◆Acharyakul◆◆'),
        'slug' => 'acharyakul',
        'category' => 'sarvodaya',
        'is_primary' => 0,
        'excerpt' => ps_text("संत विनोबा भावे द्वारा संस्थापित निर्वैर, निर्भय, निप्पक्ष, असाम्प्रदायिक, अहिंसक अराजनैतिक विचारों का व्यासपीठ है आचार्यकुल।\n\n◆आचार्यकुल का उद्घोष◆\nहमारा मंत्र- जय जगत!\nहमारा तंत्र- ग्राम सुराज!!\nहमारा लक्ष्य- विश्व शांति!!!\n\n(संत विनोबा भावे के विचारों को अपनाकर स्वस्थ सुखी समृध्द समाज बनाने का अभियान है आचार्यकुल)", "Acharyakul is a platform for the nonviolent, nonpartisan, nonsectarian and fearless ideas established by Sant Vinoba Bhave.\n\n◆Acharyakul’s call◆\nOur mantra: Jai Jagat!\nOur system: Gram Swaraj!!\nOur goal: World Peace!!!\n\n(Acharyakul is a movement to build a healthy, happy and prosperous society by embracing Sant Vinoba Bhave’s ideas.)"),
        'image' => 'assets/images/acharyakul-poster.png',
        'highlights' => [ps_text('हमारा मंत्र- जय जगत!', 'Our mantra: Jai Jagat!'), ps_text('हमारा तंत्र- ग्राम सुराज!!', 'Our system: Gram Swaraj!!'), ps_text('हमारा लक्ष्य- विश्व शांति!!!', 'Our goal: World Peace!!!')]
    ]
];

// Normalize campaigns list using canonical deduplication
$allCampaignsList = [];

// 1. Convert DB items into standardized format, deduplicating by canonical key
foreach ($rawDbItems as $item) {
    $rawSlug = trim($item['slug'] ?? '');
    $rawTitle = trim($item['title'] ?? '');
    $canKey = ps_canonical_campaign_key($rawSlug, $rawTitle);
    
    // Explicitly exclude non-campaigns such as Tulsi Jayanti
    if ($canKey === 'tulsi') {
        continue;
    }
    $catDefaults = $defaultCatalog[$canKey] ?? [];

    // Title: enhance minimal DB titles with rich catalog title
    $title = !empty($rawTitle) ? $rawTitle : ($catDefaults['title'] ?? ps_text('जन-अभियान', 'Campaign'));
    if (!empty($catDefaults['title']) && mb_strlen($title) < 18) {
        $title = $catDefaults['title'];
    }

    $rawExcerpt = !empty($item['excerpt']) ? $item['excerpt'] : (!empty($item['short_description']) ? $item['short_description'] : (!empty($item['content']) ? $item['content'] : ($catDefaults['excerpt'] ?? '')));
    $excerpt = trim(preg_replace('/\s+/', ' ', strip_tags(ps_decode_entities((string)$rawExcerpt))));
    if (empty($excerpt) || mb_strlen($excerpt) < 30) {
        $excerpt = $catDefaults['excerpt'] ?? $excerpt;
    }

    $imageRaw = !empty($item['image']) ? $item['image'] : (!empty($item['banner_image']) ? $item['banner_image'] : ($catDefaults['image'] ?? 'assets/images/slider_final_1.webp'));
    $image = ps_resolve_img($imageRaw, $catDefaults['image'] ?? 'uploads/slider_final_1.webp');

    $category = $catDefaults['category'] ?? (!empty($item['category']) ? strtolower($item['category']) : 'unity');
    if ($canKey === 'guidance') {
        $category = 'guidance';
    } elseif ($canKey === 'culture') {
        $category = 'culture';
    } elseif ($canKey === 'bird') {
        $category = 'bird';
    } elseif ($canKey === 'eco' || $canKey === 'hariyali' || $canKey === 'aankhen') {
        $category = 'eco';
    } elseif ($canKey === 'patel') {
        $category = 'unity';
    } elseif ($canKey === 'vinoba') {
        $category = 'sarvodaya';
    }

    $isPrimary = isset($item['is_primary']) && (int)$item['is_primary'] === 1 ? 1 : ($catDefaults['is_primary'] ?? 0);
    $goalAmount = (float)($item['goal_amount'] ?? $item['target_amount'] ?? 0);
    $raisedAmount = (float)($item['raised_amount'] ?? 0);
    $highlights = !empty($catDefaults['highlights']) ? $catDefaults['highlights'] : [ps_text('जन-भागीदारी', 'Community Driven'), ps_text('सतत जनसेवा', 'Continuous Service')];

    // Deduplicate: If an item of this canonical key already exists, do not duplicate
    if (isset($allCampaignsList[$canKey])) {
        continue;
    }

    $allCampaignsList[$canKey] = [
        'id' => $item['id'] ?? ($catDefaults['id'] ?? 0),
        'title' => $title,
        'en_title' => $item['en_title'] ?? ($catDefaults['en_title'] ?? ''),
        'slug' => !empty($rawSlug) ? $rawSlug : ($catDefaults['slug'] ?? $canKey),
        'canonical_key' => $canKey,
        'excerpt' => $excerpt,
        'image' => $image,
        'category' => $category,
        'is_primary' => $isPrimary,
        'goal_amount' => $goalAmount,
        'raised_amount' => $raisedAmount,
        'status' => $item['status'] ?? 'active',
        'highlights' => $highlights,
        'from_db' => true
    ];
}

// 2. Ensure all catalog initiatives exist in the list (merge missing initiatives)
foreach ($defaultCatalog as $canKey => $catData) {
    if (!isset($allCampaignsList[$canKey])) {
        $allCampaignsList[$canKey] = [
            'id' => $catData['id'],
            'title' => $catData['title'],
            'en_title' => $catData['en_title'] ?? '',
            'slug' => $catData['slug'],
            'canonical_key' => $canKey,
            'excerpt' => $catData['excerpt'],
            'image' => ps_resolve_img($catData['image'], 'uploads/slider_final_1.webp'),
            'category' => $catData['category'],
            'is_primary' => $catData['is_primary'],
            'goal_amount' => 0,
            'raised_amount' => 0,
            'status' => 'active',
            'highlights' => $catData['highlights'],
            'from_db' => false
        ];
    }
}

// 3. Separate primary flagship campaign from regular cards
$primaryCampaign = $allCampaignsList['patel'] ?? null;
if ($primaryCampaign === null) {
    foreach ($allCampaignsList as $camp) {
        if ($camp['is_primary'] === 1) {
            $primaryCampaign = $camp;
            break;
        }
    }
}

// Build regular cards list, strictly excluding the primary flagship campaign
$regularCampaigns = [];
foreach ($allCampaignsList as $cKey => $camp) {
    if ($primaryCampaign !== null && ($cKey === $primaryCampaign['canonical_key'] || $camp['slug'] === $primaryCampaign['slug'])) {
        continue; // Never repeat primary campaign in regular cards grid
    }
    $regularCampaigns[] = $camp;
}

// Enforce clean, balanced presentation order
$desiredOrder = ['hariyali', 'acharyakul', 'aankhen', 'bird', 'culture', 'guidance', 'vinoba'];
usort($regularCampaigns, function($a, $b) use ($desiredOrder) {
    $posA = array_search($a['canonical_key'] ?? '', $desiredOrder, true);
    $posB = array_search($b['canonical_key'] ?? '', $desiredOrder, true);
    $posA = $posA === false ? 999 : $posA;
    $posB = $posB === false ? 999 : $posB;
    return $posA <=> $posB;
});

// Fallback if no campaign was marked primary
if ($primaryCampaign === null && !empty($regularCampaigns)) {
    $primaryCampaign = array_shift($regularCampaigns);
}
?>

<div class="flex flex-col w-full bg-[#FAF8F3]">
  <!-- 1. HERO MASTHEAD SECTION -->
  <section class="relative w-full overflow-hidden bg-gradient-to-b from-[#FAF8F3] via-[#F3F7F4] to-[#FAF8F3] py-12 lg:py-18 border-b border-[#E5E7EB]">
    <!-- Ambient Blur Background Gradients -->
    <div class="absolute -top-20 -right-20 w-96 h-96 rounded-full bg-[#15803D]/10 blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-20 -left-20 w-80 h-80 rounded-full bg-[#C05632]/10 blur-3xl pointer-events-none"></div>

    <div class="max-w-container-max mx-auto px-4 sm:px-8 relative z-10">
      <!-- Breadcrumb Bar -->
      <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm text-[#64748B] mb-6">
        <a href="<?= e(base_url('/')) ?>" class="hover:text-[#14532D] transition-colors flex items-center gap-1 font-medium">
          <span class="material-symbols-outlined text-[18px]">home</span>
          <span><?= e(ps_text('गृह (Home)', 'Home')) ?></span>
        </a>
        <span class="opacity-40">/</span>
        <span class="text-[#14532D] font-bold"><?= e(ps_text('प्रमुख जन-अभियान (Campaigns)', 'Campaigns & Movements')) ?></span>
      </nav>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-8 flex flex-col items-start space-y-5">
          <!-- Floating Live Badge -->
          <div class="inline-flex items-center gap-2.5 bg-white px-4 py-1.5 rounded-full border border-[#C05632]/30 shadow-xs">
            <span class="w-2.5 h-2.5 rounded-full bg-[#C05632] animate-pulse"></span>
            <span class="text-xs sm:text-sm text-[#14532D] uppercase tracking-wider font-bold">
              <?= e(ps_text('चार दशकों की अनवरत साधना • 1987 से निरंतर जनसेवा', 'Four Decades of Grassroots Service • Since 1987')) ?>
            </span>
          </div>

          <!-- Hero Headline -->
          <h1 class="font-display-hero text-3xl sm:text-4xl lg:text-5xl text-[#14532D] font-extrabold leading-tight tracking-tight">
            <?= ps_text('प्रकृति, संस्कृति, राष्ट्र और समाज को समर्पित प्रमुख जन-अभियान', 'Major Environmental, Cultural & National Movements') ?>
          </h1>

          <p class="text-base sm:text-lg text-[#475467] leading-relaxed max-w-3xl font-normal">
            <?= e(ps_text('सोशल एक्टिविस्ट डॉ. प्रदीप सारंग उत्तर प्रदेश के जनपद बाराबंकी व आसपास के जनपदों की वह शख्सियत हैं जिन्होंने सम्पूर्ण जीवन सामाजिक बदलाव के लिए समर्पित कर दिया। मार्गदर्शन और प्रेरणा और सुझाव प्रदान करना इनका मुख्य कार्य है।', 'Social activist Pradeep Sarang is a prominent figure in Barabanki and nearby districts of Uttar Pradesh who has dedicated his entire life to social transformation, focusing on guidance, inspiration, and community advocacy.')) ?>
          </p>

          <!-- Action Buttons -->
          <div class="flex flex-wrap items-center gap-4 pt-2">
            <a href="#campaigns-grid-container" class="inline-flex items-center gap-2.5 bg-[#14532D] hover:bg-[#0F3D21] text-white px-7 py-3.5 rounded-2xl text-base font-bold transition-all shadow-md hover:shadow-xl transform hover:-translate-y-0.5">
              <span class="material-symbols-outlined text-[20px]">explore</span>
              <span><?= e(ps_text('सभी अभियान देखें', 'Explore All Campaigns')) ?></span>
            </a>
            <a href="<?= e(base_url('/volunteer')) ?>" class="inline-flex items-center gap-2.5 bg-[#C05632] hover:bg-[#A9472B] text-white px-7 py-3.5 rounded-2xl text-base font-bold transition-all shadow-sm hover:shadow-md transform hover:-translate-y-0.5">
              <span class="material-symbols-outlined text-[20px]">groups</span>
              <span><?= e(ps_text('स्वयंसेवक बनें', 'Join as Volunteer')) ?></span>
            </a>
            <a href="<?= e(base_url('/donation')) ?>" class="inline-flex items-center gap-2 bg-white hover:bg-[#F8FAFC] text-[#14532D] px-6 py-3.5 rounded-2xl text-base font-bold transition-all shadow-xs border border-[#E2E8F0] hover:border-[#14532D]/30">
              <span class="material-symbols-outlined text-[20px] text-[#C05632]">volunteer_activism</span>
              <span><?= e(ps_text('अभियान सहयोग', 'Support a Cause')) ?></span>
            </a>
          </div>
        </div>

        <!-- Signature Poetic Quote Card Column -->
        <div class="lg:col-span-4 flex justify-center">
          <div class="bg-white rounded-3xl p-6 sm:p-7 shadow-md hover:shadow-xl border-l-4 border-[#C05632] border-t border-r border-b border-[#E5E7EB] w-full max-w-md transition-all relative overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-[#F1F7F2] rounded-full pointer-events-none -z-0"></div>
            <div class="relative z-10">
              <p class="font-quote-editorial text-lg text-[#1E293B] italic leading-snug font-medium mb-4">
                "<?= e(ps_text('हारना सीखा नहीं है, जीत का मैं गीत हूँ। जुगनुओं का संग है, इंसानियत का मीत हूँ।', 'I have not learned to lose; I am a song of victory. With fireflies as companions, I am a friend to humanity.')) ?>"
              </p>
              <div class="flex items-center justify-between text-xs text-[#64748B] pt-3 border-t border-[#F1F5F9]">
                <span class="font-bold text-[#14532D] uppercase tracking-wider">— <?= e(ps_text('डॉ. प्रदीप सारंग', 'Pradeep Sarang')) ?></span>
                <span class="text-[#94A3B8]"><?= e(ps_text('कवि व पर्यावरणविद्', 'Poet & Environmentalist')) ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 2. IMPACT METRICS STRIP -->
  <section class="w-full bg-[#18392B] text-white py-8 relative shadow-md">
    <div class="max-w-container-max mx-auto px-4 sm:px-8">
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-6 text-center">
        <!-- Metric 1 -->
        <div class="flex flex-col items-center p-3 rounded-2xl hover:bg-white/5 transition-colors">
          <span class="material-symbols-outlined text-[#F4C96B] text-[32px] mb-1">history_edu</span>
          <span class="text-3xl lg:text-4xl text-[#F4C96B] font-extrabold leading-tight">35+ <?= e(ps_text('वर्ष', 'Yrs')) ?></span>
          <span class="text-xs text-[#CBD5E1] mt-1 font-medium"><?= e(ps_text('अनवरत जनसेवा (1987 से)', 'Continuous Service')) ?></span>
        </div>
        <!-- Metric 2 -->
        <div class="flex flex-col items-center p-3 rounded-2xl hover:bg-white/5 transition-colors">
          <span class="material-symbols-outlined text-[#6FD08C] text-[32px] mb-1">forest</span>
          <span class="text-3xl lg:text-4xl text-white font-extrabold leading-tight">50,000+</span>
          <span class="text-xs text-[#CBD5E1] mt-1 font-medium"><?= e(ps_text('ग्रीन गैंग पौधरोपण', 'Trees Planted')) ?></span>
        </div>
        <!-- Metric 3 -->
        <div class="flex flex-col items-center p-3 rounded-2xl hover:bg-white/5 transition-colors">
          <span class="material-symbols-outlined text-[#F0B45C] text-[32px] mb-1">nest_cam_wired_stand</span>
          <span class="text-3xl lg:text-4xl text-[#F0B45C] font-extrabold leading-tight">10,000+</span>
          <span class="text-xs text-[#CBD5E1] mt-1 font-medium"><?= e(ps_text('परिंदा जल-सकोरे वितरण', 'Bird Water Bowls')) ?></span>
        </div>
        <!-- Metric 4 -->
        <div class="flex flex-col items-center p-3 rounded-2xl hover:bg-white/5 transition-colors">
          <span class="material-symbols-outlined text-[#76B7D8] text-[32px] mb-1">domain</span>
          <span class="text-3xl lg:text-4xl text-white font-extrabold leading-tight">150+ <?= e(ps_text('गाँव', 'Villages')) ?></span>
          <span class="text-xs text-[#CBD5E1] mt-1 font-medium"><?= e(ps_text('बाराबंकी व अवध अंचल', 'Barabanki & Awadh')) ?></span>
        </div>
        <!-- Metric 5 -->
        <div class="col-span-2 md:col-span-1 flex flex-col items-center p-3 rounded-2xl hover:bg-white/5 transition-colors">
          <span class="material-symbols-outlined text-[#E67E57] text-[32px] mb-1">handshake</span>
          <span class="text-3xl lg:text-4xl text-[#E67E57] font-extrabold leading-tight">100%</span>
          <span class="text-xs text-[#CBD5E1] mt-1 font-medium"><?= e(ps_text('पूर्णतः जन-भागीदारी', 'Community Driven')) ?></span>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. INTERACTIVE CATEGORY FILTER -->
  <section class="w-full bg-[#FAF8F3] pt-10 pb-4 border-b border-[#E5E7EB]" id="campaign-filter-anchor">
    <div class="max-w-container-max mx-auto px-4 sm:px-8">
      <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 pb-2">
        <div>
          <span class="text-xs uppercase tracking-widest text-[#C05632] font-bold"><?= e(ps_text('जन-आंदोलन संवर्ग', 'Campaign Themes')) ?></span>
          <h2 class="text-2xl sm:text-3xl text-[#14532D] font-extrabold mt-0.5"><?= e(ps_text('सक्रिय अभियानों की सूची', 'Active Campaigns & Movements')) ?></h2>
        </div>

        <!-- Filter Tabs Bar -->
        <div class="flex flex-wrap items-center gap-2 p-1.5 bg-white rounded-2xl border border-[#E5E7EB] shadow-xs" id="campaign-tabs">
          <button type="button" data-filter="all" class="campaign-tab-btn px-4 py-2 rounded-xl text-xs sm:text-sm bg-[#14532D] text-white shadow-xs transition-all font-bold cursor-pointer">
            <?= e(ps_text('सभी अभियान', 'All Campaigns')) ?>
          </button>
          <button type="button" data-filter="unity" class="campaign-tab-btn px-4 py-2 rounded-xl text-xs sm:text-sm text-[#475467] hover:text-[#14532D] hover:bg-[#F1F7F2] transition-all font-semibold cursor-pointer">
            <?= e(ps_text('राष्ट्रीय चेतना (सरदार पटेल)', 'National Integration')) ?>
          </button>
          <button type="button" data-filter="eco" class="campaign-tab-btn px-4 py-2 rounded-xl text-xs sm:text-sm text-[#475467] hover:text-[#14532D] hover:bg-[#F1F7F2] transition-all font-semibold cursor-pointer">
            <?= e(ps_text('पर्यावरण व हरियाली', 'Environment & Green Gang')) ?>
          </button>
          <button type="button" data-filter="bird" class="campaign-tab-btn px-4 py-2 rounded-xl text-xs sm:text-sm text-[#475467] hover:text-[#14532D] hover:bg-[#F1F7F2] transition-all font-semibold cursor-pointer">
            <?= e(ps_text('परिंदा व जीव-दया', 'Bird Protection')) ?>
          </button>
          <button type="button" data-filter="culture" class="campaign-tab-btn px-4 py-2 rounded-xl text-xs sm:text-sm text-[#475467] hover:text-[#14532D] hover:bg-[#F1F7F2] transition-all font-semibold cursor-pointer">
            <?= e(ps_text('अवधी संस्कृति व साहित्य', 'Culture & Literature')) ?>
          </button>
          <button type="button" data-filter="guidance" class="campaign-tab-btn px-4 py-2 rounded-xl text-xs sm:text-sm text-[#475467] hover:text-[#14532D] hover:bg-[#F1F7F2] transition-all font-semibold cursor-pointer">
            <?= e(ps_text('युवा अभिप्रेरण व मार्गदर्शन', 'Youth Guidance')) ?>
          </button>
          <button type="button" data-filter="sarvodaya" class="campaign-tab-btn px-4 py-2 rounded-xl text-xs sm:text-sm text-[#475467] hover:text-[#14532D] hover:bg-[#F1F7F2] transition-all font-semibold cursor-pointer">
            <?= e(ps_text('सर्वोदय (संत विनोबा भावे)', 'Sarvodaya & Bhoodan')) ?>
          </button>
        </div>
      </div>
    </div>
  </section>

  <!-- 4. CAMPAIGNS LISTING GRID (DYNAMIC DATABASE DRIVEN) -->
  <section class="w-full bg-[#FAF8F3] py-10 lg:py-16">
    <div class="max-w-container-max mx-auto px-4 sm:px-8">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10" id="campaigns-grid-container">
        
        <!-- ==============================================
             PRIMARY FEATURED FLAGSHIP CAMPAIGN CARD (HIGH-END 2-COLUMN SPLIT)
             ============================================== -->
        <?php if ($primaryCampaign): ?>
        <article class="campaign-card lg:col-span-12 bg-white rounded-3xl shadow-xl hover:shadow-2xl border-2 border-[#C05632]/40 transition-all duration-300 overflow-hidden" data-category="<?= e($primaryCampaign['category']) ?>">
          <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
            
            <!-- Left Media Column (100% Uncropped Image Container with Flagship Badge on the RIGHT) -->
            <div class="lg:col-span-6 relative bg-[#F8FAFC] p-5 sm:p-7 border-b lg:border-b-0 lg:border-r border-[#E5E7EB] flex flex-col justify-between min-h-[360px] sm:min-h-[420px] lg:min-h-[500px]">
              <!-- Floating Flagship Badge (Positioned on the RIGHT) -->
              <div class="flex justify-end w-full z-10 mb-2">
                <span class="inline-flex items-center gap-1.5 bg-[#14532D] text-white px-4 py-1.5 rounded-full text-xs sm:text-sm font-bold shadow-md border border-[#14532D]/20">
                  <span class="material-symbols-outlined text-[16px] text-[#F4C96B]">flag</span>
                  <span><?= e(ps_text('प्राथमिक मुख्य जन-अभियान', 'Primary Flagship Campaign')) ?></span>
                </span>
              </div>

              <!-- 100% Uncropped Poster Graphic -->
              <div class="relative w-full my-auto flex items-center justify-center py-2 z-10">
                <div class="w-full rounded-2xl overflow-hidden shadow-xs border border-[#E5E7EB] bg-white p-1.5">
                  <img src="<?= e($primaryCampaign['image']) ?>" alt="<?= e($primaryCampaign['title']) ?>" class="w-full h-auto max-h-[440px] object-contain rounded-xl block mx-auto">
                </div>
              </div>

              <!-- Bottom Trust Label Overlay -->
              <div class="pt-3 z-10 flex items-center justify-between text-xs text-[#64748B] border-t border-[#E5E7EB] mt-2">
                <span class="flex items-center gap-1.5 font-bold text-[#14532D]">
                  <span class="material-symbols-outlined text-[#C05632] text-[18px]">verified</span>
                  <span>सरदार पटेल समाजोत्थान ट्रस्ट • 1987</span>
                </span>
                <span class="font-bold text-[#14532D] bg-[#F1F7F2] px-2.5 py-1 rounded-md border border-[#15803D]/20"><?= e(ps_text('पटेल चेतना रथ यात्रा', 'Patel Chetna Rath Yatra')) ?></span>
              </div>
            </div>

            <!-- Right Content Details Column -->
            <div class="lg:col-span-6 p-6 sm:p-10 lg:p-12 flex flex-col justify-between bg-white">
              <div>
                <!-- Subtitle Badge -->
                <div class="inline-flex items-center gap-2 text-xs uppercase font-bold text-[#C05632] tracking-wider bg-[#FAF8F3] px-3.5 py-1.5 rounded-full border border-[#C05632]/30 mb-4">
                  <span class="material-symbols-outlined text-[16px]">stars</span>
                  <span><?= e(ps_text('सरदार पटेल समाजोत्थान ट्रस्ट • मुख्य जनसेवा', 'Sardar Patel Trust • Flagship Drive')) ?></span>
                </div>

                <!-- Headline -->
                <h3 class="font-display-hero text-2xl sm:text-3xl lg:text-4xl text-[#14532D] font-extrabold leading-snug mb-4">
                  <?= e($primaryCampaign['title']) ?>
                </h3>

                <!-- Narrative Excerpt -->
                <p class="text-base sm:text-lg text-[#334155] leading-relaxed mb-6 font-normal">
                  <?= e(trim(preg_replace('/\s+/', ' ', strip_tags(ps_decode_entities((string)$primaryCampaign['excerpt']))))) ?>
                </p>

                <?php if ($primaryCampaign['goal_amount'] > 0): 
                  $pct = min(100, round(($primaryCampaign['raised_amount'] / $primaryCampaign['goal_amount']) * 100));
                ?>
                <!-- Goal Progress Bar -->
                <div class="mb-6 p-4 bg-[#F1F7F2] rounded-2xl border border-[#E5E7EB]">
                  <div class="flex items-center justify-between text-xs font-bold text-[#14532D] mb-1.5">
                    <span><?= e(ps_text('सहयोग प्रगति:', 'Funding Progress:')) ?> <?= $pct ?>%</span>
                    <span>₹<?= number_format($primaryCampaign['raised_amount']) ?> / ₹<?= number_format($primaryCampaign['goal_amount']) ?></span>
                  </div>
                  <div class="w-full bg-[#CBD5E1] h-3 rounded-full overflow-hidden">
                    <div class="bg-[#15803D] h-full rounded-full" style="width: <?= $pct ?>%;"></div>
                  </div>
                </div>
                <?php endif; ?>

                <!-- Key Feature Highlights -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 bg-[#F1F7F2] rounded-2xl mb-8 border border-[#E5E7EB]">
                  <?php foreach ($primaryCampaign['highlights'] as $hl): ?>
                  <div class="flex items-start gap-2">
                    <span class="material-symbols-outlined text-[#15803D] text-[18px] mt-0.5">check_circle</span>
                    <span class="text-xs sm:text-sm font-bold text-[#14532D]"><?= e($hl) ?></span>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>

              <!-- Footer Call-to-Actions -->
              <div class="flex flex-wrap items-center justify-between gap-4 pt-6 border-t border-[#E5E7EB]">
                <div class="flex flex-wrap items-center gap-3">
                  <?php 
                    $pSlugLower = strtolower($primaryCampaign['slug']);
                    $primaryLink = base_url('/campaigns/' . $primaryCampaign['slug']);
                    if ($pSlugLower === 'sardar-patel-ekta' || str_contains($pSlugLower, 'patel') || str_contains($pSlugLower, 'sardar')) {
                        $primaryLink = base_url('/sardar-patel-ekta');
                    } elseif ($pSlugLower === 'hariyali-campaign' || str_contains($pSlugLower, 'green') || str_contains($pSlugLower, 'hariyali')) {
                        $primaryLink = base_url('/green-gang');
                    }
                  ?>
                  <a href="<?= e($primaryLink) ?>" class="inline-flex items-center gap-2 bg-[#14532D] hover:bg-[#0F3D21] text-white px-6 py-3.5 rounded-2xl text-sm font-bold transition-all shadow-md hover:shadow-lg transform hover:-translate-y-0.5">
                    <span><?= e(ps_text('अभियान विस्तृत विवरण', 'Explore Campaign Details')) ?></span>
                    <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                  </a>
                  <a href="<?= e(base_url('/volunteer')) ?>" class="inline-flex items-center gap-2 bg-white hover:bg-[#F8FAFC] text-[#14532D] px-5 py-3.5 rounded-2xl text-sm font-bold transition-all border border-[#CBD5E1] hover:border-[#14532D]">
                    <span class="material-symbols-outlined text-[18px] text-[#C05632]">flag</span>
                    <span><?= e(ps_text('एकता दल से जुड़ें', 'Join Campaign')) ?></span>
                  </a>
                  <a href="<?= e(base_url('/donation')) ?>" class="inline-flex items-center gap-2 bg-[#C05632] hover:bg-[#A9472B] text-white px-5 py-3.5 rounded-2xl text-sm font-bold transition-all shadow-sm">
                    <span class="material-symbols-outlined text-[18px]">volunteer_activism</span>
                    <span><?= e(ps_text('अभियान सहयोग', 'Support Cause')) ?></span>
                  </a>
                </div>
                <span class="text-xs text-[#94A3B8] font-medium hidden xl:inline-block">#PradeepSarang #Barabanki</span>
              </div>
            </div>

          </div>
        </article>
        <?php endif; ?>

        <!-- ==============================================
             SECONDARY CAMPAIGNS GRID (100% UNIFORM FULL-FILL IMAGE CARDS)
             ============================================== -->
        <?php foreach ($regularCampaigns as $c): 
          $cKey = $c['canonical_key'] ?? '';
          $cSlugLower = strtolower($c['slug'] ?? '');
          $catBadgeColor = 'text-[#15803D] bg-[#F1F7F2] border-[#15803D]/20';
          $catBadgeText = ps_text('पर्यावरण व हरियाली', 'Environment & Green');
          $badgeDotColor = 'bg-[#86EFAC]';

          if ($c['category'] === 'bird' || $cKey === 'bird') {
              $catBadgeColor = 'text-[#C05632] bg-[#FAF8F3] border-[#C05632]/20';
              $catBadgeText = ps_text('परिंदा व जीव-दया', 'Bird Protection');
              $badgeDotColor = 'bg-[#FB923C]';
          } elseif ($c['category'] === 'culture' || $cKey === 'culture') {
              $catBadgeColor = 'text-[#78350F] bg-[#FFFBEB] border-[#F59E0B]/20';
              $catBadgeText = ps_text('अवधी संस्कृति व साहित्य', 'Culture & Literature');
              $badgeDotColor = 'bg-[#FBBF24]';
          } elseif ($c['category'] === 'guidance' || $c['category'] === 'education' || $cKey === 'guidance') {
              $catBadgeColor = 'text-[#1E40AF] bg-[#EFF6FF] border-[#3B82F6]/20';
              $catBadgeText = ps_text('युवा प्रेरणा व मार्गदर्शन', 'Youth Inspiration & Guidance');
              $badgeDotColor = 'bg-[#60A5FA]';
          } elseif ($c['category'] === 'unity' || $cKey === 'patel') {
              $catBadgeColor = 'text-[#14532D] bg-[#F1F7F2] border-[#15803D]/20';
              $catBadgeText = ps_text('राष्ट्रीय चेतना व समरसता', 'National Integration');
              $badgeDotColor = 'bg-[#86EFAC]';
          } elseif ($c['category'] === 'sarvodaya' || $cKey === 'vinoba') {
              $catBadgeColor = 'text-[#B45309] bg-[#FFFBEB] border-[#D97706]/20';
              $catBadgeText = ps_text('भूदान, सर्वोदय व ग्राम-स्वराज', 'Sarvodaya & Bhoodan');
              $badgeDotColor = 'bg-[#F59E0B]';
          }

          $campaignLink = base_url('/campaigns/' . ($c['slug'] ?? ''));
          $isAcharyakul = $cKey === 'acharyakul';
          if ($cKey === 'aankhen' || str_contains($cSlugLower, 'aankh')) {
              $campaignLink = base_url('/aankhein-foundation');
          } elseif ($cKey === 'hariyali' || str_contains($cSlugLower, 'green') || str_contains($cSlugLower, 'hariyali')) {
              $campaignLink = base_url('/green-gang');
          } elseif ($cKey === 'patel' || str_contains($cSlugLower, 'patel') || str_contains($cSlugLower, 'sardar')) {
              $campaignLink = base_url('/sardar-patel-ekta');
          } elseif ($cKey === 'bird' || str_contains($cSlugLower, 'gauraiya') || str_contains($cSlugLower, 'parinda')) {
              $campaignLink = base_url('/gauraiya-bachao-abhiyan');
          } elseif ($cKey === 'vinoba' || str_contains($cSlugLower, 'vinoba') || str_contains($cSlugLower, 'bhave')) {
              $campaignLink = base_url('/campaigns/sant-vinoba-bhave');
          }
        ?>
        <article class="campaign-card lg:col-span-6 bg-white rounded-3xl shadow-sm hover:shadow-xl border border-[#E5E7EB] transition-all duration-300 overflow-hidden flex flex-col justify-between hover:-translate-y-1" data-category="<?= e($c['category']) ?>">
          <div>
            <!-- Full Edge-to-Edge Image Header (Uniform Dimensions across all cards) -->
            <div class="relative w-full h-64 sm:h-72 bg-[#18392B] overflow-hidden border-b border-[#E5E7EB] group">
              <?php if (!$isAcharyakul): ?><a href="<?= e($campaignLink) ?>" class="block w-full h-full"><?php else: ?><div class="block w-full h-full"><?php endif; ?>
                <img src="<?= e($c['image']) ?>" alt="<?= e($c['title']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
              <?php if (!$isAcharyakul): ?></a><?php else: ?></div><?php endif; ?>

              <!-- Top Floating Category Badge -->
              <div class="absolute top-4 left-4 z-10 pointer-events-none">
                <span class="text-xs font-bold text-white bg-black/50 backdrop-blur-md px-3 py-1 rounded-full border border-white/20 shadow-xs inline-flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full <?= e($badgeDotColor) ?>"></span>
                  <span><?= e($catBadgeText) ?></span>
                </span>
              </div>

              <!-- Top Floating Status Badge -->
              <?php if (!empty($c['status'])): ?>
              <div class="absolute top-4 right-4 z-10 pointer-events-none">
                <span class="text-xs font-semibold text-white bg-black/40 backdrop-blur-md px-2.5 py-0.5 rounded-md border border-white/20 capitalize">● <?= e($c['status']) ?></span>
              </div>
              <?php endif; ?>
            </div>

            <!-- Content Area -->
            <div class="p-6 sm:p-8">
              <h3 class="text-xl sm:text-2xl font-extrabold text-[#14532D] mb-3 leading-snug">
                <?php if (!$isAcharyakul): ?><a href="<?= e($campaignLink) ?>" class="hover:text-[#C05632] transition-colors"><?php else: ?><span><?php endif; ?>
                  <?php if ($cKey === 'bird'): ?>
                    <span><?= e(ps_text('गौरैया बचाओ अभियान', 'Save Sparrows Campaign')) ?></span>
                    <span class="block text-sm sm:text-base font-semibold text-[#475467] mt-1"><?= e(ps_text('(परिंदा संरक्षण)', '(Bird Conservation)')) ?></span>
                  <?php else: ?>
                    <?= e($c['title']) ?>
                  <?php endif; ?>
                <?php if (!$isAcharyakul): ?></a><?php else: ?></span><?php endif; ?>
              </h3>

              <p class="text-sm text-[#475467] leading-relaxed mb-5" <?= $isAcharyakul ? 'style="white-space: pre-line"' : '' ?>>
                <?= e($isAcharyakul ? $c['excerpt'] : trim(preg_replace('/\s+/', ' ', strip_tags(ps_decode_entities((string)$c['excerpt']))))) ?>
              </p>

              <?php if ($c['goal_amount'] > 0): 
                $pct = min(100, round(($c['raised_amount'] / $c['goal_amount']) * 100));
              ?>
              <!-- Goal Progress Bar -->
              <div class="mb-5 p-3.5 bg-[#FAF8F3] rounded-2xl border border-[#E5E7EB]">
                <div class="flex items-center justify-between text-xs font-bold text-[#14532D] mb-1">
                  <span><?= e(ps_text('सहयोग:', 'Goal:')) ?> <?= $pct ?>%</span>
                  <span>₹<?= number_format($c['raised_amount']) ?> / ₹<?= number_format($c['goal_amount']) ?></span>
                </div>
                <div class="w-full bg-[#E2E8F0] h-2.5 rounded-full overflow-hidden">
                  <div class="bg-[#C05632] h-full rounded-full" style="width: <?= $pct ?>%;"></div>
                </div>
              </div>
              <?php endif; ?>

              <!-- Highlights Checklist -->
              <div class="space-y-2 mb-2 bg-[#F1F7F2] p-3.5 rounded-2xl border border-[#E5E7EB]">
                <?php foreach ($c['highlights'] as $hl): ?>
                <div class="flex items-center gap-2.5 text-[#14532D] text-xs sm:text-sm font-semibold">
                  <span class="material-symbols-outlined text-[18px] text-[#15803D]">check_circle</span>
                  <span><?= e($hl) ?></span>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- Card Footer Actions -->
          <div class="px-6 sm:px-8 pb-6 pt-4 border-t border-[#F1F5F9] flex flex-wrap items-center justify-between gap-3 bg-[#FAFAFA]">
            <div class="flex flex-wrap items-center gap-2">
              <?php if (!$isAcharyakul): ?><a href="<?= e($campaignLink) ?>" class="inline-flex items-center gap-1.5 bg-[#14532D] hover:bg-[#0F3D21] text-white px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all shadow-xs"><?php else: ?><span aria-disabled="true" class="inline-flex items-center gap-1.5 bg-[#94A3B8] text-white px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold cursor-not-allowed"><?php endif; ?>
                <span><?= e(ps_text('अभियान विवरण देखें', 'View Campaign')) ?></span>
                <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
              <?php if (!$isAcharyakul): ?></a><?php else: ?></span><?php endif; ?>
              <?php if (!$isAcharyakul): ?><a href="<?= e(base_url('/volunteer')) ?>" class="inline-flex items-center gap-1.5 bg-white hover:bg-[#F1F7F2] text-[#14532D] px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all border border-[#CBD5E1]"><?php else: ?><span aria-disabled="true" class="inline-flex items-center gap-1.5 bg-white text-[#94A3B8] px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-bold cursor-not-allowed border border-[#CBD5E1]"><?php endif; ?>
                <span class="material-symbols-outlined text-[16px] text-[#15803D]">handshake</span>
                <span><?= e(ps_text('सहभागिता करें', 'Participate')) ?></span>
              <?php if (!$isAcharyakul): ?></a><?php else: ?></span><?php endif; ?>
            </div>
            <?php if (!$isAcharyakul): ?><a href="<?= e(base_url('/donation')) ?>" class="inline-flex items-center gap-1.5 bg-[#C05632] hover:bg-[#A9472B] text-white px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all shadow-xs"><?php else: ?><span aria-disabled="true" class="inline-flex items-center gap-1.5 bg-[#94A3B8] text-white px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold cursor-not-allowed"><?php endif; ?>
              <span class="material-symbols-outlined text-[16px]">volunteer_activism</span>
              <span><?= e(ps_text('सहयोग करें (Donate)', 'Donate Now')) ?></span>
            <?php if (!$isAcharyakul): ?></a><?php else: ?></span><?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 5. "अभियानों में कैसे जुड़ें?" (How to Get Involved - 3 Pillars) -->
  <section class="w-full bg-[#F1F7F2] py-14 lg:py-20 border-t border-b border-[#E5E7EB]" id="volunteer-involvement">
    <div class="max-w-container-max mx-auto px-4 sm:px-8">
      <div class="text-center max-w-2xl mx-auto mb-12">
        <span class="text-xs uppercase tracking-widest text-[#C05632] font-bold"><?= e(ps_text('सहभागिता के तीन सशक्त मार्ग', 'Three Ways to Participate')) ?></span>
        <h2 class="text-2xl sm:text-3xl lg:text-4xl text-[#14532D] font-extrabold mt-1"><?= e(ps_text('अभियानों में आप कैसे जुड़ सकते हैं?', 'How You Can Get Involved')) ?></h2>
        <p class="text-base text-[#475467] mt-3 leading-relaxed">
          <?= e(ps_text('प्रत्येक नागरिक का छोटा सा योगदान धरती और समाज में एक बड़ी क्रांति ला सकता है। आप अपनी रुचि और सुविधानुसार सीधे सहभागी बन सकते हैं।', 'Every small contribution drives lasting impact. Participate according to your passion and availability.')) ?>
        </p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8">
        <!-- Pillar 1 -->
        <div class="bg-white rounded-3xl p-8 shadow-sm hover:shadow-xl border border-[#E5E7EB] transition-all duration-300 flex flex-col justify-between hover:-translate-y-1">
          <div>
            <div class="w-16 h-16 rounded-2xl bg-[#F1F7F2] flex items-center justify-center text-[#15803D] mb-6 border border-[#E2E8F0] shadow-inner">
              <span class="material-symbols-outlined text-[36px]">diversity_1</span>
            </div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#15803D]"><?= e(ps_text('स्तम्भ १ • प्रत्यक्ष सेवा', 'Pillar 1 • Direct Service')) ?></span>
            <h3 class="text-xl font-bold text-[#14532D] mt-1 mb-3"><?= e(ps_text('\'ग्रीन गैंग\' के स्वयंसेवक बनें', 'Become a Green Gang Volunteer')) ?></h3>
            <p class="text-sm text-[#475467] leading-relaxed mb-6">
              <?= e(ps_text('वृक्षारोपण, परिंदा जलपात्र वितरण और गाँव की पर्यावरण सुरक्षा में अपना सक्रिय समय दें। अपने क्षेत्र में प्रकृति मित्रों का दस्ता तैयार करें।', 'Dedicate your time for tree planting, bird water pot distribution, and environmental youth squads in your village.')) ?>
            </p>
          </div>
          <a href="<?= e(base_url('/volunteer')) ?>" class="inline-flex items-center gap-2 text-[#15803D] hover:text-[#14532D] text-sm font-bold transition-colors">
            <span><?= e(ps_text('स्वयंसेवक फॉर्म भरें', 'Fill Volunteer Form')) ?></span>
            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
          </a>
        </div>

        <!-- Pillar 2 -->
        <div class="bg-white rounded-3xl p-8 shadow-sm hover:shadow-xl border border-[#E5E7EB] transition-all duration-300 flex flex-col justify-between hover:-translate-y-1">
          <div>
            <div class="w-16 h-16 rounded-2xl bg-[#FAF8F3] flex items-center justify-center text-[#C05632] mb-6 border border-[#E2E8F0] shadow-inner">
              <span class="material-symbols-outlined text-[36px]">campaign</span>
            </div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#C05632]"><?= e(ps_text('स्तम्भ २ • सामुदायिक संवाद', 'Pillar 2 • Community Outreach')) ?></span>
            <h3 class="text-xl font-bold text-[#14532D] mt-1 mb-3"><?= e(ps_text('गाँव / विद्यालय में \'ग्रीन चौपाल\'', 'Host a Green Chaupal')) ?></h3>
            <p class="text-sm text-[#475467] leading-relaxed mb-6">
              <?= e(ps_text('अपने संस्थान, पंचायत या विद्यालय में डॉ. प्रदीप सारंग जी को जन-संवाद, मानस विचार गोष्ठी, एकता चेतना अथवा पर्यावरण जागरूकता हेतु आमंत्रित करें।', 'Invite Pradeep Sarang to conduct environmental awareness or Awadhi literature sessions in your community.')) ?>
            </p>
          </div>
          <a href="<?= e(base_url('/contact')) ?>" class="inline-flex items-center gap-2 text-[#C05632] hover:text-[#A9472B] text-sm font-bold transition-colors">
            <span><?= e(ps_text('कार्यक्रम का आमंत्रण भेजें', 'Send Event Invite')) ?></span>
            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
          </a>
        </div>

        <!-- Pillar 3 -->
        <div class="bg-white rounded-3xl p-8 shadow-sm hover:shadow-xl border border-[#E5E7EB] transition-all duration-300 flex flex-col justify-between hover:-translate-y-1">
          <div>
            <div class="w-16 h-16 rounded-2xl bg-[#F1F7F2] flex items-center justify-center text-[#14532D] mb-6 border border-[#E2E8F0] shadow-inner">
              <span class="material-symbols-outlined text-[36px]">volunteer_activism</span>
            </div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#14532D]"><?= e(ps_text('स्तम्भ ३ • साधन सहयोग', 'Pillar 3 • Resource Support')) ?></span>
            <h3 class="text-xl font-bold text-[#14532D] mt-1 mb-3"><?= e(ps_text('सकोरे व पौध संरक्षण प्रायोजित करें', 'Sponsor Water Bowls & Saplings')) ?></h3>
            <p class="text-sm text-[#475467] leading-relaxed mb-6">
              <?= e(ps_text('गर्मी के मौसम में मिट्टी के सकोरे, दाना-पानी सामग्री अथवा फलदार व छायादार पौधे प्रायोजित कर मूक पक्षियों व धरा की सेवा में सहयोग दें।', 'Sponsor earthen water pots, bird grains, or tree guards to empower frontline conservation.')) ?>
            </p>
          </div>
          <a href="<?= e(base_url('/donation')) ?>" class="inline-flex items-center gap-2 text-[#14532D] hover:text-[#0F3D21] text-sm font-bold transition-colors">
            <span><?= e(ps_text('सहयोग राशि / सामग्री दान', 'Sponsor a Cause')) ?></span>
            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- 6. QUOTE BANNER SECTION -->
  <section class="w-full bg-white py-14 lg:py-18 text-center border-b border-[#E5E7EB]">
    <div class="max-w-3xl mx-auto px-4">
      <p class="font-quote-editorial text-xl sm:text-2xl text-[#14532D] leading-relaxed italic font-medium">
        "<?= e(ps_text('धरती को हरी-भरी बनाना और बेज़ुबानों की प्यास बुझाना केवल कर्म नहीं, आत्मा का धर्म है।', 'Greening the Earth and slaking the thirst of wildlife is not merely duty; it is the soul\'s calling.')) ?>"
      </p>
      <div class="flex items-center justify-center gap-3 mt-6">
        <div class="w-10 h-0.5 bg-[#15803D]"></div>
        <span class="text-base font-bold text-[#14532D]"><?= e(ps_text('डॉ. प्रदीप सारंग', 'Pradeep Sarang')) ?></span>
        <div class="w-10 h-0.5 bg-[#15803D]"></div>
      </div>
      <span class="text-xs text-[#64748B] mt-1.5 block font-medium"><?= e(ps_text('पर्यावरणविद्, लोकसेवक एवं साहित्यकार, बाराबंकी', 'Environmentalist, Social Worker & Author, Barabanki')) ?></span>
    </div>
  </section>

  <!-- 7. LEADERSHIP CTA BANNER -->
  <section class="w-full bg-[#FAF8F3] py-14 lg:py-18">
    <div class="max-w-container-max mx-auto px-4 sm:px-8">
      <div class="bg-gradient-to-r from-[#14532D] via-[#18392B] to-[#15803D] rounded-3xl p-8 sm:p-12 text-white shadow-2xl flex flex-col lg:flex-row items-center justify-between gap-8 border border-white/10">
        <div class="max-w-2xl">
          <div class="inline-flex items-center gap-2 bg-white/10 px-3.5 py-1 rounded-full text-xs text-[#F4C96B] mb-3 font-bold border border-white/15">
            <span class="material-symbols-outlined text-[16px]">leaderboard</span>
            <span><?= e(ps_text('स्थानीय नेतृत्व एवं जन-पहल', 'Leadership & Local Outreach')) ?></span>
          </div>
          <h3 class="text-2xl sm:text-3xl lg:text-4xl text-white font-bold leading-tight mb-3">
            <?= e(ps_text('क्या आप अपने क्षेत्र में हमारे किसी अभियान का नेतृत्व करना चाहते हैं?', 'Would You Like to Lead a Campaign in Your Village or School?')) ?>
          </h3>
          <p class="text-sm sm:text-base text-white/80 leading-relaxed font-normal">
            <?= e(ps_text('यदि आप अपने गाँव, कस्बे, विद्यालय अथवा संस्था में हरियाली, परिंदा दाना-पानी या अवधी साहित्य गोष्ठी का आयोजन कराना चाहते हैं, तो हमसे सीधा संपर्क करें।', 'If you want to organize a Green Morning drive or Awadhi literature session in your institution, contact us directly.')) ?>
          </p>
        </div>

        <div class="flex flex-col sm:flex-row items-center gap-4 w-full lg:w-auto shrink-0">
          <a href="tel:<?= e($phoneClean) ?>" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-[#F4C96B] hover:bg-[#E5BA5A] text-[#14532D] px-7 py-3.5 rounded-2xl text-base font-bold transition-all shadow-lg transform hover:-translate-y-0.5">
            <span class="material-symbols-outlined text-[20px]">call</span>
            <span><?= e(ps_text('सीधा संवाद (', 'Direct Call (')) ?><?= e($phone) ?>)</span>
          </a>
          <a href="<?= e(base_url('/contact')) ?>" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-white/15 hover:bg-white/25 text-white px-7 py-3.5 rounded-2xl text-base font-bold transition-all border border-white/20">
            <span class="material-symbols-outlined text-[20px]">edit_note</span>
            <span><?= e(ps_text('संपर्क प्रपत्र भरें', 'Fill Contact Form')) ?></span>
          </a>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- Interactive Category Filter Script -->
<script>
  (function() {
    const tabs = document.querySelectorAll('.campaign-tab-btn');
    const cards = document.querySelectorAll('.campaign-card');

    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        const filter = tab.getAttribute('data-filter');

        // Toggle active tab styles
        tabs.forEach(t => {
          t.classList.remove('bg-[#14532D]', 'text-white', 'shadow-xs');
          t.classList.add('text-[#475467]');
        });
        tab.classList.add('bg-[#14532D]', 'text-white', 'shadow-xs');
        tab.classList.remove('text-[#475467]');

        // Filter cards smoothly
        cards.forEach(card => {
          const category = card.getAttribute('data-category');
          if (filter === 'all' || category === filter || (filter === 'guidance' && (category === 'guidance' || category === 'education'))) {
            card.style.display = '';
          } else {
            card.style.display = 'none';
          }
        });
      });
    });
  })();
</script>
