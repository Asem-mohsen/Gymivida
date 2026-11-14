@php
    $localization = app(\App\Support\Localization::class);
    $currentUrl = url()->current();
    $alternateUrls = [];
    
    // Get alternate URLs for hreflang
    $routeName = request()->route()->getName();
    $routeParameters = request()->route()->parameters();
    
    foreach ($localization->getSupportedLocales() as $locale) {
        $alternateUrls[$locale] = $localization->getCurrentUrlWithLocale($locale);
    }
    
    // Get localized meta content
    $pageTitle = __('common.site_name', [], $currentLocale) ?? 'Gymivida';
    $metaTitle = __('common.meta_title', [], $currentLocale) ?? 'Gymivida – Smart Gym Management System';
    $metaDescription = __('common.meta_description', [], $currentLocale) ?? 'Gymivida helps gym owners simplify operations, manage trainers, track performance, and grow their business with an all-in-one fitness management platform.';

    // Per-page overrides: pages set @section('title'), @section('meta_description') and @section('robots')
    $sectionTitle = trim($__env->yieldContent('title'));
    $fullTitle = $sectionTitle === ''
        ? $metaTitle
        : (str_contains($sectionTitle, 'Gymivida') || str_contains($sectionTitle, 'جيميفيدا') ? $sectionTitle : $sectionTitle . ' | ' . __('common.brand_name', [], $currentLocale));
    $sectionDescription = trim($__env->yieldContent('meta_description'));
    if ($sectionDescription !== '') {
        $metaDescription = $sectionDescription;
    }
    $robots = trim($__env->yieldContent('robots')) ?: 'index, follow, max-image-preview:large';
    $ogImage = asset('assets/img/about/gymivida-about.png');
@endphp

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">

    <title>{{ $fullTitle }}</title>

    <!-- Primary Meta Tags -->
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $robots }}">
    <meta name="theme-color" content="#313131">
    <meta name="keywords" content="{{ __('common.meta_keywords', [], $currentLocale) ?? 'gym management system, fitness software, gym software' }}">
    <meta name="author" content="Gymivida Team">

    <!-- Canonical URL -->
    <link rel="canonical" href="{{ $currentUrl }}">

    <!-- Hreflang Tags -->
    @foreach($alternateUrls as $locale => $url)
        <link rel="alternate" hreflang="{{ $locale }}" href="{{ $url }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $alternateUrls['en'] ?? $currentUrl }}">

    @if($routeName === 'home')
        <link rel="preload" as="image" href="{{ asset('assets/img/about/gymivida-about-2.webp') }}" type="image/webp" fetchpriority="high">
    @endif

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $currentUrl }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:width" content="1536">
    <meta property="og:image:height" content="1024">
    <meta property="og:image:alt" content="{{ $metaTitle }}">
    <meta property="og:site_name" content="{{ $pageTitle }}">
    <meta property="og:locale" content="{{ $currentLocale === 'ar' ? 'ar_EG' : 'en_US' }}">
    @foreach($alternateUrls as $locale => $url)
        @if($locale !== $currentLocale)
            <meta property="og:locale:alternate" content="{{ $locale === 'ar' ? 'ar_EG' : 'en_US' }}">
        @endif
    @endforeach

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ $currentUrl }}">
    <meta name="twitter:title" content="{{ $fullTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <meta name="twitter:creator" content="@Gymividagym">

    <!-- Favicons generated from Geometric_G_App_Icon.png -->
    <link href="{{ asset('assets/img/logo/favicon/favicon.ico') }}?v=2" rel="icon" sizes="any">
    <link href="{{ asset('assets/img/logo/favicon/favicon-32x32.png') }}?v=2" rel="icon" type="image/png" sizes="32x32">
    <link href="{{ asset('assets/img/logo/favicon/favicon-16x16.png') }}?v=2" rel="icon" type="image/png" sizes="16x16">
    <link href="{{ asset('assets/img/logo/favicon/favicon-180x180.png') }}?v=2" rel="apple-touch-icon" sizes="180x180">
    <link href="{{ asset('assets/img/logo/favicon/favicon-192x192.png') }}?v=2" rel="icon" type="image/png" sizes="192x192">

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Montserrat:wght@500;700;900&family=Poppins:wght@400;600;700&display=swap" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    @if($currentLocale === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    @endif

    <!-- Vendor CSS Files -->
    <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <link href="{{ asset('assets/vendor/aos/aos.css') }}" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <link href="{{ asset('assets/vendor/glightbox/css/glightbox.min.css') }}" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <link href="{{ asset('assets/vendor/swiper/swiper-bundle.min.css') }}" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <link href="{{ asset('assets/css/toastr.min.css') }}" rel="preload" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Montserrat:wght@500;700;900&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
        @if($currentLocale === 'ar')
            <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
        @endif
        <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
        <link href="{{ asset('assets/vendor/aos/aos.css') }}" rel="stylesheet">
        <link href="{{ asset('assets/vendor/glightbox/css/glightbox.min.css') }}" rel="stylesheet">
        <link href="{{ asset('assets/vendor/swiper/swiper-bundle.min.css') }}" rel="stylesheet">
        <link href="{{ asset('assets/css/toastr.min.css') }}" rel="stylesheet">
    </noscript>

    @if($routeName === 'home')
    <!-- Structured data -->
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => url('/') . '#organization',
                'name' => 'Gymivida',
                'url' => url('/'),
                'logo' => asset('assets/img/logo/favicon/gymivida_logo.png'),
            ],
            [
                '@type' => 'WebSite',
                '@id' => url('/') . '#website',
                'name' => 'Gymivida',
                'url' => url('/'),
                'inLanguage' => $currentLocale,
                'publisher' => ['@id' => url('/') . '#organization'],
            ],
            [
                '@type' => 'SoftwareApplication',
                'name' => 'Gymivida',
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'Web',
                'description' => $metaDescription,
                'url' => $currentUrl,
                'image' => $ogImage,
                'publisher' => ['@id' => url('/') . '#organization'],
            ],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    @endif

    <!-- Main CSS File -->
    <link href="{{ asset('assets/css/main.css') }}" rel="stylesheet">
    @stack('styles')

    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-PFHL9QBPBY"></script>
    <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());

    gtag('config', 'G-PFHL9QBPBY');
    </script>
</head>
