@if(request()->routeIs('home'))
{{-- Home page: same-page anchors (resources/views/index.blade.php). Every other page keeps the nav in @else. --}}
@php
  // Language link as on the canvas: the other language's name, same page, query string kept
  $hpLocalization = app(\App\Support\Localization::class);
  $hpOtherLocale = $currentLocale === 'ar' ? 'en' : 'ar';
  $hpOtherUrl = $hpLocalization->getCurrentUrlWithLocale($hpOtherLocale) . (request()->getQueryString() ? '?' . request()->getQueryString() : '');
@endphp
<header id="header" class="header hp-header d-flex align-items-center sticky-top">
    <div class="hp-header__inner position-relative d-flex align-items-center justify-content-between">

      <a href="#top" class="logo hp-logo d-flex align-items-center">
        <img src="{{ asset('assets/img/logo/favicon/favicon-64x64.png') }}?v=2" alt="" width="30" height="30" class="hp-logo__mark">
        <span class="sitename">Gymivida</span>
      </a>

      <nav id="navmenu" class="navmenu" aria-label="{{ __('homepage.nav.label') }}">
        <ul id="hp-navmenu-list">
          <li><a href="#product">{{ __('homepage.nav.product') }}</a></li>
          <li><a href="#pricing">{{ __('homepage.nav.pricing') }}</a></li>
          <li><a href="#compare">{{ __('homepage.nav.compare') }}</a></li>
          <li><a href="#faq">{{ __('homepage.nav.faq') }}</a></li>
          <li><a href="#book-demo">{{ __('homepage.nav.book_demo') }}</a></li>
          <li><a href="#contact">{{ __('homepage.nav.contact') }}</a></li>
          <li><a href="{{ $hpOtherUrl }}" hreflang="{{ $hpOtherLocale }}" lang="{{ $hpOtherLocale }}" class="hp-header__lang">{{ $hpLocalization->getLocaleName($hpOtherLocale) }}</a></li>
          {{-- Mobile menu only; on desktop the button sits after the language link, as on the canvas --}}
          <li class="nav-cta-item d-xl-none">
            <a href="{{ route('registration.show', ['locale' => $currentLocale]) }}" class="nav-register-btn">{{ __('homepage.nav.register') }}</a>
          </li>
        </ul>
        <a href="{{ route('registration.show', ['locale' => $currentLocale]) }}" class="hp-header__register d-none d-xl-inline-flex">{{ __('homepage.nav.register') }}</a>
        {{-- A real button; main.js opens the existing mobile menu and keeps aria-expanded in step --}}
        <button type="button" class="mobile-nav-toggle d-xl-none bi bi-list" aria-expanded="false" aria-controls="hp-navmenu-list" aria-label="{{ __('homepage.nav.menu') }}"></button>
      </nav>

    </div>
</header>
@else
<header id="header" class="header d-flex align-items-center sticky-top">
    <div class="container-fluid container-xl position-relative d-flex align-items-center justify-content-between">

      <a href="{{ route('home', ['locale' => $currentLocale]) }}" class="logo d-flex align-items-center" aria-label="Gymivida – {{ __('nav.home') }}">
        <span class="sitename">Gymivida</span>
      </a>

      <nav id="navmenu" class="navmenu">
        <ul>
          <li><a href="{{ route('home', ['locale' => $currentLocale]) }}">{{ __('nav.home') }}</a></li>
          <li><a href="{{ route('home', ['locale' => $currentLocale]) }}#services">{{ __('nav.services') }}</a></li>
          <li><a href="{{ route('home', ['locale' => $currentLocale]) }}#pricing">{{ __('nav.pricing') }}</a></li>
          <li><a href="{{ route('home', ['locale' => $currentLocale]) }}#contact">{{ __('nav.contact') }}</a></li>
          <li><a href="{{ route('compare.index', ['locale' => $currentLocale]) }}" @if(request()->routeIs('compare.*')) class="active" aria-current="page" @endif>{{ __('compare.nav') }}</a></li>
          <li><a href="{{ route('faqs', ['locale' => $currentLocale]) }}">{{ __('nav.faq') }}</a></li>
          <li class="nav-cta-item">
            <a href="{{ route('registration.show', ['locale' => $currentLocale]) }}" class="nav-register-btn">{{ __('registration.nav_register') }}</a>
          </li>
          <li class="lang-switcher-mobile-item d-xl-none">
            @include('components.language-switcher')
          </li>
        </ul>
        <div class="language-switcher-wrapper d-none d-xl-block">
          @include('components.language-switcher')
        </div>
        <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
      </nav>

    </div>
</header>
@endif
