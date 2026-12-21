{{--
  "Look inside before you sign up": product tabs (WAI-ARIA tabs pattern, public/assets/js/home.js)
  and the dark "Open the real demo" block. Screenshots: public/assets/img/portfolio/system/, one set
  per language, 16:9 at 800w and 1600w. #services / #system: old home anchors still land here.
--}}
@php
  $lang = $currentLocale === 'ar' ? 'ar' : 'en';
  $productTabs = [
      'dashboard' => ['slug' => 'dashboard-overview', 'alt' => 'system.dashboard_image_alt'],
      'memberships' => ['slug' => 'membership-management', 'alt' => 'system.membership_image_alt'],
      'trainers' => ['slug' => 'trainer-management', 'alt' => 'system.trainers_image_alt'],
      'reports' => ['slug' => 'analytics-reports', 'alt' => 'system.reports_image_alt'],
      'branches' => ['slug' => 'multi-branch-management', 'alt' => 'system.branches_image_alt'],
  ];
  $firstTab = array_key_first($productTabs);
@endphp
<section id="product" class="hp-section hp-section--tint" aria-labelledby="hp-product-title">
  <span id="services" class="hp-anchor"></span><span id="system" class="hp-anchor"></span>
  <div class="hp-wrap">
    <h2 id="hp-product-title" class="hp-h2 hp-h2--narrow">{{ __('homepage.product.title') }}</h2>

    <div class="hp-tabs" data-hp-tabs>
      <div class="hp-tabs__list" role="tablist" aria-label="{{ __('homepage.product.tabs_label') }}">
        @foreach($productTabs as $key => $tab)
          <button type="button" class="hp-tabs__tab" role="tab" id="hp-tab-{{ $key }}" aria-controls="hp-panel-{{ $key }}"
                  aria-selected="{{ $key === $firstTab ? 'true' : 'false' }}" tabindex="{{ $key === $firstTab ? '0' : '-1' }}">{{ __("homepage.product.tabs.$key.tab") }}</button>
        @endforeach
      </div>

      @foreach($productTabs as $key => $tab)
        @php
          $small = asset("assets/img/portfolio/system/gymivida-{$tab['slug']}-{$lang}-800.webp");
          $large = asset("assets/img/portfolio/system/gymivida-{$tab['slug']}-{$lang}-1600.webp");
        @endphp
        <div class="hp-tabs__panel" role="tabpanel" id="hp-panel-{{ $key }}" aria-labelledby="hp-tab-{{ $key }}" tabindex="0" @if($key !== $firstTab) hidden @endif>
          <div class="hp-tabs__copy">
            <h3 class="hp-tabs__title">{{ __("homepage.product.tabs.$key.title") }}</h3>
            <p class="hp-tabs__text">{{ __("homepage.product.tabs.$key.text") }}</p>
            <ul class="hp-tabs__bullets">
              @foreach(__("homepage.product.tabs.$key.bullets") as $bullet)
                <li>{{ $bullet }}</li>
              @endforeach
            </ul>
          </div>
          <div class="hp-tabs__shot">
            {{-- Hidden panels' images don't load until their tab is opened (loading="lazy" + hidden) --}}
            <img src="{{ $small }}" srcset="{{ $small }} 800w, {{ $large }} 1600w"
                 sizes="(min-width: 1200px) 680px, (min-width: 900px) 58vw, calc(100vw - 96px)"
                 width="1600" height="900" loading="lazy" decoding="async"
                 alt="{{ __($tab['alt']) }}">
          </div>
        </div>
      @endforeach
    </div>

    <div class="hp-demo-block">
      <div class="hp-demo-block__copy">
        <h3 class="hp-demo-block__title">{{ __('homepage.product.demo_title') }}</h3>
        <p class="hp-demo-block__text">{{ __('homepage.product.demo_text') }}</p>
      </div>
      <a href="{{ route('demo.show', ['locale' => $currentLocale, 'source' => 'homepage_product']) }}" class="hp-btn hp-btn--light" data-demo-placement="product">{{ __('homepage.product.demo_cta') }}</a>
    </div>
  </div>
</section>
