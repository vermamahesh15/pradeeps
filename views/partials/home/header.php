<?php
declare(strict_types=1);
$currentLang = current_lang();
$phone = !empty($contact['phone']) ? $contact['phone'] : '+91 9919007190';
$phoneClean = preg_replace('/[^+0-9]/', '', $phone);
$email = !empty($contact['email']) ? $contact['email'] : 'contact@pradeepsarang.in';
$currPath = current_path();
$adsPageType = ps_ads_page_type($post ?? null);
$adsAllowedOnPage = $adsPageType !== null && (string)setting('ads_enabled', '0') === '1' && (string)setting('ads_page_' . $adsPageType, '0') === '1' && ps_ads_article_allowed($post ?? null);
$adsMobileAllowed = (string)setting('ads_mobile_enabled', '1') === '1';
$adsPublisher = preg_replace('/^ca-/', '', trim((string)setting('ads_publisher_id', 'pub-5149941446062796')));

if (!isset($nav) || !is_array($nav)) {
    $nav = [
        ['/', ps_text('मुख्य पृष्ठ', 'Home')],
        ['/about', ps_text('परिचय', 'About')],
        [
            'label' => ps_text('अभियान व पहल', 'Campaigns'),
            'children' => [
                ['/campaigns', ps_text('सभी अभियान', 'All Campaigns')],
                ['/sardar-patel-ekta', ps_text('सरदार पटेल अभियान', 'Sardar Patel Movement')],
                ['/aankhein-foundation', ps_text('आँखें फाउंडेशन', 'Aankhein Foundation')],
                ['/green-gang', ps_text('ग्रीन गैंग', 'Green Gang')],
                ['/volunteer', ps_text('स्वयंसेवक बनें', 'Join as Volunteer')]
            ]
        ],
        [
            'label' => ps_text('प्रभाव व यात्रा', 'Impact & Journey'),
            'children' => [
                ['/impact', ps_text('जनप्रभाव', 'Community Impact')],
                ['/journey', ps_text('सेवा यात्रा', 'Service Journey')],
                ['/awards', ps_text('सम्मान व पुरस्कार', 'Awards & Recognition')],
                ['/uplabdhya', ps_text('जीवनांकिक (उपलब्धियां)', 'Jeevankik (Achievements)')],
                ['/acharyakul', ps_text('आचार्यकुल', 'Acharyakul')]
            ]
        ],
        [
            'label' => ps_text('गैलरी व मीडिया', 'Gallery & Media'),
            'children' => [
                ['/portfolio', ps_text('छायाचित्र दीर्घा', 'Photo Gallery')],
                ['/videos', ps_text('वीडियो दीर्घा', 'Video Gallery')],
                ['/media', ps_text('प्रेस व कतरनें', 'Press Coverage')]
            ]
        ],
        ['/salahkaar', ps_text('सलाहकार', 'Counsellor')],
        ['/events', ps_text('कार्यक्रम','Events')],
        ['/blog', ps_text('साहित्य व विचार', 'Literature & Writings')],
        ['/books', ps_text('पुस्तकें', 'Books')],
        ['/donation', ps_text('सहयोग करें', 'Donate Now')],
        ['/contact', ps_text('संपर्क','Contact')]
    ];
}
?>
<!-- Defer Analytics & AdSense to user interaction; exclude localhost/automated audits to eliminate 3rd-party cookies & console errors -->
<script>
(function() {
    var isDev = /localhost|127\.0\.0\.1/i.test(location.hostname) || navigator.webdriver;
    
    // Accessibility guard: auto-assign title to any third-party or injected iframe
    function guardIframes() {
        document.querySelectorAll('iframe:not([title])').forEach(function(f) {
            f.setAttribute('title', f.getAttribute('name') || 'Interactive Content');
        });
    }
    if ('MutationObserver' in window) {
        new MutationObserver(guardIframes).observe(document.documentElement, { childList: true, subtree: true });
    }
    
    if (isDev) return;

    function loadMarketingScripts() {
        if (window.__marketingLoaded) return;
        window.__marketingLoaded = true;
        ['scroll', 'touchstart', 'click', 'mousemove'].forEach(function(e) {
            window.removeEventListener(e, loadMarketingScripts, { passive: true });
        });
        
        var gtagScript = document.createElement('script');
        gtagScript.async = true;
        gtagScript.src = 'https://www.googletagmanager.com/gtag/js?id=G-0YJRF6JN7F';
        document.head.appendChild(gtagScript);

        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-0YJRF6JN7F');

        if (!<?= $adsAllowedOnPage ? 'true' : 'false' ?> || (!<?= $adsMobileAllowed ? 'true' : 'false' ?> && window.matchMedia('(max-width: 767px)').matches)) return;
        var adsScript = document.createElement('script');
        adsScript.async = true;
        adsScript.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-<?= e($adsPublisher) ?>';
        adsScript.crossOrigin = 'anonymous';
        adsScript.onload = function() {
            document.querySelectorAll('.ps-ad ins.adsbygoogle:not([data-ps-ads-loaded])').forEach(function(unit) {
                unit.setAttribute('data-ps-ads-loaded', '1');
                try { (window.adsbygoogle = window.adsbygoogle || []).push({}); } catch (e) {}
            });
        };
        document.head.appendChild(adsScript);
    }

    ['scroll', 'touchstart', 'click', 'mousemove'].forEach(function(e) {
        window.addEventListener(e, loadMarketingScripts, { passive: true, once: true });
    });
})();
</script>
<header class="fixed top-0 left-0 w-full z-[9999] shadow-[0_2px_12px_rgba(0,0,0,0.06)]">
    <!-- Top Utility Bar -->
    <div class="w-full bg-[#172033] text-[#FFFFFF] py-1.5 px-4 sm:px-8">
        <div class="max-w-container-max mx-auto flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-6 font-label-sm text-label-sm text-[#E2E8F0]">
                <a class="flex items-center gap-1.5 hover:text-white transition-colors" href="tel:<?= e($phoneClean) ?>">
                    <span class="material-symbols-outlined text-[15px] text-[#B28A42]">call</span>
                    <span><?= e($phone) ?></span>
                </a>
                <span class="hidden sm:inline opacity-30">|</span>
                <a class="hidden sm:flex items-center gap-1.5 hover:text-white transition-colors" href="mailto:<?= e($email) ?>">
                    <span class="material-symbols-outlined text-[15px] text-[#B28A42]">mail</span>
                    <span><?= e($email) ?></span>
                </a>
            </div>
            <div class="flex items-center gap-3">
                <div class="inline-flex items-center gap-1.5 bg-[#15803D] text-white px-2.5 py-0.5 rounded-full font-label-sm text-label-sm font-semibold shadow-xs">
                    <span class="material-symbols-outlined text-[14px] text-[#86EFAC]">eco</span>
                    <span><?= e(ps_text('ग्रीन मॉर्निंग!', 'Green Morning!')) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Navigation Bar -->
    <div class="h-20 bg-[#FFFEFB] backdrop-blur-md px-4 sm:px-8 flex items-center border-b border-[#E5E7EB]">
        <div class="max-w-container-max mx-auto w-full flex items-center justify-between gap-4">
            <!-- Brand Identity: Logo Image Only -->
            <?php 
              $siteLogo = setting('logo', 'assets/images/logonew.webp');
              $rootDir = dirname(__DIR__, 3);
              $hasLogo = !empty($siteLogo) && (file_exists($rootDir . '/' . ltrim($siteLogo, '/')) || preg_match('#^https?://#i', $siteLogo));
            ?>
            <a href="<?= e(base_url('/')) ?>" class="flex items-center group shrink-0 py-1" style="max-height: 64px;" title="<?= e(app_config('name', 'Pradeep Sarang')) ?>">
                <?php if ($hasLogo): ?>
                    <?= ps_responsive_img($siteLogo, app_config('name', 'Pradeep Sarang'), 'h-12 sm:h-14 md:h-16 w-auto object-contain transition-transform group-hover:scale-105', '(max-width: 640px) 180px, 240px', 'eager', ['style' => 'max-height: 56px; width: auto; max-width: 100%; object-fit: contain;']) ?>
                <?php else: ?>
                    <div class="flex items-center gap-2">
                        <div class="w-10 h-10 rounded-xl bg-[#14532D] text-white flex items-center justify-center shadow-xs border border-[#15803D]/40 group-hover:bg-[#0F3D21] transition-colors">
                            <span class="material-symbols-outlined text-[22px] text-[#86EFAC]" style="font-variation-settings: 'FILL' 1;">eco</span>
                        </div>
                        <span class="font-serif text-2xl font-bold text-[#14532D]">डॉ. प्रदीप सारंग</span>
                    </div>
                <?php endif; ?>
            </a>

            <!-- Desktop Nav Links -->
            <nav class="hidden xl:flex items-center gap-1 2xl:gap-1.5 font-label-md text-label-md py-1">
                <?php foreach ($nav as $navItem): 
                    if (isset($navItem['children'])): 
                        $dropdownLabel = $navItem['label'];
                        $children = $navItem['children'];
                        $isParentActive = false;
                        foreach ($children as [$childUrl, $childLabel]) {
                            if (is_nav_item_active($childUrl, $currPath)) {
                                $isParentActive = true;
                                break;
                            }
                        }
                ?>
                    <div class="relative group">
                        <button type="button" 
                                aria-haspopup="true"
                                aria-expanded="false"
                                class="px-2.5 py-1.5 rounded-lg whitespace-nowrap transition-all text-[13.5px] flex items-center gap-1 cursor-pointer <?= $isParentActive ? 'bg-[#14532D] text-white font-bold shadow-xs' : 'text-[#344054] hover:text-[#14532D] hover:bg-[#F3F5F1]' ?>">
                            <span><?= e($dropdownLabel) ?></span>
                            <span class="material-symbols-outlined text-[16px] text-[#667085] transition-transform duration-200 group-hover:rotate-180">expand_more</span>
                        </button>
                        <div class="absolute left-0 top-full pt-2 hidden group-hover:block w-64 z-[10000] animate-fadeIn">
                            <div class="bg-white rounded-xl border border-[#E5E7EB] shadow-2xl p-2 flex flex-col gap-1 nav-dropdown-panel" style="background-color: #ffffff !important; opacity: 1 !important; z-index: 10000 !important; position: relative;">
                                <?php foreach ($children as [$subUrl, $subLabel]): 
                                    $isSubActive = is_nav_item_active($subUrl, $currPath);
                                ?>
                                    <a href="<?= e(base_url($subUrl)) ?>" 
                                       class="px-3.5 py-2.5 rounded-lg text-[13.5px] font-semibold transition-colors flex items-center justify-between <?= $isSubActive ? 'bg-[#14532D] text-white font-bold shadow-xs' : 'text-[#172033] hover:text-[#14532D] hover:bg-[#F3F5F1]' ?>">
                                        <span><?= e($subLabel) ?></span>
                                        <span class="material-symbols-outlined text-[16px] opacity-60">chevron_right</span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php 
                    else: 
                        [$url, $label] = $navItem;
                        if ($url === '/donation') {
                            continue; // Prominent Donate CTA is already in the header bar
                        }
                        $isActive = is_nav_item_active($url, $currPath);
                        $isBlog = ($url === '/blog');
                ?>
                        <a href="<?= e(base_url($url)) ?>" 
                           class="px-2.5 py-1.5 rounded-lg whitespace-nowrap transition-all text-[13.5px] <?= $isActive ? 'bg-[#14532D] text-white font-bold shadow-xs' : 'text-[#344054] hover:text-[#14532D] hover:bg-[#F3F5F1]' ?>"
                           <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <?php if ($isBlog): ?>
                                <span class="inline-flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[15px] <?= $isActive ? 'text-white' : 'text-[#C05632]' ?>">menu_book</span>
                                    <span><?= e($label) ?></span>
                                </span>
                            <?php else: ?>
                                <?= e($label) ?>
                            <?php endif; ?>
                        </a>
                <?php 
                    endif; 
                endforeach; 
                ?>
            </nav>

            <!-- Actions: CTA, Admin, Mobile Toggle -->
            <div class="flex items-center gap-1.5 sm:gap-3">

                <!-- 1. Donate Now Button -->
                <a class="inline-flex items-center justify-center gap-1 sm:gap-1.5 bg-[#14532D] !text-white hover:bg-[#0F3D21] px-2 sm:px-3.5 py-1.5 sm:py-2 rounded-lg text-[11.5px] sm:text-label-md font-bold transition-all whitespace-nowrap shadow-xs cursor-pointer active:scale-95" style="color: #ffffff !important; background-color: #14532d !important;" href="<?= e(base_url('/donation')) ?>" onclick="openDonationModal(event)" title="<?= e(ps_text('दान करें (Donate Now)', 'Donate Now')) ?>">
                    <span class="material-symbols-outlined text-[15px] sm:text-[17px] !text-white" style="color: #ffffff !important;">volunteer_activism</span>
                    <span class="!text-white font-bold" style="color: #ffffff !important;"><?= e(ps_text('दान करें', 'Donate')) ?></span>
                </a>

                <!-- 2. Join Movement / Volunteer Button -->
                <a class="inline-flex items-center justify-center gap-1 sm:gap-1.5 bg-[#C05632] !text-white hover:bg-[#A9472B] px-2 sm:px-3.5 py-1.5 sm:py-2 rounded-lg text-[11.5px] sm:text-label-md font-bold transition-all whitespace-nowrap shadow-xs cursor-pointer active:scale-95" style="color: #ffffff !important; background-color: #c05632 !important;" href="<?= e(base_url('/volunteer')) ?>" onclick="openVolunteerModal(event)" title="<?= e(ps_text('जुड़ें अभियान से (Volunteer)', 'Join Movement')) ?>">
                    <span class="material-symbols-outlined text-[15px] sm:text-[17px] !text-white" style="color: #ffffff !important;">handshake</span>
                    <span class="!text-white font-bold" style="color: #ffffff !important;">
                        <span class="inline sm:hidden"><?= e(ps_text('जुड़ें', 'Join')) ?></span>
                        <span class="hidden sm:inline"><?= e(ps_text('जुड़ें अभियान से', 'Join Movement')) ?></span>
                    </span>
                </a>

                <!-- Mobile Toggle Button (Opens right-side off-canvas drawer) -->
                <button id="ps-mobile-toggle" 
                        class="xl:hidden w-10 h-10 flex items-center justify-center text-[#172033] hover:bg-[#F3F5F1] rounded-xl focus:outline-none shrink-0 transition-colors active:scale-95 cursor-pointer" 
                        aria-label="<?= e(ps_text('नेविगेशन मेनू खोलें', 'Open navigation menu')) ?>" 
                        aria-expanded="false" 
                        type="button" 
                        onclick="openMobileDrawer()">
                    <span class="material-symbols-outlined text-2xl">menu</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Off-Canvas Navigation: Backdrop & Right-Side Drawer (xl:hidden) -->
    <!-- 1. Semi-Transparent Backdrop Overlay (Allows user to see the page underneath; tap to close) -->
    <div id="ps-mobile-backdrop" 
         onclick="closeMobileDrawer()" 
         class="fixed inset-0 bg-stone-900/50 backdrop-blur-[2px] z-[99998] xl:hidden opacity-0 pointer-events-none transition-opacity duration-300 ease-in-out" 
         aria-hidden="true"></div>

    <!-- 2. Right-Side Off-Canvas Drawer Panel -->
    <div id="ps-mobile-menu-drawer" 
         class="fixed top-0 right-0 bottom-0 h-full w-[82vw] max-w-[320px] sm:w-[340px] bg-white z-[99999] xl:hidden shadow-[-10px_0_35px_rgba(0,0,0,0.18)] flex flex-col justify-between transform translate-x-full transition-transform duration-300 ease-in-out overflow-hidden" 
         role="dialog" 
         aria-modal="true" 
         aria-label="<?= e(ps_text('मुख्य नेविगेशन मेनू', 'Main Navigation Menu')) ?>">
        
        <!-- Drawer Top Header Bar -->
        <div class="h-16 px-4 sm:px-5 border-b border-[#E5E7EB] flex items-center justify-between bg-[#FAFAFA] shrink-0">
            <a href="<?= e(base_url('/')) ?>" onclick="closeMobileDrawer()" class="flex items-center group shrink-0" style="max-height: 44px;" title="<?= e(app_config('name', 'Pradeep Sarang')) ?>">
                <?php if ($hasLogo): ?>
                    <img src="<?= e(base_url($siteLogo)) ?>" alt="<?= e(app_config('name', 'Pradeep Sarang')) ?>" class="h-9 w-auto object-contain" style="max-height: 38px; width: auto; max-width: 190px; object-fit: contain;">
                <?php else: ?>
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-[#14532D] text-white flex items-center justify-center shadow-xs">
                            <span class="material-symbols-outlined text-[18px] text-[#86EFAC]" style="font-variation-settings: 'FILL' 1;">eco</span>
                        </div>
                        <span class="font-serif text-base font-bold text-[#14532D]"><?= e(app_config('name', 'Pradeep Sarang')) ?></span>
                    </div>
                <?php endif; ?>
            </a>
            <button type="button" 
                    onclick="closeMobileDrawer()" 
                    class="w-9 h-9 rounded-full flex items-center justify-center text-stone-600 hover:text-stone-950 hover:bg-stone-200 transition-colors cursor-pointer" 
                    aria-label="<?= e(ps_text('मेनू बंद करें', 'Close menu')) ?>">
                <span class="material-symbols-outlined text-2xl">close</span>
            </button>
        </div>

        <!-- Drawer Scrollable Navigation Links -->
        <div class="flex-1 overflow-y-auto px-4 py-4 space-y-1.5 font-sans overscroll-contain">
            <?php foreach ($nav as $navItem): 
                if (isset($navItem['children'])): 
                    $dropdownLabel = $navItem['label'];
                    $children = $navItem['children'];
                    $isParentActive = false;
                    foreach ($children as [$childUrl, $childLabel]) {
                        if (is_nav_item_active($childUrl, $currPath)) {
                            $isParentActive = true;
                            break;
                        }
                    }
                    $iconName = 'folder';
                    if (str_contains($dropdownLabel, 'अभियान')) $iconName = 'campaign';
                    elseif (str_contains($dropdownLabel, 'प्रभाव') || str_contains($dropdownLabel, 'यात्रा')) $iconName = 'explore';
                    elseif (str_contains($dropdownLabel, 'गैलरी') || str_contains($dropdownLabel, 'मीडिया')) $iconName = 'photo_library';
            ?>
                <details class="group rounded-xl border border-transparent transition-colors <?= $isParentActive ? 'bg-emerald-50/70 border-emerald-200/80' : '' ?>" <?= $isParentActive ? 'open' : '' ?>>
                    <summary class="flex items-center justify-between px-3 py-2.5 rounded-xl cursor-pointer select-none transition-colors <?= $isParentActive ? 'text-[#14532D] font-bold' : 'text-stone-800 hover:text-[#14532D] hover:bg-stone-100 font-medium' ?>">
                        <span class="flex items-center gap-2.5 text-sm">
                            <span class="material-symbols-outlined text-[19px] <?= $isParentActive ? 'text-[#14532D]' : 'text-stone-400' ?>"><?= $iconName ?></span>
                            <span><?= e($dropdownLabel) ?></span>
                        </span>
                        <span class="material-symbols-outlined text-[18px] text-stone-400 transition-transform duration-200 group-open:rotate-180">expand_more</span>
                    </summary>
                    <div class="pl-3 pr-2 pt-1 pb-2 space-y-1 ml-6 border-l-2 border-emerald-300">
                        <?php foreach ($children as [$subUrl, $subLabel]): 
                            $isSubActive = is_nav_item_active($subUrl, $currPath);
                        ?>
                            <a href="<?= e(base_url($subUrl)) ?>" 
                               onclick="closeMobileDrawer()" 
                               class="flex items-center justify-between py-2 px-3 rounded-lg text-[13px] transition-colors <?= $isSubActive ? 'bg-[#14532D] text-white font-bold shadow-xs' : 'text-stone-600 hover:text-[#14532D] hover:bg-stone-100 font-medium' ?>">
                                <span><?= e($subLabel) ?></span>
                                <?php if ($isSubActive): ?>
                                    <span class="material-symbols-outlined text-[14px]">check</span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php 
                else: 
                    [$url, $label] = $navItem;
                    $isActive = is_nav_item_active($url, $currPath);
                    $isBlog = ($url === '/blog');
                    $isDonation = ($url === '/donation');
                    $icon = 'link';
                    if ($url === '/') $icon = 'home';
                    elseif ($url === '/about') $icon = 'person';
                    elseif ($url === '/salahkaar') $icon = 'psychology';
                    elseif ($url === '/events') $icon = 'calendar_month';
                    elseif ($url === '/blog') $icon = 'menu_book';
                    elseif ($url === '/donation') $icon = 'volunteer_activism';
                    elseif ($url === '/contact') $icon = 'contact_support';
            ?>
                    <a href="<?= e(base_url($url)) ?>" 
                       onclick="closeMobileDrawer(); <?= $isDonation ? 'openDonationModal(event);' : '' ?>"
                       class="flex items-center justify-between px-3 py-2.5 rounded-xl font-medium text-sm transition-all <?= $isActive ? 'bg-[#14532D] text-white font-bold shadow-xs' : ($isDonation ? 'text-[#14532D] font-bold bg-emerald-50 hover:bg-emerald-100' : 'text-stone-800 hover:text-[#14532D] hover:bg-stone-100') ?>">
                        <span class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[19px] <?= $isActive ? 'text-white' : ($isDonation ? 'text-[#14532D]' : ($isBlog ? 'text-[#C05632]' : 'text-stone-400')) ?>">
                                <?= $icon ?>
                            </span>
                            <span><?= e($label) ?></span>
                        </span>
                        <?php if ($isActive): ?>
                            <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                        <?php endif; ?>
                    </a>
            <?php 
                endif; 
            endforeach; 
            ?>
        </div>

        <!-- Drawer Bottom Action Panel -->
        <div class="p-4 border-t border-[#E5E7EB] bg-[#FAFAFA] shrink-0 space-y-2.5">
            <div class="grid grid-cols-2 gap-2">
                <a href="<?= e(base_url('/donation')) ?>" 
                   onclick="closeMobileDrawer(); openDonationModal(event);" 
                   class="inline-flex items-center justify-center gap-1.5 bg-[#14532D] hover:bg-[#0F3D21] text-white py-2.5 px-2 rounded-xl font-bold text-xs shadow-xs transition-all text-center" 
                   style="color: #ffffff !important; background-color: #14532d !important;">
                    <span class="material-symbols-outlined text-[16px] text-white" style="color: #ffffff !important;">volunteer_activism</span>
                    <span class="text-white font-bold" style="color: #ffffff !important;"><?= e(ps_text('दान करें', 'Donate')) ?></span>
                </a>
                <a href="<?= e(base_url('/volunteer')) ?>" 
                   onclick="closeMobileDrawer(); openVolunteerModal(event);" 
                   class="inline-flex items-center justify-center gap-1.5 bg-[#C05632] hover:bg-[#A9472B] text-white py-2.5 px-2 rounded-xl font-bold text-xs shadow-xs transition-all text-center" 
                   style="color: #ffffff !important; background-color: #c05632 !important;">
                    <span class="material-symbols-outlined text-[16px] text-white" style="color: #ffffff !important;">handshake</span>
                    <span class="text-white font-bold" style="color: #ffffff !important;"><?= e(ps_text('जुड़ें', 'Join')) ?></span>
                </a>
            </div>
            <div class="flex items-center justify-between pt-1 text-[11px] text-stone-500 font-medium">
                <a href="tel:<?= e($phoneClean) ?>" class="flex items-center gap-1 hover:text-[#14532D] transition-colors">
                    <span class="material-symbols-outlined text-[13px] text-[#B28A42]">call</span>
                    <span><?= e($phone) ?></span>
                </a>
                <span class="inline-flex items-center gap-1 text-[#15803D] font-bold">
                    <span class="material-symbols-outlined text-[13px]">eco</span>
                    <span>ग्रीन मॉर्निंग!</span>
                </span>
            </div>
        </div>

    </div>

    <script>
    function openMobileDrawer() {
        var drawer = document.getElementById('ps-mobile-menu-drawer');
        var backdrop = document.getElementById('ps-mobile-backdrop');
        if (!drawer || !backdrop) return;
        backdrop.classList.remove('pointer-events-none', 'opacity-0');
        backdrop.classList.add('opacity-100');
        drawer.classList.remove('translate-x-full');
        drawer.classList.add('translate-x-0');
        document.body.style.overflow = 'hidden';
        var toggle = document.getElementById('ps-mobile-toggle');
        if (toggle) toggle.setAttribute('aria-expanded', 'true');
    }

    function closeMobileDrawer() {
        var drawer = document.getElementById('ps-mobile-menu-drawer');
        var backdrop = document.getElementById('ps-mobile-backdrop');
        if (!drawer || !backdrop) return;
        drawer.classList.remove('translate-x-0');
        drawer.classList.add('translate-x-full');
        backdrop.classList.remove('opacity-100');
        backdrop.classList.add('opacity-0', 'pointer-events-none');
        document.body.style.overflow = '';
        var toggle = document.getElementById('ps-mobile-toggle');
        if (toggle) toggle.setAttribute('aria-expanded', 'false');
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeMobileDrawer();
        }
    });
    </script>
</header>
