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

        // Home and /pricing show the plans: describe the software with its real prices.
        if (in_array($seoPage, ['home', 'pricing'], true)) {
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
                        'url' => route('pricing', ['locale' => $currentLocale]),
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
              href="{{ \App\Support\HomeImage::src('gymivida-gym-management-software') }}"
              imagesrcset="{{ \App\Support\HomeImage::srcset('gymivida-gym-management-software', 1024) }}"
              imagesizes="{{ \App\Support\HomeImage::SIZES }}">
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

    @php
        $ga4Id = \App\Support\Marketing\TagConfig::ga4Id();
        // 30-day overlap with the old property: TagConfig drops it after GA4_LEGACY_UNTIL.
        // Then remove GA4_LEGACY_MEASUREMENT_ID / GA4_LEGACY_UNTIL from the env and the code.
        $legacyGa4Id = \App\Support\Marketing\TagConfig::legacyGa4Id();
        $metaPixelId = \App\Support\Marketing\TagConfig::metaPixelId();
    @endphp
    <!-- Consent Mode v2: everything denied until the visitor chooses (cookie banner, gv_consent) -->
    <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('consent', 'default', {
        analytics_storage: 'denied', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied',
        wait_for_update: 500
    });
    // gv_consent: {"v":1,"analytics":bool,"marketing":bool,"ts":ms}; the old banner stored
    // "granted"/"denied" (analytics only). Shared with assets/js/cookie-consent.js.
    window.gvConsent = {
        read: function () {
            var m = document.cookie.match(/(?:^|; )gv_consent=([^;]*)/);
            if (!m) return null;
            var raw;
            try { raw = decodeURIComponent(m[1]); } catch (e) { return null; }
            if (raw === 'granted') return { analytics: true, marketing: false, legacy: true };
            if (raw === 'denied') return { analytics: false, marketing: false, legacy: true };
            try {
                var c = JSON.parse(raw);
                if (c && c.v === 1 && typeof c.analytics === 'boolean' && typeof c.marketing === 'boolean') {
                    return { analytics: c.analytics, marketing: c.analytics && c.marketing, legacy: false };
                }
            } catch (e) {}
            return null;
        },
        signals: function (c) {
            var ads = c && c.marketing ? 'granted' : 'denied';
            return {
                analytics_storage: c && c.analytics ? 'granted' : 'denied',
                ad_storage: ads, ad_user_data: ads, ad_personalization: ads
            };
        }
    };
    (function () {
        var c = window.gvConsent.read();
        if (c) gtag('consent', 'update', window.gvConsent.signals(c));
    })();
    window.gvTagConfig = { ga4: @json($ga4Id), legacy: @json($legacyGa4Id), lang: @json($currentLocale) };
    </script>

    @if($ga4Id || $legacyGa4Id)
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id ?? $legacyGa4Id }}"></script>
    <script>
    gtag('js', new Date());
    @if($ga4Id)
    gtag('config', @json($ga4Id), { linker: { domains: @json(\App\Support\Marketing\TagConfig::linkerDomains()) } });
    @endif
    @if($legacyGa4Id)
    // Old property, one page_view per page during the overlap (until GA4_LEGACY_UNTIL).
    gtag('config', @json($legacyGa4Id));
    @endif
    </script>
    @endif
    {{-- window.gvTrack / gvMetaTrack and the /out/ link linker (see the file for the rules). --}}
    <script>{!! file_get_contents(public_path('assets/js/gv-track.js')) !!}</script>

    @if($metaPixelId)
    <!-- Meta Pixel (META_PIXEL_ENABLED): loads only after the visitor chooses "Analytics + marketing",
         at page load if that choice is stored, or from cookie-consent.js the moment they make it.
         No advanced matching and no automatic events (autoConfig off): nothing personal goes to Meta. -->
    <script>
    window.gvLoadMetaPixel = function () {
        if (window.fbq) return;
        var c = window.gvConsent.read();
        if (!c || !c.marketing || c.legacy) return;
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
        n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
        document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('set', 'autoConfig', false, @json($metaPixelId));
        fbq('init', @json($metaPixelId));
        fbq('track', 'PageView');
    };
    window.gvLoadMetaPixel();
    </script>
    @endif
</head>
