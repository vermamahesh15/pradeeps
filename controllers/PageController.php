<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/ContentModel.php';
require_once __DIR__ . '/../models/Blog.php';
require_once __DIR__ . '/../models/BlogCategory.php';

class PageController
{
    private ContentModel $content;
    private Blog $blogModel;
    private BlogCategory $categoryModel;

    public function __construct(ContentModel $content, Blog $blogModel, BlogCategory $categoryModel)
    {
        $this->content = $content;
        $this->blogModel = $blogModel;
        $this->categoryModel = $categoryModel;
    }

    public function render(string $view, array $data = []): void
    {
        if ($view === '404' && http_response_code() === 200) {
            http_response_code(404);
        }
        $title = $data['title'] ?? app_config('name');
        $viewFile = __DIR__ . '/../views/pages/' . $view . '.php';

        if (!file_exists($viewFile)) {
            if (http_response_code() === 200) {
                http_response_code(404);
            }
            $viewFile = __DIR__ . '/../views/pages/404.php';
            $title = 'Page Not Found';
        }

        if (!isset($data['settings'])) {
            $data['settings'] = $this->content->getSettings();
        }

        if (!isset($data['shared'])) {
            $data['shared'] = [
                'campaigns' => $this->content->all('campaigns'),
                'events' => $this->content->all('events'),
                'blogs' => $this->blogModel->allPublished(4),
                'gallery' => $this->content->allGallery(12),
                'newspaper_cuttings' => $this->content->allNewspaperCuttings(12),
                'timeline' => $this->content->getTimeline(),
            ];
        }

        extract($data);
        require __DIR__ . '/../views/layouts/main.php';
    }

    public function renderAmp(string $view, array $data = []): void
    {
        if ($view === '404') {
            http_response_code(404);
        }
        $title = $data['title'] ?? app_config('name');
        $viewFile = __DIR__ . '/../views/pages/' . $view . '.php';

        if (!file_exists($viewFile)) {
            $viewFile = __DIR__ . '/../views/pages/amp-page.php';
        }

        if (!isset($data['settings'])) {
            $data['settings'] = $this->content->getSettings();
        }

        extract($data);
        require __DIR__ . '/../views/layouts/amp.php';
    }

    public function home(): void
    {
        $this->render('home', [
            'title' => ps_text('मुख्य पृष्ठ', 'Home'),
            'page' => [
                'campaigns' => $this->content->all('campaigns'),
                'events' => $this->content->all('events'),
                'blogs' => $this->blogModel->allPublished(4),
                'gallery' => $this->content->allGallery(100),
                'newspaper_cuttings' => $this->content->allNewspaperCuttings(100),
                'timeline' => $this->content->getTimeline(),
            ],
        ]);
    }

    public function page(string $slug): void
    {
        // Ensure the slug is cleaned up for matching
        $slug = rtrim($slug, '/') ?: '/';

        $map = [
            '/about' => ['view' => 'about', 'title' => ps_text('परिचय', 'About Us')],
            '/campaigns' => ['view' => 'causes', 'title' => ps_text('प्रमुख अभियान', 'Campaigns'), 'items' => $this->content->all('campaigns')],
            '/events' => ['view' => 'events', 'title' => ps_text('कार्यक्रम', 'Events'), 'items' => $this->content->all('events')],
            '/portfolio' => ['view' => 'portfolio', 'title' => ps_text('छायाचित्र दीर्घा', 'Gallery'), 'items' => $this->content->allGallery(100), 'stickers' => $this->content->allGreenGangStickers(100)],
            '/media' => ['view' => 'media', 'title' => ps_text('प्रेस व कतरनें', 'Media Coverage'), 'items' => $this->content->allNewspaperCuttings(100)],
            '/awards' => ['view' => 'awards', 'title' => ps_text('सम्मान व पुरस्कार', 'Awards & Achievements'), 'items' => $this->content->getTimeline()],
            '/contact' => ['view' => 'contact', 'title' => ps_text('संपर्क', 'Contact')],
            '/volunteer' => ['view' => 'volunteer', 'title' => ps_text('स्वयंसेवक पंजीकरण', 'Volunteer Registration'), 'states' => $this->content->getStates()],
            '/donation' => ['view' => 'donate-now', 'title' => ps_text('सहयोग करें', 'Donate Now'), 'donation_settings' => $this->content->getDonationSettings()],
            '/uplabdhya' => ['view' => 'uplabdhya', 'title' => ps_text('जीवनांकिक — उपलब्धियाँ एवं जीवन-वृत्त', 'Jeevankik — Achievements')],
            '/uplabdhiya' => ['view' => 'uplabdhya', 'title' => ps_text('जीवनांकिक — उपलब्धियाँ एवं जीवन-वृत्त', 'Jeevankik — Achievements')],
        ];

        if ($slug === '/about') {
            $this->render('about', [
                'title' => ps_text('परिचय', 'About Us'),
                'timeline' => $this->content->getTimeline(),
                'personalPhotos' => $this->content->getPublishedPersonalPhotos()
            ]);
            return;
        }

        if ($slug === '/acharyakul') {
            $this->render('acharyakul', [
                'title' => ps_text('आचार्यकुल का मोनोग्राम और वैचारिकी', 'Acharyakul Monogram and Philosophy'),
                'metaDescription' => 'डॉ. प्रदीप सारंग द्वारा आचार्यकुल, संत विनोबा भावे के विचार और आचार्यकुल के मोनोग्राम की वैचारिकी पर लेख।',
                'canonicalUrl' => base_url('/acharyakul'),
            ]);
            return;
        }

        if ($slug === '/videos' || $slug === '/video-gallery' || $slug === '/youtube-videos') {
            require_once __DIR__ . '/../models/VideoModel.php';
            $videoModel = new VideoModel();
            $category = trim($_GET['category'] ?? '');
            $search = trim($_GET['q'] ?? '');
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = 12;
            $offset = ($page - 1) * $limit;

            $videos = $videoModel->allActive($limit, $offset, $category, $search);
            $totalVideos = $videoModel->getTotalActiveCount($category, $search);
            $totalPages = max(1, (int)ceil($totalVideos / $limit));

            $this->render('videos', [
                'title' => ps_text('वीडियो दीर्घा', 'Video Gallery'),
                'videos' => $videos,
                'selectedCategory' => $category ?: 'all',
                'searchQuery' => $search,
                'currentPage' => $page,
                'totalPages' => $totalPages,
                'totalVideos' => $totalVideos,
                'limit' => $limit,
            ]);
            return;
        }

        if ($slug === '/blog' || $slug === '/blog-and-thoughts') {
            $items = array_values(array_filter(
                $this->blogModel->allPublished(500),
                static fn (array $item): bool => empty($item['is_doha_book'])
            ));

            $this->render('blog', [
                'title' => ps_text('साहित्य व विचार', 'Blog'),
                'items' => $items,
                'categories' => $this->categoryModel->all(),
            ]);
            return;
        }

        if ($slug === '/donation' || $slug === '/donate' || $slug === '/donate-now') {
            $this->render('donate-now', [
                'title' => ps_text('सहयोग करें', 'Donate Now'),
                'donation_settings' => $this->content->getDonationSettings()
            ]);
            return;
        }

        if ($slug === '/seminar-registration' || $slug === '/online-seminar' || $slug === '/seminar') {
            $seminarSuccess = $_SESSION['_seminar_success_popup'] ?? null;
            unset($_SESSION['_seminar_success_popup']);
            $seminarId = filter_input(INPUT_GET, 'seminar_id', FILTER_VALIDATE_INT) ?: null;
            $this->render('seminar-registration', [
                'title' => ps_text('ऑनलाइन संगोष्ठी पंजीकरण', 'Online Seminar Registration'),
                'seminar' => $this->content->getPublicSeminar($seminarId),
                'seminars' => $this->content->allSeminars(true),
                'donation_settings' => $this->content->getDonationSettings(),
                'seminarSuccess' => $seminarSuccess,
            ]);
            return;
        }

        if ($slug === '/journey' || $slug === '/timeline') {
            $this->render('journey', [
                'title' => ps_text('सेवा यात्रा', 'Service Journey'),
                'timeline' => $this->content->getTimeline()
            ]);
            return;
        }

        if ($slug === '/impact') {
            $this->render('impact', [
                'title' => ps_text('जनप्रभाव', 'Community Impact'),
                'campaigns' => $this->content->all('campaigns')
            ]);
            return;
        }

        if ($slug === '/green-gang' || $slug === '/greengang') {
            $this->render('green-gang', [
                'title' => ps_text('ग्रीन गैंग — जानकारी, नियम व निर्देश', 'Green Gang Movement'),
                'campaigns' => $this->content->all('campaigns'),
                'stickers' => array_slice($this->content->allGreenGangStickers(), 0, 4)
            ]);
            return;
        }

        if ($slug === '/green-gang-stickers' || $slug === '/green-gang/stickers' || $slug === '/stickers') {
            $search = trim($_GET['q'] ?? '');
            $stickers = $this->content->allGreenGangStickers(500);
            if (!empty($search)) {
                $stickers = array_filter($stickers, function($s) use ($search) {
                    $t = ($s['title'] ?? '') . ' ' . ($s['tagline'] ?? '');
                    return mb_stripos($t, $search) !== false;
                });
            }
            $this->render('green-gang-stickers', [
                'title' => ps_text('ग्रीन गैंग स्टिकर्स व स्लोगन पोस्टर दीर्घा', 'Green Gang Stickers & Posters Gallery'),
                'stickers' => array_values($stickers),
                'searchQuery' => $search
            ]);
            return;
        }

        if ($slug === '/sardar-patel-ekta' || $slug === '/sardar-patel' || $slug === '/sardar-patel-samajotthan-trust' || $slug === '/campaigns/sardar-patel-ekta' || $slug === '/campaigns/sardar-patel') {
            $this->render('sardar-patel-ekta', [
                'title' => ps_text('सरदार पटेल अभियान — सरदार पटेल समाजोत्थान ट्रस्ट', 'Sardar Patel Movement — Samajotthan Trust'),
                'campaigns' => $this->content->all('campaigns')
            ]);
            return;
        }

        if ($slug === '/aankhein-foundation' || $slug === '/aankhen-foundation' || $slug === '/campaigns/aankhein-foundation' || $slug === '/campaigns/aankhen-foundation') {
            $this->render('aankhein-foundation', [
                'title' => ps_text('आँखें फाउंडेशन — "जल और जंगल" संरक्षण, बाराबंकी नदी पुनरुद्धार एवं ग्रीन गैंग', 'Aankhein Foundation — River Conservation, Jamuriya Revival & Green Gang'),
                'campaigns' => $this->content->all('campaigns')
            ]);
            return;
        }

        if ($slug === '/gauraiya-bachao-abhiyan' || $slug === '/gauraiya-bachao' || $slug === '/campaigns/gauraiya-bachao-abhiyan' || $slug === '/campaigns/gauraiya-bachao' || $slug === '/sparrow-conservation') {
            $this->render('gauraiya-bachao-abhiyan', [
                'title' => ps_text('गौरैया बचाओ अभियान (परिंदा संरक्षण) — "छत पर और आँगन में आओ सहेजें गौरैया"', 'Save Sparrows Campaign (Bird Conservation) — Protect Sparrows')
            ]);
            return;
        }

        if ($slug === '/salahkaar' || $slug === '/counsellor' || $slug === '/counsellor-guidance') {
            $seminarSuccess = $_SESSION['_seminar_success_popup'] ?? null;
            unset($_SESSION['_seminar_success_popup']);
            $seminarId = filter_input(INPUT_GET, 'seminar_id', FILTER_VALIDATE_INT) ?: null;
            $this->render('salahkaar', [
                'title' => ps_text('सलाहकार', 'Counsellor & Guidance'),
                'seminar' => $this->content->getPublicSeminar($seminarId),
                'seminars' => $this->content->allSeminars(true),
                'donation_settings' => $this->content->getDonationSettings(),
                'seminarSuccess' => $seminarSuccess,
            ]);
            return;
        }

        if ($slug === '/uplabdhya' || $slug === '/uplabdhiya' || $slug === '/jeevankik' || $slug === '/jivnankik') {
            $this->render('uplabdhya', [
                'title' => ps_text('जीवनांकिक — उपलब्धियाँ एवं जीवन-वृत्त', 'Jeevankik — Achievements & Biographical Record'),
            ]);
            return;
        }

        if ($slug === '/authors' || $slug === '/writers' || $slug === '/team') {
            require_once __DIR__ . '/../models/UserModel.php';
            $userModel = new UserModel();
            $roleFilter = trim($_GET['role'] ?? 'all');
            $search = trim($_GET['q'] ?? '');
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = 6;
            $offset = ($page - 1) * $limit;

            $authors = $userModel->getPublicAuthors($roleFilter, $limit, $offset, $search);
            $totalAuthors = $userModel->getTotalPublicAuthorsCount($roleFilter, $search);
            $totalPages = max(1, (int)ceil($totalAuthors / $limit));

            $this->render('authors', [
                'title' => 'Authors & Thought Leaders (हमारे लेखक व विचारक)',
                'authors' => $authors,
                'currentRole' => $roleFilter,
                'searchQuery' => $search,
                'currentPage' => $page,
                'totalPages' => $totalPages,
                'totalAuthors' => $totalAuthors,
                'limit' => $limit,
            ]);
            return;
        }

        if ($slug === '/cookie-policy' || $slug === '/cookies') {
            $this->render('cookie-policy', [
                'title' => 'कुकी नीति (Cookie Policy)'
            ]);
            return;
        }

        if ($slug === '/disclaimer') {
            $this->render('disclaimer', [
                'title' => 'अस्वीकरण (Disclaimer)'
            ]);
            return;
        }

        if ($slug === '/editorial-policy') {
            $this->render('editorial-policy', [
                'title' => 'संपादकीय नीति (Editorial Policy)'
            ]);
            return;
        }

        if ($slug === '/author-guidelines') {
            $this->render('author-guidelines', [
                'title' => 'लेखक दिशा-निर्देश (Author Guidelines)'
            ]);
            return;
        }

        if ($slug === '/privacy-policy' || $slug === '/privacy') {
            $this->render('privacy-policy', [
                'title' => 'गोपनीयता नीति (Privacy Policy)'
            ]);
            return;
        }

        if ($slug === '/terms-and-conditions' || $slug === '/terms' || $slug === '/terms-of-service') {
            $this->render('terms-and-conditions', [
                'title' => 'नियम एवं शर्तें (Terms & Conditions)'
            ]);
            return;
        }

        $config = $map[$slug] ?? null;
        if ($config === null) {
            // Check database for dynamic pages
            $dbSlug = ltrim($slug, '/');
            $page = $this->content->findPageBySlug($dbSlug);
            
            if ($page) {
                $this->render('page-template', [
                    'title' => $page['title'],
                    'page' => $page
                ]);
                return;
            }
            $this->render('404');
            return;
        }

        $this->render($config['view'], $config);
    }

    public function blogDetail(string $slug): void
    {
        $slugClean = trim(strtolower($slug));
        $post = $this->blogModel->findBySlug($slugClean, true);
        if ($post === null) {
            $aliasMap = ['sughari' => 'sughagri', 'jharihakh' => 'jharihakh'];
            $targetSlug = $aliasMap[$slugClean] ?? '';
            if ($targetSlug !== '') $post = $this->blogModel->findBySlug($targetSlug, true);
        }

        // Keep demo mode working while production requests load only the requested body.
        if ($post === null) {
            foreach ($this->blogModel->allPublished(500) as $demoPost) {
                if (strtolower(trim($demoPost['slug'] ?? '')) === $slugClean) {
                    $post = $demoPost;
                    $post['reading_time'] = $this->blogModel->calculateReadingTime((string)($post['content'] ?? ''));
                    break;
                }
            }
        }
        if ($post === null) {
            $this->render('404');
            return;
        }

        if (!empty($post['is_doha_book'])) {
            $this->render('book-detail', [
                'title' => $post['title'],
                'post' => $post,
                'canonicalUrl' => base_url('/blog/' . ($post['slug'] ?? $slugClean)),
            ]);
            return;
        }

        $allArticles = array_values(array_filter(
            $this->blogModel->publishedNavigation(),
            static fn (array $article): bool => empty($article['is_doha_book'])
        ));
        $currentIndex = -1;
        foreach ($allArticles as $idx => $article) {
            if (strtolower(trim($article['slug'] ?? '')) === strtolower(trim($post['slug'] ?? ''))) {
                $currentIndex = $idx;
                break;
            }
        }
        if ($currentIndex === -1) {
            array_unshift($allArticles, array_intersect_key($post, array_flip(['id', 'title', 'slug', 'excerpt', 'author', 'author_name', 'category_id', 'category_name', 'featured_image', 'banner_image', 'published_at'])));
            $currentIndex = 0;
        }
        $totalArticles = count($allArticles);
        $prevArticle = $currentIndex > 0 ? $allArticles[$currentIndex - 1] : null;
        $nextArticle = $currentIndex < $totalArticles - 1 ? $allArticles[$currentIndex + 1] : null;

        $related = array_values(array_filter($allArticles, fn ($blog) => ($blog['slug'] ?? '') !== ($post['slug'] ?? '')));

        $this->render('blog-detail', [
            'title' => $post['title'],
            'post' => $post,
            'allArticles' => $allArticles,
            'currentIndex' => $currentIndex,
            'totalArticles' => $totalArticles,
            'prevArticle' => $prevArticle,
            'nextArticle' => $nextArticle,
            'related' => array_slice($related, 0, 3),
            'canonicalUrl' => base_url('/blog/' . ($post['slug'] ?? $slugClean)),
        ]);
    }

    public function books(): void
    {
        $books = array_values(array_filter(
            $this->blogModel->publishedNavigation(),
            static fn (array $article): bool => !empty($article['is_doha_book'])
        ));
        $this->render('books', [
            'title' => ps_text('अवधी पुस्तकें', 'Awadhi Books'),
            'books' => $books,
            'canonicalUrl' => base_url('/books'),
        ]);
    }

    public function ampBlogDetail(string $slug): void
    {
        $slugClean = trim(strtolower($slug));
        $post = $this->blogModel->findBySlug($slugClean, true);
        if ($post === null) {
            $aliasMap = ['sughari' => 'sughagri', 'jharihakh' => 'jharihakh'];
            $targetSlug = $aliasMap[$slugClean] ?? '';
            if ($targetSlug !== '') $post = $this->blogModel->findBySlug($targetSlug, true);
        }
        if ($post === null) {
            foreach ($this->blogModel->allPublished(500) as $demoPost) {
                if (strtolower(trim($demoPost['slug'] ?? '')) === $slugClean) {
                    $post = $demoPost;
                    $post['reading_time'] = $this->blogModel->calculateReadingTime((string)($post['content'] ?? ''));
                    break;
                }
            }
        }
        if ($post === null) {
            $this->renderAmp('amp-page', ['title' => 'Article Not Found', 'canonicalUrl' => base_url('/blog/' . $slug)]);
            return;
        }

        $allArticles = $this->blogModel->publishedNavigation();
        $related = array_values(array_filter($allArticles, fn ($blog) => ($blog['slug'] ?? '') !== ($post['slug'] ?? '')));

        $this->renderAmp('amp-blog-detail', [
            'title' => $post['title'],
            'post' => $post,
            'canonicalUrl' => base_url('/blog/' . $post['slug']),
            'related' => array_slice($related, 0, 3),
        ]);
    }

    public function ampPage(string $slug): void
    {
        $cleanSlug = '/' . trim(preg_replace('#(^/amp/|/amp$)#i', '', '/' . ltrim($slug, '/')), '/');
        $canonical = base_url($cleanSlug);

        // 1. About
        if ($cleanSlug === '/about' || $cleanSlug === '/parichay') {
            $this->renderAmp('amp-page', [
                'title' => 'परिचय (About Pradeep Sarang)',
                'subtitle' => 'पर्यावरणविद् • लोकसेवक • अवधी साहित्यकार',
                'canonicalUrl' => $canonical,
                'content' => '
                    <p>डॉ. प्रदीप सारंग उत्तर प्रदेश के एक प्रतिष्ठित पर्यावरणविद्, सामाजिक कार्यकर्ता एवं अवधी भाषा व संस्कृति के समर्पित साधक हैं। इन्होंने प्रकृति संरक्षण, ग्रामीण सशक्तिकरण और अवधी साहित्य के पुनरुद्धार में अपना जीवन समर्पित किया है।</p>
                    <h2>हरियाली और पर्यावरण संरक्षण</h2>
                    <p>\'ग्रीन गैंग\' एवं \'ग्रीन मॉर्निंग\' अभियानों के माध्यम से 50,000 से अधिक फलदार व छायादार वृक्षों का रोपण तथा जन-जागरूकता कार्यक्रमों का संचालन किया गया है।</p>
                    <h2>अवधी साहित्य एवं सांस्कृतिक अवदान</h2>
                    <p>अवधी लोकभाषा, लोकगीतों, मुहावरों और ग्रामीण जनजीवन की अमूल्य स्मृतियों को लिपिबद्ध कर आधुनिक पीढ़ी तक पहुँचाने का अविस्मरणीय कार्य कर रहे हैं। \'झरिहख\' और \'सुघरी\' जैसी भावपूर्ण रचनाएं साहित्य जगत में विशेष स्थान रखती हैं।</p>
                ',
                'items' => [
                    [
                        'title' => '50,000+ वृक्षारोपण अभियान',
                        'description' => 'ग्रामीण क्षेत्रों एवं विद्यालयों में छायादार व फलदार पौधों का रोपण व संरक्षण।',
                        'image' => 'assets/images/about/photo-1.jpg',
                    ],
                    [
                        'title' => 'अवधी भाषा व साहित्य सेवा',
                        'description' => 'विलुप्त होते अवधी शब्दों, लोककथाओं और ग्रामीण संवेदनाओं का प्रामाणिक दस्तावेजीकरण।',
                        'image' => 'assets/images/about/photo-2.jpg',
                    ]
                ]
            ]);
            return;
        }

        // 2. Campaigns
        if ($cleanSlug === '/campaigns' || $cleanSlug === '/causes') {
            $campaigns = $this->content->all('campaigns');
            $items = array_map(function ($c) {
                return [
                    'title' => $c['title'] ?? '',
                    'description' => $c['short_description'] ?? $c['description'] ?? '',
                    'image' => $c['banner_image'] ?? $c['image'] ?? '',
                    'url' => base_url('/campaigns/' . ($c['slug'] ?? '') . '/amp'),
                ];
            }, $campaigns);

            $this->renderAmp('amp-page', [
                'title' => 'प्रमुख जन-अभियान (Key Campaigns)',
                'subtitle' => 'प्रकृति संरक्षण, सामाजिक सुधार एवं जनचेतना की मुहिम',
                'canonicalUrl' => $canonical,
                'content' => '<p>डॉ. प्रदीप सारंग के नेतृत्व में समाज के सर्वांगीण विकास, प्रकृति संतुलन और मानवीय संवेदनाओं के विस्तार हेतु चलाए जा रहे प्रमुख अभियान:</p>',
                'items' => $items,
            ]);
            return;
        }

        // 3. Green Gang
        if ($cleanSlug === '/green-gang' || $cleanSlug === '/greengang') {
            $campaigns = $this->content->all('campaigns');
            $this->renderAmp('amp-page', [
                'title' => 'ग्रीन गैंग आंदोलन (Green Gang Movement)',
                'subtitle' => 'हरियाली, प्रकृति प्रेम और जन-भागीदारी का महा-अभियान',
                'canonicalUrl' => $canonical,
                'content' => '
                    <p><strong>ग्रीन गैंग</strong> समाज के उत्साही युवाओं, महिलाओं और नागरिकों का एक संगठित स्वयंसेवी समूह है, जिसका मुख्य उद्देश्य पर्यावरण की रक्षा, सघन पौधरोपण और प्रकृति संवर्धन है।</p>
                    <h2>मुख्य उपलब्धियां एवं उद्देश्य:</h2>
                    <p>• <strong>50,000+ वृक्षारोपण:</strong> सड़क किनारों, विद्यालयों, ग्राम पंचायतों एवं सार्वजनिक स्थलों पर बड़े पैमाने पर पौधरोपण व संरक्षण।</p>
                    <p>• <strong>ग्रीन मॉर्निंग मुहिम:</strong> प्रातःकालीन भ्रमण के साथ पर्यावरण संरक्षण, स्वच्छता और स्वास्थ्य जागरूकता का संदेश।</p>
                    <p>• <strong>जल संरक्षण एवं प्लास्टिक मुक्ति:</strong> स्थानीय स्तर पर जल स्रोतों की स्वच्छता और एकल-उपयोग प्लास्टिक पर रोकथाम हेतु जनजागरण।</p>
                    <p>यदि आप भी इस हरित क्रांति का हिस्सा बनना चाहते हैं, तो स्वयंसेवक के रूप में हमसे जुड़ें।</p>
                ',
                'items' => array_map(function ($c) {
                    return [
                        'title' => $c['title'] ?? '',
                        'description' => $c['short_description'] ?? $c['description'] ?? '',
                        'image' => $c['banner_image'] ?? $c['image'] ?? '',
                        'url' => base_url('/campaigns/' . ($c['slug'] ?? '') . '/amp'),
                    ];
                }, $campaigns),
            ]);
            return;
        }

        // 3.1 Sardar Patel Campaign AMP
        if ($cleanSlug === '/sardar-patel-ekta' || $cleanSlug === '/campaigns/sardar-patel-ekta' || $cleanSlug === '/sardar-patel' || $cleanSlug === '/campaigns/sardar-patel') {
            $this->renderAmp('amp-page', [
                'title' => 'सरदार पटेल अभियान — सरदार पटेल समाजोत्थान ट्रस्ट',
                'subtitle' => 'राष्ट्रीय एकता, अखंडता, 12 मूल उद्देश्य एवं समाजोत्थान संकल्प',
                'canonicalUrl' => $canonical,
                'content' => '
                    <p><strong>सरदार पटेल समाजोत्थान ट्रस्ट</strong> द्वारा संचालित यह अभियान अखण्ड भारत के निर्माता, भारत रत्न लौह पुरुष सरदार वल्लभभाई पटेल के सिद्धांतों, राष्ट्रभक्ति, सामाजिक समरसता एवं समाजोत्थान को समर्पित है।</p>
                    <h2>ट्रस्ट का पावन संकल्प</h2>
                    <p><em>"हमें गर्व है कि हम, अखण्ड भारत के निर्माता भारत रत्न लौह पुरुष सरदार वल्लभ भाई पटेल के अनुयायी हैं, हम भारत की एकता अखण्डता के लिए वह सब करेंगे जो संविधान सम्मत है। जय हिंद, जय पटेल।"</em></p>
                    <h2>प्रमुख उद्देश्य एवं वैचारिकी:</h2>
                    <p>• <strong>31 अक्टूबर दीपोत्सव:</strong> घर-घर पूड़ी पकवान बनवाएं, शाम को कम से कम "पाँच-दीप" जलाकर दीपोत्सव मनाएं व पटेल जी के जीवन संस्मरणों पर चर्चा करें।</p>
                    <p>• <strong>20-दिवसीय चेतना रथ:</strong> उत्तर प्रदेश के बाराबंकी सहित विभिन्न अंचलों में प्रतिवर्ष अनवरत संचालित पटेल चेतना रथ एवं विश्व की प्रथम सामूहिक पटेल आरती।</p>
                    <p>• <strong>12 आधारभूत उद्देश्य:</strong> शिक्षा, संस्कार, तर्कशीलता, अंधविश्वास मुक्ति, वैज्ञानिक दृष्टिकोण, अशक्त-असहाय जनों की सेवा तथा समाज का सर्वांगीण उन्नयन।</p>
                    <p>• <strong>पूर्णतया अराजनैतिक:</strong> संगठन केवल पटेल अनुयायियों व भावी पीढ़ी के उत्थान तथा राष्ट्रीय एकता के लिए समर्पित है।</p>
                ',
                'items' => [
                    [
                        'title' => '31 अक्टूबर पंच-दीप दीपोत्सव',
                        'description' => 'सरदार पटेल जयंती पर घर-घर कम से कम 5 दीप प्रज्वलन, पुष्पांजलि व संस्मरण गोष्ठी।',
                        'image' => 'assets/images/sardar_patel.webp',
                    ],
                    [
                        'title' => '20-दिवसीय पटेल चेतना रथ व आरती',
                        'description' => 'महामानव रूप में विश्व की प्रथम श्री पटेल आरती एवं जन-चेतना रथ यात्रा।',
                        'image' => 'assets/images/sardarpatel.webp',
                    ]
                ]
            ]);
            return;
        }

        // 3.2 Aankhen Foundation Campaign AMP
        if ($cleanSlug === '/aankhein-foundation' || $cleanSlug === '/campaigns/aankhein-foundation' || $cleanSlug === '/aankhen-foundation' || $cleanSlug === '/campaigns/aankhen-foundation') {
            $this->renderAmp('amp-page', [
                'title' => 'आँखें फाउंडेशन — "जल और जंगल" संरक्षण, बाराबंकी नदी पुनरुद्धार एवं ग्रीन गैंग',
                'subtitle' => 'पंजीकरण संख्या BAB/02650/2018-19 • गोमती, घाघरा, रेठ, कल्याणी व जमुरिया नाला (जम्बू-नद) पुनरुद्धार',
                'canonicalUrl' => $canonical,
                'content' => '
                    <p><strong>आँखें फाउंडेशन</strong> (पंजीकरण संख्या BAB/02650/2018-19) सोसायटी रजिस्ट्रेशन एक्ट 1860 के अंतर्गत उपनिबंधक अयोध्या मंडल से पंजीकृत है। संस्था गठन वर्ष 2010 (पूर्व नाम आँखें इंडिया) से अनवरत पर्यावरण व नदी संरक्षण में समर्पित है।</p>
                    <h2>पंजीकृत कार्यालय एवं विवरण</h2>
                    <p>• <strong>पंजीकृत कार्यालय:</strong> ग्राम व पोस्ट पाटमऊ, तहसील- नवाबगंज, जिला- बाराबंकी (उ.प्र.)</p>
                    <p>• <strong>प्रधान-कार्यालय:</strong> ग्रीन गैंग रोड, हजाराबाग, बाराबंकी। उत्तर प्रदेश, भारत।</p>
                    <p>• <strong>संस्थापक:</strong> डॉ. प्रदीप सारंग (मो. 9919007190)</p>
                    <h2>बाराबंकी की 4 नदियाँ एवं जमुरिया (जम्बू-नद) पुनरुद्धार</h2>
                    <p>बाराबंकी की 4 प्रमुख नदियाँ— गोमती व घाघरा (गंगा की सहायक नदियाँ) तथा रेठ व कल्याणी (गंगा की उप-नदियाँ)। साथ ही बाराबंकी के प्राचीन जम्बू-नद (जमुरिया नाला) का जिला प्रशासन व नगर पालिका परिषद के सहयोग से ऐतिहासिक पुनरुद्धार कराया गया, जो वर्तमान में पुनः नदी स्वरूप में है।</p>
                    <h2>ग्रीन गैंग व "ग्रीन मॉर्निंग" क्रांति</h2>
                    <p>5 जून 2019 विश्व पर्यावरण दिवस को शहीद उद्यान पार्क बाराबंकी में ग्रीन गैंग/पर्यावरण सेना का गठन हुआ। Good Morning के स्थान पर "ग्रीन मॉर्निंग" बोलकर दिल-दिमाग में हरियाली के प्रति प्रेम (Greenery Liking) का संचार करने की विश्वस्तरीय पहल की गई।</p>
                    <h2>स्वागत में माला-फूल नहीं, गमला व पौध</h2>
                    <p>आयोजनों में स्वागत में माला-फूल के स्थान पर गमला व पौध भेंट करने की स्वस्थ परम्परा स्थापित की गई तथा वर्ष 2011 से बेजुबान पक्षियों के लिए छतों पर मिट्टी के सकोरों में दाना-पानी रखने का अभियान निरंतर संचालित है।</p>
                ',
                'items' => [
                    [
                        'title' => 'बाराबंकी नदी पुनरुद्धार व 4 नदियाँ',
                        'description' => 'गोमती, घाघरा, रेठ व कल्याणी नदी संरक्षण एवं जमुरिया नाला पुनरुद्धार।',
                        'image' => 'assets/images/hariyali_abhiyan.webp',
                    ],
                    [
                        'title' => 'ग्रीन गैंग व "ग्रीन मॉर्निंग" क्रांति',
                        'description' => 'शहीद उद्यान पार्क में गठित पर्यावरण सेना एवं ग्रीन अभिवादन संस्कृति।',
                        'image' => 'assets/images/slider_final_1.webp',
                    ]
                ]
            ]);
            return;
        }

        // 4. Events
        if ($cleanSlug === '/events') {
            $events = $this->content->all('events');
            $items = array_map(function ($ev) {
                return [
                    'title' => $ev['title'] ?? '',
                    'date' => !empty($ev['event_date']) ? 'आयोजन तिथि: ' . date('d M Y', strtotime($ev['event_date'])) : '',
                    'description' => $ev['short_description'] ?? $ev['description'] ?? '',
                    'image' => $ev['banner_image'] ?? $ev['image'] ?? '',
                    'url' => base_url('/events/' . ($ev['slug'] ?? '') . '/amp'),
                ];
            }, $events);

            $this->renderAmp('amp-page', [
                'title' => 'कार्यक्रम व गतिविधियाँ (Events & Activities)',
                'subtitle' => 'जनसंपर्क, पर्यावरण संगोष्ठी एवं सामाजिक सम्मेलन',
                'canonicalUrl' => $canonical,
                'content' => '<p>पर्यावरण संरक्षण, अवधी विचार गोष्ठियों और सामाजिक कल्याण से जुड़े सार्वजनिक आयोजनों की सूची:</p>',
                'items' => $items,
            ]);
            return;
        }

        // 5. Blog / Thoughts
        if ($cleanSlug === '/blog' || $cleanSlug === '/blog-and-thoughts') {
            $blogs = array_values(array_filter(
                $this->blogModel->allPublished(500),
                static fn (array $item): bool => empty($item['is_doha_book'])
            ));
            $blogs = array_slice($blogs, 0, 25);
            $items = array_map(function ($b) {
                return [
                    'title' => $b['title'] ?? '',
                    'date' => 'लेखक: ' . ($b['author'] ?: 'डॉ. प्रदीप सारंग') . ' • ' . (!empty($b['published_at']) ? date('d M Y', strtotime($b['published_at'])) : ''),
                    'description' => $b['excerpt'] ?: ps_excerpt($b['content'] ?? '', 140),
                    'image' => $b['featured_image'] ?? $b['banner_image'] ?? $b['image'] ?? '',
                    'url' => base_url('/blog/' . ($b['slug'] ?? '') . '/amp'),
                ];
            }, $blogs);

            $this->renderAmp('amp-page', [
                'title' => 'साहित्य व विचार (Literature & Thoughts)',
                'subtitle' => 'अवधी रचनाएं, पर्यावरण विचार एवं सामाजिक दृष्टिकोण',
                'canonicalUrl' => $canonical,
                'content' => '<p>डॉ. प्रदीप सारंग एवं अन्य प्रबुद्ध विचारकों द्वारा लिखित उत्कृष्ट आलेख, संस्मरण और विचार:</p>',
                'items' => $items,
            ]);
            return;
        }

        // 6. Contact
        if ($cleanSlug === '/contact') {
            $this->renderAmp('amp-page', [
                'title' => 'संपर्क करें (Contact Pradeep Sarang)',
                'subtitle' => 'कार्यालय, संवाद एवं स्वयंसेवक सहयोग',
                'canonicalUrl' => $canonical,
                'content' => '
                    <p>पर्यावरण संरक्षण मुहिम, अवधी साहित्य परिचर्चा अथवा सामाजिक कार्यों में सहभागिता के लिए संपर्क करें:</p>
                    <h2>कार्यालय पता (Office Address):</h2>
                    <p>ग्राम कमरावां, जिला बाराबंकी, उत्तर प्रदेश, भारत</p>
                    <h2>फोन व संवाद (Phone & Inquiries):</h2>
                    <p><a href="tel:+919919007190" style="color:var(--primary); font-weight:bold;">+91 9919007190</a></p>
                    <h2>ईमेल (Email):</h2>
                    <p><a href="mailto:contact@pradeepsarang.in" style="color:var(--primary); font-weight:bold;">contact@pradeepsarang.in</a></p>
                    <h2>सोशल मीडिया व संदेश:</h2>
                    <p>फेसबुक, यूट्यूब एवं डिजिटल माध्यमों पर हमारे साथ जुड़ें और हरित संदेश को जन-जन तक पहुँचाएँ।</p>
                ',
            ]);
            return;
        }

        // 7. Privacy Policy
        if ($cleanSlug === '/privacy-policy' || $cleanSlug === '/privacy') {
            $this->renderAmp('amp-page', [
                'title' => 'गोपनीयता नीति (Privacy Policy)',
                'subtitle' => 'डेटा सुरक्षा एवं निजता अधिकार',
                'canonicalUrl' => $canonical,
                'content' => '
                    <p>हम आपकी निजता का पूर्ण सम्मान करते हैं। यह नीति स्पष्ट करती है कि वेबसाइट पर पाठकों, लेखकों, स्वयंसेवकों और उपयोगकर्ताओं के व्यक्तिगत विवरण का संग्रहण, उपयोग और सुरक्षा किस प्रकार की जाती है।</p>
                    <h2>1. एकत्र की जाने वाली जानकारी</h2>
                    <p>जब आप संपर्क फॉर्म या स्वयंसेवक पंजीकरण भरते हैं, तो हम आपका नाम, ईमेल, फोन नंबर और संदेश सुरक्षित रूप से प्राप्त करते हैं।</p>
                    <h2>2. सूचना का उपयोग</h2>
                    <p>आपकी जानकारी का उपयोग केवल आपके प्रश्नों के उत्तर देने, अभियानों की सूचना देने और वेबसाइट अनुभव को बेहतर बनाने हेतु किया जाता है। हम किसी भी तीसरे पक्ष को आपकी व्यक्तिगत जानकारी विक्रय नहीं करते।</p>
                    <h2>3. संपर्क सूत्र</h2>
                    <p>निजता संबंधी किसी भी प्रश्न के लिए <strong>contact@pradeepsarang.in</strong> पर संपर्क कर सकते हैं।</p>
                ',
            ]);
            return;
        }

        // 8. Terms and Conditions
        if ($cleanSlug === '/terms-and-conditions' || $cleanSlug === '/terms' || $cleanSlug === '/terms-of-service') {
            $this->renderAmp('amp-page', [
                'title' => 'नियम एवं शर्तें (Terms & Conditions)',
                'subtitle' => 'वेबसाइट उपयोग की शर्तें',
                'canonicalUrl' => $canonical,
                'content' => '
                    <p>डॉ. प्रदीप सारंग की आधिकारिक वेबसाइट का उपयोग करने पर आप इन शर्तों के प्रति अपनी सहमति व्यक्त करते हैं।</p>
                    <h2>1. बौद्धिक संपदा अधिकार</h2>
                    <p>इस वेबसाइट पर प्रकाशित समस्त सामग्री, साहित्य, आलेख, फोटोग्राफ एवं डिजाइन सुरक्षित हैं। उचित श्रेय के बिना इनका व्यावसायिक उपयोग वर्जित है।</p>
                    <h2>2. वेबसाइट का उपयोग</h2>
                    <p>उपयोगकर्ता वेबसाइट का उपयोग केवल वैध, सकारात्मक और रचनात्मक उद्देश्यों के लिए करेंगे।</p>
                ',
            ]);
            return;
        }

        // 9. Disclaimer
        if ($cleanSlug === '/disclaimer') {
            $this->renderAmp('amp-page', [
                'title' => 'अस्वीकरण (Disclaimer)',
                'subtitle' => 'सामान्य सूचना एवं विचार अभिव्यक्ति',
                'canonicalUrl' => $canonical,
                'content' => '
                    <p>इस वेबसाइट पर प्रस्तुत सभी विचार, आलेख और सूचनाएं जनकल्याण, पर्यावरण चेतना और अवधी साहित्य के संवर्धन के उद्देश्य से साझा की गई हैं।</p>
                    <p>यद्यपि समस्त जानकारी की शुद्धता बनाए रखने का पूरा प्रयास किया गया है, तथापि पाठकों से अनुरोध है कि किसी भी व्यावहारिक क्रियान्वयन से पूर्व स्वतंत्र रूप से पुष्टि कर लें।</p>
                ',
            ]);
            return;
        }

        // 10. Single Campaign detail AMP (/campaigns/{slug}/amp)
        if (preg_match('#^/campaigns/(.+)$#', $cleanSlug, $m)) {
            $cSlug = $m[1];
            $item = $this->content->findBySlug('campaigns', $cSlug);
            if ($item !== null) {
                $this->renderAmp('amp-page', [
                    'title' => $item['title'] ?? 'अभियान',
                    'subtitle' => 'जन-अभियान विवरण',
                    'canonicalUrl' => $canonical,
                    'content' => '
                        ' . (!empty($item['banner_image']) ? '<img src="' . htmlspecialchars($item['banner_image']) . '" width="800" height="450" alt="' . htmlspecialchars($item['title'] ?? '') . '">' : '') . '
                        <p>' . nl2br(htmlspecialchars($item['short_description'] ?? '')) . '</p>
                        ' . ($item['content'] ?? $item['description'] ?? '') . '
                    ',
                ]);
                return;
            }
        }

        // 11. Single Event detail AMP (/events/{slug}/amp)
        if (preg_match('#^/events/(.+)$#', $cleanSlug, $m)) {
            $eSlug = $m[1];
            $item = $this->content->findBySlug('events', $eSlug);
            if ($item !== null) {
                $this->renderAmp('amp-page', [
                    'title' => $item['title'] ?? 'कार्यक्रम',
                    'subtitle' => !empty($item['event_date']) ? 'दिनांक: ' . date('d M Y', strtotime($item['event_date'])) : '',
                    'canonicalUrl' => $canonical,
                    'content' => '
                        ' . (!empty($item['banner_image']) ? '<img src="' . htmlspecialchars($item['banner_image']) . '" width="800" height="450" alt="' . htmlspecialchars($item['title'] ?? '') . '">' : '') . '
                        <p>' . nl2br(htmlspecialchars($item['short_description'] ?? '')) . '</p>
                        ' . ($item['content'] ?? $item['description'] ?? '') . '
                    ',
                ]);
                return;
            }
        }

        // 12. Check dynamic pages in DB
        $dbSlug = ltrim($cleanSlug, '/');
        $page = $this->content->findPageBySlug($dbSlug);
        if ($page) {
            $this->renderAmp('amp-page', [
                'title' => $page['title'],
                'canonicalUrl' => $canonical,
                'content' => $page['content'] ?? '',
            ]);
            return;
        }

        // 13. Fallback: Not Found
        http_response_code(404);
        $this->renderAmp('amp-page', [
            'title' => 'Page Not Found',
            'canonicalUrl' => base_url('/'),
            'content' => '<p>' . htmlspecialchars(ps_text('यह पृष्ठ उपलब्ध नहीं है।', 'The requested page was not found.')) . '</p>',
        ]);
    }

    public function campaignDetail(string $slug): void
    {
        $slugLower = strtolower($slug);
        if ($slugLower === 'aankhein-foundation' || $slugLower === 'aankhen-foundation' || $slugLower === 'aankhe-foundation' || str_contains($slugLower, 'aankhein') || str_contains($slugLower, 'aankhen')) {
            $this->render('aankhein-foundation', [
                'title' => ps_text('आँखें फाउंडेशन — "जल और जंगल" संरक्षण, बाराबंकी नदी पुनरुद्धार एवं ग्रीन गैंग', 'Aankhein Foundation — River Conservation, Jamuriya Revival & Green Gang'),
                'campaigns' => $this->content->all('campaigns')
            ]);
            return;
        }

        if ($slugLower === 'sardar-patel-ekta' || $slugLower === 'sardar-patel' || $slugLower === 'sardar-patel-samajotthan-trust' || $slugLower === 'sardar-patel-campaign' || $slugLower === 'patel-campaign' || str_contains($slugLower, 'sardar') || str_contains($slugLower, 'patel')) {
            $this->render('sardar-patel-ekta', [
                'title' => ps_text('सरदार पटेल अभियान — सरदार पटेल समाजोत्थान ट्रस्ट', 'Sardar Patel Movement — Samajotthan Trust'),
                'campaigns' => $this->content->all('campaigns')
            ]);
            return;
        }

        if ($slugLower === 'gauraiya-bachao-abhiyan' || $slugLower === 'gauraiya-bachao' || str_contains($slugLower, 'gauraiya')) {
            $this->render('gauraiya-bachao-abhiyan', [
                'title' => ps_text('गौरैया बचाओ अभियान (परिंदा संरक्षण) — "छत पर और आँगन में आओ सहेजें गौरैया"', 'Save Sparrows Campaign (Bird Conservation) — Protect Sparrows')
            ]);
            return;
        }

        $item = $this->content->findBySlug('campaigns', $slug);
        
        $allCampaigns = $this->content->all('campaigns');

        if ($item === null && !empty($allCampaigns)) {
            foreach ($allCampaigns as $c) {
                $cSlug = strtolower($c['slug'] ?? '');
                $cTitle = strtolower($c['title'] ?? '');
                if ($cSlug === $slugLower || str_contains($cSlug, $slugLower) || str_contains($slugLower, $cSlug)) {
                    $item = $c;
                    break;
                }
            }
        }

        // Smart static lookup by keyword if not found in DB
        if ($item === null) {
            if (str_contains($slugLower, 'hariyali') || str_contains($slugLower, 'green')) {
                $item = [
                    'title' => 'हरियाली-अभियान (\'ग्रीन गैंग\' एवं \'ग्रीन मॉर्निंग\')',
                    'slug' => $slug,
                    'image' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuChrvMjaMrNe9mnv0wsNeczsA9QTsVBVexwNC6wWD2ITtZGUqAqC4rJlu14alM7uVOx3q6e6QMugj2k_SVptJFwJxqw4kgUmkZfc4oZSwOSInUiqwcST-ZVxWP0dQNinxgeGayBKo9MBnd0LReS_tvv8rW_e0uWQz8FI_1PBQ_sze_mt4-UezPUkio4HIFKvoUNP0kZ6gNLPilWihHeDYhJaX6ySBPHJHVKOu68a1dbF1aYaqyDO7Db',
                    'excerpt' => 'धरती पर हरियाली बढ़ाने तथा जन-जन की जीवनशैली में प्रकृति प्रेम को शामिल कराने के उद्देश्य से स्थापित 50,000+ वृक्षारोपण की सजीव मुहिम।',
                    'content' => '<p>5 जून 2019 से निरंतर गतिशील हरियाली अभियान के अंतर्गत जनपद बाराबंकी एवं उत्तर प्रदेश के विभिन्न अंचलों में 50,000 से अधिक बरगद, पीपल, नीम और पाकड़ के वृक्षों का रोपण किया जा चुका है। \'ग्रीन मॉर्निंग\' अभिवादन का संस्कार ग्रामीण जन-जीवन का अभिन्न अंग बन चुका है।</p><p>प्रत्येक प्रातः ग्राम चौपालों और विद्यालयों में \'गुड मॉर्निंग\' के स्थान पर \'ग्रीन मॉर्निंग\' बोलने की परंपरा ने पर्यावरण संवर्धन को दैनिक जीवन की आदत बना दिया है।</p>',
                ];
            } elseif (str_contains($slugLower, 'parinda') || str_contains($slugLower, 'bird')) {
                $item = [
                    'title' => 'परिंदा एवं वन्यजीव संरक्षण अभियान',
                    'slug' => $slug,
                    'image' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuCIdMQwsnVo2dk4ut7g6q_cAP6eTxbCJ79UEWEL6LMYJP9Bzoa711KY0DUcQDKRXxuQ_6LQhxi0vQ2STd8MG_7M8PMwLDKDbl4rkN0NWnrSqVTvaAamPZA23ot4DWOtvh7QMTvSKjQWd4KHteII-UyAePIVzkOU6Kjt18WGSoV63V45Zxnm-uJxCWTIYBFdLiZQTIIpMJ2BicU3nJOrp9TW5wTXMOaNdUj57zI1cu2Z0PJgk4oP02r7',
                    'excerpt' => 'भीषण ग्रीष्म ऋतु में बेज़ुबान पक्षियों के जीवन की रक्षा हेतु 10,000+ मिट्टी के सकोरे व दाना-पानी वितरण अभियान।',
                    'content' => '<p>भीषण ग्रीष्म ऋतु में पक्षियों के जीवन की रक्षा हेतु 10,000+ मिट्टी के सकोरे व दाना-पानी वितरण अभियान। 2016 में माननीय वन मंत्री, उ.प्र. शासन द्वारा वन्य जीव संरक्षण विशिष्ट प्रशस्ति पत्र से अलंकृत।</p><p>ग्रामीण अंचलों में छतों, आंगन और सार्वजनिक स्थानों पर पक्षी-जलपात्र स्थापित कर गौरैया एवं अन्य स्थानीय पक्षियों की प्रजातियों के संरक्षण का संकल्प लिया गया है।</p>',
                ];
            } elseif (str_contains($slugLower, 'tulsi')) {
                $item = [
                    'title' => ps_text('तुलसी जयंती व राम-संस्कृति संवर्धन अभियान', 'Tulsi Jayanti & Ram-Sanskriti Campaign'),
                    'slug' => $slug,
                    'image' => 'assets/images/slider_final_1.webp',
                    'excerpt' => 'गोस्वामी तुलसीदास जी की अमर रचनाओं, मानस मूल्यों, अवधी चौपाई गायन एवं 5,000 तुलसी पौधों के नि:शुल्क वितरण का पावन अभियान।',
                    'content' => '<p>गोस्वामी तुलसीदास जी की अमर रचनाओं, मानस मूल्यों, अवधी चौपाई गायन एवं 5,000 तुलसी पौधों के नि:शुल्क वितरण का पावन अभियान। बाराबंकी जनपद में तुलसी जयंती पर प्रतिवर्ष व्यापक स्तर पर चौपाई पाठ एवं विचार गोष्ठियों का आयोजन किया जाता है।</p>',
                ];
            } elseif (str_contains($slugLower, 'awadhi') || str_contains($slugLower, 'avadhi') || str_contains($slugLower, 'language')) {
                $item = [
                    'title' => 'अवधी भाषा, साहित्य व लोक-संस्कृति संवर्धन',
                    'slug' => $slug,
                    'image' => 'https://picsum.photos/seed/cause-two/900/700',
                    'excerpt' => 'अवधी भाषा की समृद्ध सांस्कृतिक विरासत के संरक्षण, \'झरिहख\' संस्मरण संकलन एवं अवधी लोक-साहित्य का प्रचार-प्रसार।',
                    'content' => '<p>अवधी भाषा की समृद्ध सांस्कृतिक विरासत के संरक्षण, \'झरिहख\' संस्मरण संकलन, 151 छन्दबद्ध कुंडलियों तथा कहावतों के संकलन हेतु निरंतर संचालित साहित्यिक अभियान।</p>',
                ];
            } elseif (str_contains($slugLower, 'kapda') || str_contains($slugLower, 'rural-skills')) {
                $item = [
                    'title' => 'कपड़ा बैंक (शीतकालीन वस्त्र वितरण अभियान)',
                    'slug' => $slug,
                    'image' => 'https://picsum.photos/seed/cause-three/900/700',
                    'excerpt' => 'शीत ऋतु में अत्यंत असहाय, निर्धन एवं ग्रामीण परिवारों को ऊनी वस्त्र एवं कम्बल उपलब्ध कराने की मानवीय पहल।',
                    'content' => '<p>शीत ऋतु में अत्यंत असहाय, निर्धन एवं ग्रामीण परिवारों को ऊनी वस्त्र, कम्बल एवं उपयोग योग्य वस्त्र उपलब्ध कराने हेतु संचालित लोक-सेवा अभियान।</p>',
                ];
            } elseif (str_contains($slugLower, 'sardar') || str_contains($slugLower, 'patel') || str_contains($slugLower, 'ekta')) {
                $item = [
                    'title' => 'सरदार पटेल राष्ट्रीय एकता अभियान',
                    'slug' => $slug,
                    'image' => 'assets/images/sardar_patel.webp',
                    'excerpt' => 'राष्ट्रीय एकता, सामाजिक समरसता और अखंड भारत के संदेश को जन-जन तक पहुँचाने हेतु संचालित प्राथमिक जन-अभियान।',
                    'content' => '<p>भारत के प्रथम गृहमंत्री भारत रत्न सरदार वल्लभभाई पटेल के कृतित्व एवं व्यक्तित्व से जन-जन को परिचित कराने तथा राष्ट्रीय एकता और सामाजिक समरसता के सिद्धांतों के प्रसार हेतु यह प्रमुख अभियान संचालित है। इसके माध्यम से युवाओं को राष्ट्र निर्माण, नागरिक दायित्व एवं निःस्वार्थ सेवा के प्रति निरंतर प्रेरित किया जाता है।</p><p>इसके अंतर्गत उत्तर प्रदेश के विभिन्‍न अंचलों में निरंतर राष्ट्रीय चेतना यात्राएं, युवा संवाद, गणतंत्र दिवस परेड (NSS 1987-88) के आदर्शों का संवर्धन और सर्वधर्म समरसता गोष्ठियां आयोजित की जाती हैं।</p>',
                ];
            } elseif (str_contains($slugLower, 'vinoba') || str_contains($slugLower, 'bhave') || str_contains($slugLower, 'bhoodan') || str_contains($slugLower, 'sarvodaya')) {
                $item = [
                    'title' => 'संत विनोबा भावे अभियान (भूदान, सर्वोदय व ग्राम-स्वराज)',
                    'slug' => $slug,
                    'image' => 'assets/images/sant_vinoba_bhave.webp',
                    'excerpt' => 'भारत रत्न संत विनोबा भावे के भूदान, ग्रामदान, सर्वोदय एवं "जय जगत" के मानवतावादी विचारों को जन-जन तक पहुँचाने का अभियान।',
                    'content' => '<p>महात्मा गांधी के आध्यात्मिक उत्तराधिकारी, भारत रत्न संत विनोबा भावे के भूदान, ग्रामदान, सर्वोदय एवं "जय जगत" के अमर विचारों के प्रचार-प्रसार हेतु यह अभियान संचालित है। इसके माध्यम से ग्रामीण स्वावलंबन, भूमिहीनों व किसानों के उत्थान, श्रम की गरिमा तथा अहिंसक सामाजिक क्रांति की चेतना को जन-जन में जागृत किया जाता है।</p><p>संत विनोबा भावे की ऐतिहासिक पदयात्राओं के आदर्शों पर चलते हुए समाज में समरसता, नैतिक पुनरुत्थान और आत्मनिर्भर ग्रामीण अर्थव्यवस्था (ग्राम-स्वराज) के निर्माण के लिए चौपालों और विचार-गोष्ठियों का आयोजन किया जाता है।</p>',
                ];
            } else {
                // Generic fallback matching title to requested slug
                $titleWords = array_map('ucfirst', explode('-', str_replace(['_', '/'], '-', $slug)));
                $formattedTitle = implode(' ', $titleWords);
                $item = [
                    'title' => $formattedTitle ?: 'जन-अभियान विवरण',
                    'slug' => $slug,
                    'image' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuChrvMjaMrNe9mnv0wsNeczsA9QTsVBVexwNC6wWD2ITtZGUqAqC4rJlu14alM7uVOx3q6e6QMugj2k_SVptJFwJxqw4kgUmkZfc4oZSwOSInUiqwcST-ZVxWP0dQNinxgeGayBKo9MBnd0LReS_tvv8rW_e0uWQz8FI_1PBQ_sze_mt4-UezPUkio4HIFKvoUNP0kZ6gNLPilWihHeDYhJaX6ySBPHJHVKOu68a1dbF1aYaqyDO7Db',
                    'excerpt' => 'डॉ. प्रदीप सारंग द्वारा संचालित इस जन-अभियान का मुख्य उद्देश्य ग्रामीण सशक्तिकरण, पर्यावरण संवर्धन एवं सामुदायिक कल्याण है।',
                    'content' => '<p>इस जन-अभियान के अंतर्गत अवध अंचल में निरंतर जन-जागरूकता, पौधरोपण, जल-सकोरे वितरण और सामुदायिक सहभागिता के कार्यक्रम संचालित किए जा रहे हैं।</p>',
                ];
            }
        }

        $this->render('cause-detail', [
            'title' => $item['title'] ?? 'Campaign Detail',
            'item' => $item,
            'campaigns' => $allCampaigns
        ]);
    }

    public function eventDetail(string $slug): void
    {
        $item = $this->content->findBySlug('events', $slug);
        if ($item === null) {
            $this->render('404');
            return;
        }

        $allEvents = $this->content->allEvents();
        $this->render('event-detail', [
            'title' => $item['title'],
            'item' => $item,
            'events' => $allEvents
        ]);
    }

    public function handleForms(): void
    {
        if (!is_post()) {
            return;
        }

        verify_csrf();
        if (!captcha_verify_post()) {
            flash('error', ps_text('सुरक्षा जाँच का उत्तर सही नहीं है। कृपया फिर से प्रयास करें।', 'Security check failed. Please try again.'));
            $returnPath = ($_POST['return_to'] ?? '') === 'salahkaar' ? '/salahkaar' : current_path();
            if (($_POST['form_type'] ?? '') === 'seminar_registration') {
                $returnPath .= '?seminar_id=' . max(1, (int)($_POST['seminar_id'] ?? 1)) . '#seminar-registration';
            }
            redirect($returnPath !== '' ? $returnPath : '/');
        }
        $type = $_POST['form_type'] ?? '';

        switch ($type) {
            case 'contact':
                $this->saveContact();
                break;
            case 'volunteer':
                $this->saveVolunteer();
                break;
            case 'seminar_registration':
                $this->saveSeminarRegistration();
                break;
            case 'newsletter':
                $this->saveNewsletter();
                break;
        }
    }

    private function saveContact(): void
    {
        $this->content->saveContact([
            'name' => trim($_POST['name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'subject' => trim($_POST['subject'] ?? ''),
            'message' => trim($_POST['message'] ?? ''),
            'submitted_at' => date('Y-m-d H:i:s'),
        ]);
        flash('success', 'Contact request submitted successfully.');
        redirect('/contact');
    }

    private function saveVolunteer(): void
    {
        $error = '';
        $resume = null;
        if (!empty($_FILES['resume']['name'])) {
            $resume = upload_file($_FILES['resume'], $error, 'resumes');
        }

        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            $photo = upload_file($_FILES['photo'], $error, 'volunteers');
        }

        $payment_screenshot = null;
        if (!empty($_FILES['payment_screenshot']['name'])) {
            $payment_screenshot = upload_file($_FILES['payment_screenshot'], $error, 'volunteers');
        }

        $membershipType = trim($_POST['membership_type'] ?? 'Green Volunteer');
        $isGreen = ($membershipType === 'Green Volunteer' || $membershipType === 'Membership');
        $validity = $isGreen ? 'One-time / Lifetime' : '1 Year';
        $amount = $isGreen ? 500.00 : 50.00;

        $this->content->saveVolunteer([
            'membership_type' => $membershipType,
            'validity' => $validity,
            'amount' => $amount,
            'transaction_id' => trim($_POST['transaction_id'] ?? ''),
            'payment_screenshot' => $payment_screenshot,
            'full_name' => trim($_POST['full_name'] ?? ''),
            'father_name' => trim($_POST['father_name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'gender' => $_POST['gender'] ?? 'Male',
            'dob' => $_POST['dob'] ?? null,
            'phone' => trim($_POST['phone'] ?? ''),
            'state' => trim($_POST['state'] ?? ''),
            'district' => trim($_POST['district'] ?? ''),
            'pincode' => trim($_POST['pincode'] ?? ''),
            'occupation' => trim($_POST['occupation'] ?? ''),
            'skills' => trim($_POST['skills'] ?? ''),
            'interests' => trim($_POST['interests'] ?? ''),
            'availability' => trim($_POST['availability'] ?? ''),
            'message' => trim($_POST['message'] ?? ''),
            'resume' => $resume,
            'photo' => $photo,
            'status' => 'Pending'
        ]);
        flash('success', 'पंजीकरण एवं भुगतान विवरण सफलतापूर्वक प्राप्त हुआ। सत्यापन उपरांत आपकी सदस्यता पुष्टि की जाएगी। (Application & payment submitted successfully.)');
        redirect('/volunteer');
    }

    private function saveSeminarRegistration(): void
    {
        $returnPath = ($_POST['return_to'] ?? '') === 'salahkaar' ? '/salahkaar' : '/seminar-registration';
        $seminarId = max(1, (int)($_POST['seminar_id'] ?? 1));
        $returnUrl = $returnPath . '?seminar_id=' . $seminarId . '#seminar-registration';
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $cityState = trim($_POST['city_state'] ?? '');
        $occupation = trim($_POST['occupation'] ?? '');
        $transactionId = trim($_POST['transaction_id'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($fullName === '' || $phone === '') {
            flash('error', ps_text('कृपया अपना नाम और मोबाइल नंबर अवश्य भरें।', 'Please fill in Full Name and Mobile Number.'));
            redirect($returnUrl);
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            flash('error', ps_text('कृपया एक मान्य ईमेल पता दर्ज करें।', 'Please enter a valid email address.'));
            redirect($returnUrl);
        }

        $seminar = $this->content->getSeminarById($seminarId);
        if (!$seminar || (int)($seminar['is_active'] ?? 0) !== 1) {
            flash('error', ps_text('यह संगोष्ठी पंजीकरण के लिए उपलब्ध नहीं है।', 'This seminar is not open for registration.'));
            redirect($returnUrl);
        }
        $amount = (float)($seminar['fee_amount'] ?? 0);
        $isPaid = $amount > 0;

        $paymentScreenshot = null;
        if ($isPaid) {
            if ($transactionId === '') {
                flash('error', ps_text('कृपया नाम, मोबाइल नंबर और UTR / ट्रांजेक्शन नंबर अवश्य भरें।', 'Please fill in Full Name, Mobile Number, and UTR / Transaction ID.'));
                redirect($returnPath . '#seminar-registration');
            }

            $uploadError = '';
            if (!empty($_FILES['payment_screenshot']['name'])) {
                $paymentScreenshot = upload_file($_FILES['payment_screenshot'], $uploadError, 'seminars');
                if ($paymentScreenshot === null && $uploadError !== '') {
                    flash('error', ps_text('स्क्रीनशॉट अपलोड विफल: ', 'Screenshot upload failed: ') . $uploadError);
                    redirect($returnUrl);
                }
            } else {
                flash('error', ps_text('कृपया भुगतान का स्क्रीनशॉट अपलोड करें।', 'Please upload the payment screenshot.'));
                redirect($returnUrl);
            }
        } else {
            $transactionId = 'FREE';
        }

        $regCode = 'SEM-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $saved = $this->content->saveSeminarRegistration([
            'seminar_id' => $seminarId,
            'registration_code' => $regCode,
            'full_name' => $fullName,
            'phone' => $phone,
            'email' => $email,
            'city_state' => $cityState,
            'occupation' => $occupation,
            'amount' => $amount,
            'transaction_id' => $transactionId,
            'payment_screenshot' => $paymentScreenshot,
            'status' => $isPaid ? 'Pending' : 'Verified',
            'notes' => $notes,
        ]);

        if (!$saved) {
            flash('error', ps_text('पंजीकरण सहेजने में त्रुटि हुई। कृपया पुनः प्रयास करें।', 'Could not save registration. Please try again.'));
            redirect($returnUrl);
        }

        $_SESSION['_seminar_success_popup'] = [
            'registration_code' => $regCode,
            'full_name' => $fullName,
            'meeting_link' => trim((string)($seminar['meeting_link'] ?? '')),
            'meeting_platform' => trim((string)($seminar['meeting_platform'] ?? 'Google Meet / Zoom')),
            'seminar_title' => trim((string)($seminar['title'] ?? '')),
            'seminar_date' => trim((string)($seminar['seminar_date'] ?? '')),
            'seminar_time' => trim((string)($seminar['seminar_time'] ?? '')),
        ];

        redirect($returnUrl);
    }

    private function saveNewsletter(): void
    {
        $this->content->saveSubscriber([
            'email' => trim($_POST['email'] ?? ''),
            'submitted_at' => date('Y-m-d H:i:s'),
        ]);
        flash('success', 'You have been subscribed to the newsletter.');
        redirect('/');
    }

    public function searchPage(): void
    {
        $query = trim($_GET['q'] ?? '');
        $results = $this->getSearchResults($query);
        
        $this->render('search', [
            'title' => $query !== '' ? ps_text('खोज परिणाम: ' . $query, 'Search Results: ' . $query) : ps_text('खोज', 'Search'),
            'searchQuery' => $query,
            'results' => $results
        ]);
    }

    public function getSearchResults(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }
        $results = [];

        // 1. Search Campaigns catalog & DB campaigns
        $defaultCatalog = [
            'aankhein-foundation' => [
                'type' => 'campaign',
                'type_label' => ps_text('अभियान', 'Campaign'),
                'title' => ps_text('आँखें फाउंडेशन ("जल और जंगल" संरक्षण, बाराबंकी नदी पुनरुद्धार एवं ग्रीन गैंग)', 'Aankhein Foundation (Water, Forest & River Revival)'),
                'slug' => 'aankhein-foundation',
                'url' => base_url('/aankhein-foundation'),
                'excerpt' => ps_text('पंजीकरण सं. BAB/02650/2018-19 • बाराबंकी की 4 नदियाँ, जमुरिया नाला (जम्बू-नद) पुनरुद्धार, ग्रीन गैंग एवं ग्रीन मॉर्निंग क्रांति।', 'Registered NGO BAB/02650/2018-19 dedicated to water & forest conservation, 4 rivers of Barabanki, Jamuriya revival and Green Gang.'),
                'image' => 'assets/images/hariyali_abhiyan.webp',
                'keywords' => ['aankhein', 'foundation', 'aankhen', 'आँखें', 'फाउंडेशन', 'नदी', 'जमुरिया', 'जम्बू-नद', 'गोमती', 'घाघरा', 'रेठ', 'कल्याणी', 'ग्रीन गैंग', 'ग्रीन मॉर्निंग', 'गंगा समिति']
            ],
            'tulsi-abhiyan-16-31-2026' => [
                'type' => 'campaign',
                'type_label' => ps_text('अभियान', 'Campaign'),
                'title' => ps_text('आँखे फाउंडेशन (जन जागरण अभियान)', 'Aankhee Foundation (Jan Gajaran Abhiyan)'),
                'slug' => 'tulsi-abhiyan-16-31-2026',
                'url' => base_url('/campaigns/tulsi-abhiyan-16-31-2026'),
                'excerpt' => ps_text('आँखे फाउंडेशन व डॉ. प्रदीप सारंग जी द्वारा समाज कल्याण, अवधी चौपाई गायन, दोहा वाचन एवं 5,000 तुलसी पौधों के वितरण हेतु संचालित जन जागरण अभियान।', 'Aankhee Foundation Jan Gajaran Abhiyan organized for social welfare and community development.'),
                'image' => 'assets/images/slider_final_1.webp',
                'keywords' => ['aankhee', 'foundation', 'आँखे', 'फाउंडेशन', 'tulsi', 'तुलसी', 'पखवारा', 'pakhwara', 'abhiyan', 'अभियान', '16-31', 'august', 'अगस्त', 'jayanti', 'जयंती', 'अवधी', 'चौपाई']
            ],
            'sardar-patel-ekta' => [
                'type' => 'campaign',
                'type_label' => ps_text('अभियान', 'Campaign'),
                'title' => ps_text('सरदार पटेल अभियान (राष्ट्रीय एकता, समरसता व युवा प्रेरणा)', 'Sardar Patel National Integration Drive'),
                'slug' => 'sardar-patel-ekta',
                'url' => base_url('/sardar-patel-ekta'),
                'excerpt' => ps_text('लौह पुरुष सरदार वल्लभभाई पटेल के अखंड भारत, राष्ट्रीय एकता और सामाजिक समरसता के संदेश को जन-जन तक पहुँचाने हेतु संचालित प्रमुख अभियान।', 'The flagship national integration initiative promoting Sardar Vallabhbhai Patel’s vision across Uttar Pradesh.'),
                'image' => 'assets/images/sardar_patel.webp',
                'keywords' => ['sardar', 'patel', 'सरदार', 'पटेल', 'एकता', 'ekta', 'samrasata']
            ],
            'hariyali-campaign' => [
                'type' => 'campaign',
                'type_label' => ps_text('अभियान', 'Campaign'),
                'title' => ps_text('हरियाली अभियान (\'ग्रीन गैंग\' एवं \'ग्रीन मॉर्निंग\')', 'Hariyali Abhiyan (Green Gang & Green Morning)'),
                'slug' => 'hariyali-campaign',
                'url' => base_url('/green-gang'),
                'excerpt' => ps_text('50,000+ वृक्षारोपण एवं दैनिक जीवन में \'गुड मॉर्निंग\' की जगह \'ग्रीन-मॉर्निंग\' (Green Morning) बोलने का अभिनव शिष्टाचार आंदोलन।', '50,000+ Trees Planted & Green Morning Greetings across schools and rural panchayats.'),
                'image' => 'assets/images/hariyali_abhiyan.webp',
                'keywords' => ['hariyali', 'green', 'gang', 'हरियाली', 'ग्रीन', 'गैंग', 'वृक्षारोपण']
            ],
            'bird-conservation-campaign' => [
                'type' => 'campaign',
                'type_label' => ps_text('अभियान', 'Campaign'),
                'title' => ps_text('परिंदा संवर्धन व जल-सकोरा अभियान', 'Sparrow & Bird Conservation (Water Bowls)'),
                'slug' => 'bird-conservation-campaign',
                'url' => base_url('/campaigns/bird-conservation-campaign'),
                'excerpt' => ps_text('भीषण गर्मी में बेजुबान पक्षियों हेतु 10,000+ मिट्टी के सकोरे, दाना-पानी प्रबंध एवं विलुप्त होती गौरैया के लिए घोंसला निर्माण अभियान।', 'Distributing 10,000+ clay water bowls and food shelters for sparrows and birds.'),
                'image' => 'assets/images/slider_final_2.webp',
                'keywords' => ['bird', 'sparrow', 'parinda', 'परिंदा', 'सकोरा', 'गौरैया', 'जल-सकोरा']
            ],
            'language-and-literature-promotion-campaign' => [
                'type' => 'campaign',
                'type_label' => ps_text('अभियान', 'Campaign'),
                'title' => ps_text('अवधी भाषा व लोक-संस्कृति संवर्धन अभियान', 'Awadhi Language & Folk Culture Promotion'),
                'slug' => 'language-and-literature-promotion-campaign',
                'url' => base_url('/campaigns/language-and-literature-promotion-campaign'),
                'excerpt' => ps_text('अवधी भाषा, लोकगीतों, सारंग-कुंडलियों और विस्मृत होते ग्रामीण साहित्यिक मूल्यों को सहेजने हेतु मासिक चौपाल संगोष्ठियों का आयोजन।', 'Preserving Awadhi language, folk songs, rural dialects, and poetic heritage through village chaupals.'),
                'image' => 'assets/images/slider_final_3.webp',
                'keywords' => ['awadhi', 'अवधी', 'साहित्य', 'literature', 'kundaliyan', 'कुंडलियाँ', 'सारंग-कुंडलियाँ']
            ]
        ];

        foreach ($defaultCatalog as $item) {
            $matched = false;
            if (mb_stripos($item['title'], $query, 0, 'UTF-8') !== false || mb_stripos($item['excerpt'], $query, 0, 'UTF-8') !== false) {
                $matched = true;
            } else {
                foreach ($item['keywords'] as $kw) {
                    if (mb_stripos($kw, $query, 0, 'UTF-8') !== false || mb_stripos($query, $kw, 0, 'UTF-8') !== false) {
                        $matched = true;
                        break;
                    }
                }
            }
            if ($matched) {
                $results[] = $item;
            }
        }

        // 2. Database Campaigns
        try {
            $dbCampaigns = $this->content->all('campaigns');
            foreach ($dbCampaigns as $c) {
                $cTitle = $c['title'] ?? '';
                $cExcerpt = $c['excerpt'] ?? ($c['content'] ?? '');
                $cSlug = $c['slug'] ?? '';
                if ($cTitle !== '' && (mb_stripos($cTitle, $query, 0, 'UTF-8') !== false || mb_stripos($cExcerpt, $query, 0, 'UTF-8') !== false)) {
                    $url = base_url('/campaigns/' . $cSlug);
                    $exists = false;
                    foreach ($results as $res) {
                        if ($res['url'] === $url) { $exists = true; break; }
                    }
                    if (!$exists) {
                        $results[] = [
                            'type' => 'campaign',
                            'type_label' => ps_text('अभियान', 'Campaign'),
                            'title' => $cTitle,
                            'slug' => $cSlug,
                            'url' => $url,
                            'excerpt' => ps_excerpt(strip_tags($cExcerpt), 160),
                            'image' => ps_resolve_img($c['image'] ?? '', 'assets/images/slider_final_1.webp')
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {}

        // 3. Blogs search
        try {
            $blogs = $this->blogModel->allPublished(20, 0, $query);
            foreach ($blogs as $b) {
                $bSlug = $b['slug'] ?? ((string)($b['id'] ?? ''));
                $results[] = [
                    'type' => 'blog',
                    'type_label' => ps_text('आलेख / विचार', 'Article'),
                    'title' => $b['title'] ?? '',
                    'slug' => $bSlug,
                    'url' => base_url('/blog/' . $bSlug),
                    'excerpt' => ps_excerpt(strip_tags($b['content'] ?? $b['excerpt'] ?? ''), 160),
                    'image' => ps_resolve_img($b['image'] ?? '', 'assets/images/slider_final_1.webp'),
                    'date' => !empty($b['published_at']) ? date('d M Y', strtotime($b['published_at'])) : ''
                ];
            }
        } catch (\Throwable $e) {}

        // 4. Events search
        try {
            $events = $this->content->all('events');
            foreach ($events as $ev) {
                $evTitle = $ev['title'] ?? '';
                $evDesc = $ev['description'] ?? ($ev['content'] ?? '');
                if (mb_stripos($evTitle, $query, 0, 'UTF-8') !== false || mb_stripos($evDesc, $query, 0, 'UTF-8') !== false) {
                    $evSlug = $ev['slug'] ?? ((string)($ev['id'] ?? ''));
                    $results[] = [
                        'type' => 'event',
                        'type_label' => ps_text('कार्यक्रम', 'Event'),
                        'title' => $evTitle,
                        'slug' => $evSlug,
                        'url' => base_url('/events/' . $evSlug),
                        'excerpt' => ps_excerpt(strip_tags($evDesc), 160),
                        'image' => ps_resolve_img($ev['image'] ?? '', 'assets/images/slider_final_1.webp'),
                        'date' => $ev['event_date'] ?? ''
                    ];
                }
            }
        } catch (\Throwable $e) {}

        // 5. Special pages & awards checks
        $staticPages = [
            [
                'title' => ps_text('जनकवि बंशीधर शुक्ल व स्वामी तुलसीदास सम्मान (पुरस्कार एवं उपलब्धि)', 'Banshidhar Shukla & Tulsidas Award'),
                'url' => base_url('/awards'),
                'excerpt' => ps_text('प्रकृति साहित्य रत्न, जनकवि बंशीधर शुक्ल पुरस्कार एवं अवधी भाषा की दीर्घकालिक सेवा हेतु प्रतिष्ठित गोस्वामी तुलसीदास सम्मान से विभूषित।', 'Honored with Banshidhar Shukla Award & Goswami Tulsidas Award for lifetime Awadhi literature service.'),
                'keywords' => ['award', 'tulsi', 'तुलसी', 'पुरस्कार', 'सम्मान', 'बंशीधर']
            ],
            [
                'title' => ps_text('डॉ. प्रदीप सारंग जी का जीवन-परिचय एवं सेवा यात्रा', 'Biography & Service Journey of Pradeep Sarang'),
                'url' => base_url('/about'),
                'excerpt' => ps_text('चार दशकों की समर्पित जनसेवा, संत कबीर व तुलसीदास की लोक-परंपरा से निःसृत आत्मबल और पर्यावरण चेतना।', 'Four decades of selfless community service, literary creation and environmental advocacy.'),
                'keywords' => ['about', 'biography', 'परिचय', 'जीवन', 'सारंग']
            ],
            [
                'title' => ps_text('सलाहकार एवं जन-मार्गदर्शन (Advisor Desk)', 'Advisor & Guidance'),
                'url' => base_url('/salahkaar'),
                'excerpt' => ps_text('कबीर, तुलसी और महात्मा गांधी के सिद्धांतों पर आधारित व्यावहारिक जीवन-दर्शन एवं नैतिक परामर्श।', 'Moral counseling & guidance rooted in Kabir, Tulsi and Gandhi philosophy.'),
                'keywords' => ['advisor', 'salahkaar', 'सलाहकार', 'परामर्श']
            ]
        ];

        foreach ($staticPages as $sp) {
            $spMatched = false;
            if (mb_stripos($sp['title'], $query, 0, 'UTF-8') !== false || mb_stripos($sp['excerpt'], $query, 0, 'UTF-8') !== false) {
                $spMatched = true;
            } else {
                foreach ($sp['keywords'] as $kw) {
                    if (mb_stripos($kw, $query, 0, 'UTF-8') !== false || mb_stripos($query, $kw, 0, 'UTF-8') !== false) {
                        $spMatched = true;
                        break;
                    }
                }
            }
            if ($spMatched) {
                $results[] = [
                    'type' => 'page',
                    'type_label' => ps_text('मुख्य पृष्ठ', 'Page'),
                    'title' => $sp['title'],
                    'slug' => '',
                    'url' => $sp['url'],
                    'excerpt' => $sp['excerpt'],
                    'image' => 'assets/images/slider_final_1.webp'
                ];
            }
        }

        return $results;
    }
}
