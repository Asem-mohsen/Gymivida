{{-- Site header, the same on every page (styles: public/assets/css/site-chrome.css). On the home page the
     section links are same-page anchors; elsewhere Pricing, Compare and FAQ open their own pages and the
     rest point at the home page's sections. --}}
@php
  $isHome = request()->routeIs('home');
  $homeUrl = route('home', ['locale' => $currentLocale]);
  $section = fn (string $id) => ($isHome ? '' : $homeUrl) . '#' . $id;
  $current = fn (string $pattern) => ! $isHome && request()->routeIs($pattern);

  // Language link: the other language's name, same page, query string kept
  $hpLocalization = app(\App\Support\Localization::class);
  $hpOtherLocale = $currentLocale === 'ar' ? 'en' : 'ar';
  $hpOtherUrl = $hpLocalization->getCurrentUrlWithLocale($hpOtherLocale) . (request()->getQueryString() ? '?' . request()->getQueryString() : '');

  $navLinks = [
    ['href' => $section('product'), 'label' => __('homepage.nav.product'), 'active' => false],
    ['href' => $isHome ? '#pricing' : route('pricing', ['locale' => $currentLocale]), 'label' => __('homepage.nav.pricing'), 'active' => $current('pricing')],
    ['href' => $isHome ? '#compare' : route('compare.index', ['locale' => $currentLocale]), 'label' => __('homepage.nav.compare'), 'active' => $current('compare.*')],
    ['href' => $isHome ? '#faq' : route('faqs', ['locale' => $currentLocale]), 'label' => __('homepage.nav.faq'), 'active' => $current('faqs')],
    ['href' => $section('book-demo'), 'label' => __('homepage.nav.book_demo'), 'active' => false],
    ['href' => $section('contact'), 'label' => __('homepage.nav.contact'), 'active' => false],
  ];
@endphp
<header id="header" class="header hp-header d-flex align-items-center sticky-top">
    <div class="hp-header__inner position-relative d-flex align-items-center justify-content-between">

      <a href="{{ $isHome ? '#top' : $homeUrl }}" class="logo hp-logo d-flex align-items-center" @unless($isHome) aria-label="Gymivida – {{ __('nav.home') }}" @endunless>
        <img src="{{ asset('assets/img/logo/favicon/favicon-64x64.png') }}?v=2" alt="" width="30" height="30" class="hp-logo__mark">
        <span class="sitename">Gymivida</span>
      </a>

      <nav id="navmenu" class="navmenu" aria-label="{{ __('homepage.nav.label') }}">
        <ul id="hp-navmenu-list">
          @foreach($navLinks as $link)
          <li><a href="{{ $link['href'] }}" @if($link['active']) class="active" aria-current="page" @endif>{{ $link['label'] }}</a></li>
          @endforeach
          <li><a href="{{ $hpOtherUrl }}" hreflang="{{ $hpOtherLocale }}" lang="{{ $hpOtherLocale }}" class="hp-header__lang">{{ $hpLocalization->getLocaleName($hpOtherLocale) }}</a></li>
          {{-- Mobile menu only; on desktop the button sits after the language link --}}
          <li class="nav-cta-item d-xl-none">
            <a href="{{ route('registration.show', ['locale' => $currentLocale]) }}" class="nav-register-btn">{{ __('homepage.nav.register') }}</a>
          </li>
        </ul>
        <a href="{{ route('registration.show', ['locale' => $currentLocale]) }}" class="hp-header__register d-none d-xl-inline-flex">{{ __('homepage.nav.register') }}</a>
        {{-- A real button; main.js opens the mobile menu and keeps aria-expanded in step --}}
        <button type="button" class="mobile-nav-toggle d-xl-none bi bi-list" aria-expanded="false" aria-controls="hp-navmenu-list" aria-label="{{ __('homepage.nav.menu') }}"></button>
      </nav>

    </div>
</header>
