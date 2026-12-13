@php
    $localization = app(\App\Support\Localization::class);
    $seoService = app(\App\Services\SeoService::class);
    $currentUrl = url()->current();
    $routeName = request()->route()?->getName();

    // hreflang alternates for the current path in every supported locale
    $alternateUrls = [];
    foreach ($localization->getSupportedLocales() as $locale) {
        $alternateUrls[$locale] = $localization->getCurrentUrlWithLocale($locale);
    }

    // Page metadata: lang/{locale}/seo.php via @section('seo_page', '<key>'); explicit
    // @section('title') / @section('meta_description') still win (e.g. noindex pages).
    $seoPage = trim($__env->yieldContent('seo_page')) ?: ($routeName === 'home' ? 'home' : null);
    $seoMeta = $seoPage ? $seoService->meta($seoPage, $currentLocale) : null;

    $siteName = __('common.brand_name', [], $currentLocale);
    $sectionTitle = trim($__env->yieldContent('title'));
    $fullTitle = $sectionTitle !== ''
        ? (str_contains($sectionTitle, 'Gymivida') || str_contains($sectionTitle, 'جيميفيدا') ? $sectionTitle : $sectionTitle . ' | ' . $siteName)
        : ($seoMeta['title'] ?? __('common.meta_title', [], $currentLocale));
    $sectionDescription = trim($__env->yieldContent('meta_description'));
    $metaDescription = $sectionDescription !== ''
        ? $sectionDescription
        : ($seoMeta['description'] ?? __('common.meta_description', [], $currentLocale));

    $robots = trim($__env->yieldContent('robots')) ?: 'index, follow, max-image-preview:large';
    $isIndexable = ! str_contains($robots, 'noindex');
    $ogImage = asset('assets/img/og/gymivida-og.jpg');
    $ogLocales = ['en' => 'en_US', 'ar' => 'ar_EG'];

    // Structured data (JSON-LD) – only facts the site itself states; no ratings or reviews.
    $homeUrl = route('home', ['locale' => $currentLocale]);
    $orgId = url('/') . '#organization';
    $websiteId = url('/') . '#website';
    $schemaGraph = [];
    if ($isIndexable) {
        $schemaGraph[] = array_filter([
            '@type' => 'Organization',
            '@id' => $orgId,
            'name' => 'Gymivida',
            'url' => url('/'),
            'logo' => asset('assets/img/logo/favicon/gymivida_logo.png'),
            'email' => config('app.gymivida_email') ?: null,
            // Only Gymivida's own profiles (the configured LinkedIn page belongs to another company)
            'sameAs' => collect([config('app.gymivida_facebook'), config('app.gymivida_instagram'), config('app.gymivida_linkedin')])
                ->filter(fn ($u) => is_string($u) && $u !== '')
                ->filter(fn ($u) => str_contains($u, 'facebook.com/profile.php') || str_contains(strtolower($u), 'gymivida'))
                ->map(fn ($u) => str_contains($u, 'profile.php') ? $u : strtok($u, '?'))
                ->values()->all(),
        ]);
        $schemaGraph[] = [
            '@type' => 'WebSite',
            '@id' => $websiteId,
            'name' => 'Gymivida',
            'url' => url('/'),
            'inLanguage' => ['en', 'ar'],
            'publisher' => ['@id' => $orgId],
        ];

        $breadcrumbs = $seoPage ? $seoService->breadcrumbs($seoPage, $currentLocale) : [];
        $webPage = [
            '@type' => 'WebPage',
            '@id' => $currentUrl . '#webpage',
            'url' => $currentUrl,
            'name' => $fullTitle,
            'description' => $metaDescription,
            'inLanguage' => $currentLocale,
            'isPartOf' => ['@id' => $websiteId],
        ];
        if ($breadcrumbs) {
            $webPage['breadcrumb'] = ['@id' => $currentUrl . '#breadcrumb'];
            $schemaGraph[] = [
                '@type' => 'BreadcrumbList',
                '@id' => $currentUrl . '#breadcrumb',
                'itemListElement' => collect($breadcrumbs)->values()->map(fn ($crumb, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $crumb['name'],
                    'item' => $crumb['url'],
                ])->all(),
            ];
        }
        $schemaGraph[] = $webPage;
        if ($seoPage) {
            array_push($schemaGraph, ...$seoService->extraSchema($seoPage, $currentLocale));
        }

        if ($seoPage === 'home') {
            $software = [
                '@type' => 'SoftwareApplication',
                '@id' => url('/') . '#software',
                'name' => 'Gymivida',
                'applicationCategory' => 'BusinessApplication',
                'applicationSubCategory' => 'Gym management software',
                'operatingSystem' => 'Web',
                'description' => $metaDescription,
                'url' => $homeUrl,
                'image' => $ogImage,
                'inLanguage' => ['en', 'ar'],
                'publisher' => ['@id' => $orgId],
            ];
            // Real plan prices from the pricing section
            if (isset($products) && $products instanceof \Illuminate\Support\Collection && $products->isNotEmpty()) {
                $software['offers'] = $products
                    ->filter(fn ($p) => (float) $p->monthly_price > 0 && filled($p->currency))
                    ->map(fn ($p) => [
                        '@type' => 'Offer',
                        'name' => $p->getTranslation('name', $currentLocale),
                        'price' => number_format((float) $p->monthly_price, 2, '.', ''),
                        'priceCurrency' => $p->currency,
                        'priceSpecification' => [
                            '@type' => 'UnitPriceSpecification',
                            'price' => number_format((float) $p->monthly_price, 2, '.', ''),
                            'priceCurrency' => $p->currency,
                            'unitCode' => 'MON',
                        ],
                        'url' => $homeUrl . '#pricing',
                    ])->values()->all();
            }
            $schemaGraph[] = $software;
        }
    }
    // Encoded here, not inline: Blade would compile the "@context" key as its @context directive.
    $schemaJson = $schemaGraph
        ? json_encode(['@context' => 'https://schema.org', '@graph' => $schemaGraph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
        : null;
@endphp

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">

    <title>{{ $fullTitle }}</title>

    <!-- Primary Meta Tags -->
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $robots }}">
    <meta name="theme-color" content="#313131">

    @if($isIndexable)
    <!-- Canonical URL + language alternates -->
    <link rel="canonical" href="{{ $currentUrl }}">
    @foreach($alternateUrls as $locale => $url)
        <link rel="alternate" hreflang="{{ $locale }}" href="{{ $url }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $alternateUrls['en'] ?? $currentUrl }}">
    @endif

    <!-- Connections needed before first paint -->
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>

    @if($routeName === 'home')
        {{-- LCP image: same candidates/sizes as the hero <img> so the preload is reused --}}
        <link rel="preload" as="image" type="image/webp" fetchpriority="high"
              href="{{ asset('assets/img/about/gymivida-about-2.webp') }}"
              imagesrcset="{{ asset('assets/img/about/gymivida-about-2-600.webp') }} 600w, {{ asset('assets/img/about/gymivida-about-2-800.webp') }} 800w, {{ asset('assets/img/about/gymivida-about-2.webp') }} 1024w"
              imagesizes="(min-width: 992px) 50vw, 100vw">
    @endif

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $currentUrl }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $fullTitle }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:locale" content="{{ $ogLocales[$currentLocale] ?? 'en_US' }}">
    @foreach($alternateUrls as $locale => $url)
        @if($locale !== $currentLocale)
            <meta property="og:locale:alternate" content="{{ $ogLocales[$locale] ?? 'en_US' }}">
        @endif
    @endforeach

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $fullTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <meta name="twitter:image:alt" content="{{ $fullTitle }}">

    <!-- Favicons generated from Geometric_G_App_Icon.png -->
    <link href="{{ asset('assets/img/logo/favicon/favicon.ico') }}?v=2" rel="icon" sizes="any">
    <link href="{{ asset('assets/img/logo/favicon/favicon-32x32.png') }}?v=2" rel="icon" type="image/png" sizes="32x32">
    <link href="{{ asset('assets/img/logo/favicon/favicon-16x16.png') }}?v=2" rel="icon" type="image/png" sizes="16x16">
    <link href="{{ asset('assets/img/logo/favicon/favicon-180x180.png') }}?v=2" rel="apple-touch-icon" sizes="180x180">
    <link href="{{ asset('assets/img/logo/favicon/favicon-192x192.png') }}?v=2" rel="icon" type="image/png" sizes="192x192">

    <!-- Fonts (non-blocking, font-display: swap) -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Montserrat:wght@500;700;900&family=Poppins:wght@400;600;700&display=swap" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    @if($currentLocale === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    @endif

    <!-- Vendor CSS Files -->
    <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <link href="{{ asset('assets/vendor/aos/aos.css') }}" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    @if($routeName === 'home')
    <link href="{{ asset('assets/vendor/glightbox/css/glightbox.min.css') }}" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <link href="{{ asset('assets/vendor/swiper/swiper-bundle.min.css') }}" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    @endif
    <link href="{{ asset('assets/css/toastr.min.css') }}" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Montserrat:wght@500;700;900&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
        @if($currentLocale === 'ar')
            <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
        @endif
        <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
        <link href="{{ asset('assets/vendor/aos/aos.css') }}" rel="stylesheet">
        @if($routeName === 'home')
        <link href="{{ asset('assets/vendor/glightbox/css/glightbox.min.css') }}" rel="stylesheet">
        <link href="{{ asset('assets/vendor/swiper/swiper-bundle.min.css') }}" rel="stylesheet">
        @endif
        <link href="{{ asset('assets/css/toastr.min.css') }}" rel="stylesheet">
    </noscript>

    @if($schemaJson)
    <!-- Structured data -->
    <script type="application/ld+json">{!! $schemaJson !!}</script>
    @endif

    <!-- Main CSS File -->
    <link href="{{ \App\Support\Asset::url('assets/css/main.css') }}" rel="stylesheet">
    @stack('styles')

    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-PFHL9QBPBY"></script>
    <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    // Consent Mode: analytics cookies only after the visitor accepts them in the cookie
    // banner (components/cookie-consent + assets/js/cookie-consent.js). No ads on this site.
    (function () {
        var choice = (document.cookie.match(/(?:^|; )gv_consent=(granted|denied)/) || [])[1];
        gtag('consent', 'default', {
            analytics_storage: choice === 'granted' ? 'granted' : 'denied',
            ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied'
        });
    })();
    gtag('js', new Date());

    gtag('config', 'G-PFHL9QBPBY');

    // Conversion events (see public/assets/js/analytics-events.js). Safe if gtag is blocked.
    window.gvTrack = function (name, params) {
        try { gtag('event', name, Object.assign({ page_language: @json($currentLocale) }, params || {})); } catch (e) {}
    };
    </script>
</head>
