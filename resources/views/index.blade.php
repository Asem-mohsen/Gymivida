@extends('layout.master')

@section('body-class', 'home-page')

@section('content')

    <!-- Hero Section -->
    <section id="hero" class="hero section light-background">

      {{-- No AOS on the hero: AOS keeps elements at opacity 0 until its JS runs, which delayed LCP --}}
      <div class="container">

        <div class="row align-items-center">
          <div class="col-lg-6">
            <div class="hero-content">
              <span class="hero-eyebrow">{{ __('hero.eyebrow') }}</span>
              <h1>{{ __('hero.title') }}</h1>
              <p>
                {{ __('hero.subtitle') }}
              </p>
              <div class="hero-cta">
                <a href="{{ route('registration.show', ['locale' => $currentLocale]) }}" class="btn-primary">{{ __('registration.nav_register') }}</a>
                <a href="{{ route('demo.show', ['locale' => $currentLocale, 'source' => 'homepage_hero']) }}" class="btn-demo" data-demo-placement="hero">
                  <i class="bi bi-play-circle" aria-hidden="true"></i> {{ __('interactive_demo.cta') }}
                </a>
              </div>
              <!-- <div class="hero-stats" data-aos="fade-up" data-aos-delay="500">
                <div class="stat-item">
                  <div class="stat-number">100+</div>
                  <div class="stat-label">{{ __('hero.stats_gyms') }}</div>
                </div>
                <div class="stat-item">
                  <div class="stat-number">500+</div>
                  <div class="stat-label">{{ __('hero.stats_users') }}</div>
                </div>
                <div class="stat-item">
                  <div class="stat-number">200+</div>
                  <div class="stat-label">{{ __('hero.stats_services') }}</div>
                </div>
              </div> -->
            </div>
          </div>

          <div class="col-lg-6">
            <div class="hero-image">
              <picture>
                <source type="image/webp" srcset="{{ asset('assets/img/about/gymivida-about-2-600.webp') }} 600w, {{ asset('assets/img/about/gymivida-about-2-800.webp') }} 800w, {{ asset('assets/img/about/gymivida-about-2.webp') }} 1024w" sizes="(min-width: 992px) 50vw, 100vw">
                <img src="{{ asset('assets/img/about/gymivida-about-2.png') }}" alt="{{ __('common.brand_name') }} – {{ __('hero.title') }}" class="img-fluid" width="1024" height="1024" fetchpriority="high" loading="eager">
              </picture>
              <div class="floating-card" data-aos="zoom-in" data-aos-delay="600">
                <div class="card-icon">
                  <i class="bi bi-graph-up-arrow"></i>
                </div>
                <div class="card-content">
                  <p class="card-title">{{ __('hero.covered_cities') }}</p>
                  <div class="growth-percentage">+20</div>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>

    </section><!-- /Hero Section -->

    <!-- About Section -->
    <section id="about" class="about section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <span class="subtitle">{{ __('about.subtitle') }}</span>
        <h2>{{ __('about.title') }}</h2>
        <p>
          {{ __('about.description') }}
        </p>
      </div><!-- End Section Title -->

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row align-items-center">
          <div class="col-lg-6" data-aos="fade-right" data-aos-delay="200">
            <div class="content">
              <h2>{{ __('about.heading') }}</h2>
              <p class="lead">
                {{ __('about.lead') }}
              </p>
              
              <p>
                {{ __('about.paragraph1') }}
              </p>
              
              <p>
                {{ __('about.paragraph2') }}
              </p>
              {{-- TODO: Add stats --}}
              {{-- <div class="stats-row">
                <div class="stat-item">
                  <div class="stat-number purecounter" data-purecounter-start="0" data-purecounter-end="15" data-purecounter-duration="1"></div>
                  <div class="stat-label">{{ __('about.years_experience') }}</div>
                </div>
                <div class="stat-item">
                  <div class="stat-number purecounter" data-purecounter-start="0" data-purecounter-end="850" data-purecounter-duration="1"></div>
                  <div class="stat-label">{{ __('about.projects_completed') }}</div>
                </div>
                <div class="stat-item">
                  <div class="stat-number purecounter" data-purecounter-start="0" data-purecounter-end="240" data-purecounter-duration="1"></div>
                  <div class="stat-label">{{ __('about.happy_clients') }}</div>
                </div>
              </div> --}}

              <div class="cta-section">
                <a href="#contact" class="btn-outline">{{ __('about.meet_team') }}</a>
              </div>
            </div>
          </div>

          <div class="col-lg-6" data-aos="fade-left" data-aos-delay="300">
            <div class="image-wrapper">
              <picture>
                <source type="image/webp" srcset="{{ asset('assets/img/about/gymivida-about-women-600.webp') }} 600w, {{ asset('assets/img/about/gymivida-about-women.webp') }} 1024w" sizes="(min-width: 992px) 50vw, 100vw">
                <img src="{{ asset('assets/img/about/gymivida-about-women.png') }}" alt="{{ __('about.heading') }}" class="img-fluid" width="1024" height="1024" loading="lazy" decoding="async">
              </picture>
              <div class="floating-card" data-aos="zoom-in" data-aos-delay="500">
                <div class="card-content">
                  <div class="icon">
                    <i class="bi bi-award"></i>
                  </div>
                  <div class="text">
                    <p class="card-title">{{ __('about.award_winning') }}</p>
                    <p>{{ __('about.award_description') }}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>

    </section><!-- /About Section -->

    <!-- Services Section -->
    <section id="services" class="services section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <span class="subtitle">{{ __('services.subtitle') }}</span>
        <h2>{{ __('services.title') }}</h2>
        <p>
          {{ __('services.description') }}
        </p>
      </div><!-- End Section Title -->

      <div class="container" data-aos="fade-up" data-aos-delay="100">
        <div class="services-slider swiper init-swiper" data-aos="fade-up" data-aos-delay="150">
          <script type="application/json" class="swiper-config">
            {
              "loop": true,
              "speed": 600,
              "autoplay": {
                "delay": 4000
              },
              "slidesPerView": 1,
              "spaceBetween": 30,
              "navigation": {
                "nextEl": ".swiper-button-next",
                "prevEl": ".swiper-button-prev"
              },
              "breakpoints": {
                "768": {
                  "slidesPerView": 2
                },
                "1200": {
                  "slidesPerView": 3
                }
              }
            }
          </script>

          <div class="swiper-wrapper">
            @foreach($services as $index => $service)
              <div class="swiper-slide" data-aos="fade-up" data-aos-delay="{{ 200 + ($index % 3) * 100 }}">
                <div class="service-item">
                  <div class="service-icon">
                    <i class="{{ $service->icon }}"></i>
                  </div>
                  <h3>{{ $service->getTranslation('title', app()->getLocale()) }}</h3>
                  <p>{{ $service->getTranslation('description', app()->getLocale()) }}</p>
                </div>
              </div>
            @endforeach
          </div>

          <div class="swiper-navigation">
            <div class="swiper-button-prev"></div>
            <div class="swiper-button-next"></div>
          </div>
        </div>
        <div class="demo-cta" data-aos="fade-up">
          <p>{{ __('interactive_demo.services_note') }}</p>
          <a href="{{ route('demo.show', ['locale' => $currentLocale, 'source' => 'features_section']) }}" class="btn-demo" data-demo-placement="features">
            <i class="bi bi-play-circle" aria-hidden="true"></i> {{ __('interactive_demo.cta') }}
          </a>
        </div>
      </div>
    </section>
    <!-- /Services Section -->

    <!-- Why Us Section -->
    <section id="why-us" class="why-us section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <span class="subtitle">{{ __('why_us.subtitle') }}</span>
        <h2>{{ __('why_us.title') }}</h2>
        <p>
          {{ __('why_us.description') }}
        </p>
      </div><!-- End Section Title -->

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row">
          <div class="col-lg-6" data-aos="fade-right" data-aos-delay="200">
            <div class="content">
              <h2>{{ __('why_us.heading') }}</h2>
              <p>
                {{ __('why_us.paragraph') }}
              </p>
            </div>
          </div>
          <div class="col-lg-6" data-aos="fade-left" data-aos-delay="300">
            <div class="image-wrapper">
              <picture>
                <source type="image/webp" srcset="{{ asset('assets/img/about/gymivida-about-800.webp') }} 800w, {{ asset('assets/img/about/gymivida-about.webp') }} 1536w" sizes="(min-width: 992px) 50vw, 100vw">
                <img src="{{ asset('assets/img/about/gymivida-about.png') }}" alt="{{ __('why_us.heading') }}" class="img-fluid" width="1536" height="1024" loading="lazy" decoding="async">
              </picture>
            </div>
          </div>
        </div>

        <div class="features-grid" data-aos="fade-up" data-aos-delay="400">
          <div class="row g-5">

            <div class="col-lg-6" data-aos="fade-up" data-aos-delay="100">
              <div class="feature-item">
                <div class="icon-wrapper">
                  <i class="bi bi-lightbulb"></i>
                </div>
                <div class="feature-content">
                  <h3>{{ __('why_us.smart_scalable') }}</h3>
                  <p>
                    {{ __('why_us.smart_scalable_description') }}
                  </p>
                </div>
              </div>
            </div><!-- End Feature Item -->

            <div class="col-lg-6" data-aos="fade-up" data-aos-delay="200">
              <div class="feature-item">
                <div class="icon-wrapper">
                  <i class="bi bi-award"></i>
                </div>
                <div class="feature-content">
                  <h3>{{ __('why_us.trusted_expertise') }}</h3>
                  <p>
                    {{ __('why_us.trusted_expertise_description') }}
                  </p>
                </div>
              </div>
            </div><!-- End Feature Item -->

            <div class="col-lg-6" data-aos="fade-up" data-aos-delay="300">
              <div class="feature-item">
                <div class="icon-wrapper">
                  <i class="bi bi-headset"></i>
                </div>
                <div class="feature-content">
                  <h3>{{ __('why_us.responsive_support') }}</h3>
                  <p>
                    {{ __('why_us.responsive_support_description') }}
                  </p>
                </div>
              </div>
            </div><!-- End Feature Item -->

            <div class="col-lg-6" data-aos="fade-up" data-aos-delay="400">
              <div class="feature-item">
                <div class="icon-wrapper">
                  <i class="bi bi-graph-up-arrow"></i>
                </div>
                <div class="feature-content">
                  <h3>{{ __('why_us.maximum_efficiency') }}</h3>
                  <p>
                    {{ __('why_us.maximum_efficiency_description') }}
                  </p>
                </div>
              </div>
            </div><!-- End Feature Item -->

          </div>
        </div>

      </div>

    </section>
    <!-- /Why Us Section -->

    <!-- Pricing Section -->
    <section id="pricing" class="pricing section light-background">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <span class="subtitle">{{ __('pricing.subtitle') }}</span>
        <h2>{{ __('pricing.title') }}</h2>
        <p>
          {{ __('pricing.description') }}
        </p>
      </div><!-- End Section Title -->

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <!-- Billing Toggle -->
        <div class="pricing-toggle" data-aos="fade-up" data-aos-delay="200">
          <div class="toggle-wrapper">
            <span class="toggle-label" id="monthlyLabel">{{ __('pricing.monthly') }}</span>
            <label class="toggle-switch">
              <input type="checkbox" id="billingToggle" aria-labelledby="monthlyLabel yearlyLabel">
              <span class="toggle-slider"></span>
            </label>
            <span class="toggle-label" id="yearlyLabel">{{ __('pricing.yearly') }} <span class="badge">{{ __('pricing.save') }} {{ $averageDiscount ?? 17 }}%</span></span>
          </div>
        </div>

        <!-- No-Payment Trial Highlight -->
        <div class="pricing-trial-highlight" data-aos="fade-up" data-aos-delay="250">
          <div class="pricing-trial-highlight-inner">
            <i class="bi bi-shield-check"></i>
            <div class="pricing-trial-highlight-text">
              <strong>{{ __('pricing.no_payment_required') }}</strong>
            </div>
          </div>
        </div>

        <!-- Upgrade mode (shown only when opened with an upgrade_token) -->
        <div class="upgrade-mode-bar d-none js-upgrade-mode-bar">
          <a href="{{ rtrim((string) config('app.gymivida_website'), '/') }}/admin/site-settings?step=4" class="upgrade-back-link">
            <i class="bi {{ $direction === 'rtl' ? 'bi-arrow-right' : 'bi-arrow-left' }}" aria-hidden="true"></i>
            {{ __('pricing.back_to_dashboard') }}
          </a>
        </div>
        <div class="upgrade-expired-alert d-none js-upgrade-expired" role="alert">
          <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
          <span>{{ __('pricing.upgrade_link_expired') }}</span>
        </div>

        <!-- Pricing Cards -->
        <div class="row gy-4 justify-content-center" data-aos="fade-up" data-aos-delay="300">

          @foreach($products as $index => $product)
            <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="{{ 300 + ($index * 100) }}">
              <div class="pricing-card {{ $product->name === 'Professional' ? 'featured' : '' }}" data-plan-id="{{ $product->id }}" data-plan-name="{{ $product->getTranslation('name', 'en') }}">

                @if($product->getTranslation('name', 'en') === 'Professional')
                  <div class="featured-badge">{{ __('pricing.most_popular') }}</div>
                @endif
                <div class="current-plan-badge d-none">{{ __('pricing.current_plan') }}</div>

                <div class="pricing-header">
                  <h3>{{ $product->getTranslation('name', app()->getLocale()) }}</h3>
                  <p class="pricing-description">{{ $product->getTranslation('description', app()->getLocale()) }}</p>
                </div>

                <div class="pricing-price">
                  <div class="price-wrapper">
                    <span class="currency">{{ $product->currency }}</span>
                    <span class="amount monthly-price">{{ number_format($product->monthly_price, 0) }}</span>
                    <span class="amount yearly-price" style="display: none;">{{ number_format($product->yearly_price / 12, 0) }}</span>
                    <span class="period">
                      <span class="monthly-period">{{ __('pricing.month') }}</span>
                      <span class="yearly-period" style="display: none;">{{ __('pricing.month') }}</span>
                    </span>
                  </div>
                  <div class="yearly-total" style="display: none;">
                    {{ __('pricing.billed_annually', ['amount' => $product->currency . number_format($product->yearly_price, 0)]) }}
                  </div>
                  @if($product->trial_period_days > 0)
                    <div class="trial-period">
                      <span class="trial-badge">
                        <i class="bi bi-gift"></i>
                        {{ __('pricing.days_free_trial', ['days' => $product->trial_period_days]) }}
                      </span>
                    </div>
                  @endif
                </div>

                <div class="pricing-features">
                  <ul>
                    @foreach($product->features as $feature)
                      @php
                        $isMultiBranchFeature = in_array($feature->key ?? '', ['multi_branch_management', 'multi-branch_management'], true);
                        $branchLimit = $feature->pivot->limit ?? null;
                      @endphp
                      <li>
                        <i class="bi bi-check-circle-fill"></i>
                        <span class="pricing-feature-line">
                          <span class="pricing-feature-name">{{ $feature->getTranslation('name', app()->getLocale()) }}</span>
                          @if($isMultiBranchFeature)
                            @if($branchLimit !== null && $branchLimit !== '')
                              <span class="pricing-feature-limit">{{ __('pricing.branch_limit_up_to', ['count' => (int) $branchLimit]) }}</span>
                            @else
                              <span class="pricing-feature-limit">{{ __('pricing.branch_limit_unlimited') }}</span>
                            @endif
                          @endif
                        </span>
                      </li>
                    @endforeach
                  </ul>
                </div>

                <div class="pricing-footer">
                  @php
                    $planEnName = $product->getTranslation('name', 'en');
                    $planSlug = str($planEnName)->lower()->replace(' ', '-')->toString();
                  @endphp
                  <a href="{{ route('registration.show', ['locale' => $currentLocale, 'plan' => $planSlug]) }}" class="pricing-btn js-get-started {{ $planEnName === 'Professional' ? 'btn-featured' : '' }}" data-plan-slug="{{ $planSlug }}">
                    {{ __('registration.start_free_trial') }}
                  </a>
                  <button
                    type="button"
                    class="pricing-btn js-upgrade-plan-btn d-none {{ $product->getTranslation('name', 'en') === 'Professional' ? 'btn-featured' : '' }}"
                    data-plan-id="{{ $product->id }}"
                    data-plan-name="{{ $planEnName }}"
                    data-upgrade-label="{{ __('pricing.upgrade_to_this_plan') }}"
                    disabled
                  >
                    {{ __('pricing.upgrade_to_this_plan') }}
                  </button>
                </div>

              </div>
            </div>
          @endforeach

        </div>

        <!-- Pricing Note -->
        <div class="pricing-note" data-aos="fade-up" data-aos-delay="600">
          <p><i class="bi bi-info-circle"></i> {{ __('pricing.all_plans_note') }}
            @if($demoDocumentation && $demoDocumentation->file_path)
              <a href="{{ $demoDocumentation->file_url }}" class="text-decoration-underline fw-semibold" download="{{ $demoDocumentation->file_name ?: basename($demoDocumentation->file_path) }}">{{ __('pricing.download_demo_link') }}</a>.
            @endif
          </p>
        </div>

        <div class="demo-cta" data-aos="fade-up">
          <p>{{ __('interactive_demo.pricing_note') }}</p>
          <a href="{{ route('demo.show', ['locale' => $currentLocale, 'source' => 'pricing_page']) }}" class="btn-demo" data-demo-placement="pricing">
            <i class="bi bi-play-circle" aria-hidden="true"></i> {{ __('interactive_demo.cta') }}
          </a>        </div>

      </div>

    </section>
    <!-- /Pricing Section -->

    <!-- Pricing Comparison -->
    <section id="pricing-compare" class="pricing-compare section">
      <div class="container" data-aos="fade-up">
        <div class="section-title">
          <span class="subtitle">{{ __('pricing.compare_subtitle') }}</span>
          <h2>{{ __('pricing.compare_title') }}</h2>
          <p>{{ __('pricing.compare_description') }}</p>
        </div>

        @if(!empty($comparisonFeatures))
          <div class="comparison-table-wrapper" data-aos="fade-up" data-aos-delay="150">
            <table class="comparison-table">
              <thead>
                <tr>
                  <th scope="col">{{ __('pricing.feature') }}</th>
                  @foreach($products as $product)
                    <th scope="col" data-plan-id="{{ $product->id }}">{{ $product->getTranslation('name', app()->getLocale()) }}</th>
                  @endforeach
                </tr>
                <tr class="js-upgrade-actions-row d-none">
                  <th scope="col"></th>
                  @foreach($products as $product)
                    <th scope="col">
                      <button
                        type="button"
                        class="pricing-btn js-upgrade-plan-btn d-none"
                        data-plan-id="{{ $product->id }}"
                        data-plan-name="{{ $product->getTranslation('name', 'en') }}"
                        data-upgrade-label="{{ __('pricing.upgrade') }}"
                        disabled
                      >
                        {{ __('pricing.upgrade') }}
                      </button>
                    </th>
                  @endforeach
                </tr>
              </thead>
              <tbody>
                @foreach($comparisonFeatures as $feature)
                  @php
                    $featureKey = $feature['key'];
                    $featureName = $feature['name'];
                    $featureDescription = $feature['description'] ?? null;
                  @endphp
                  <tr>
                    <td data-label="{{ __('pricing.feature') }}">
                      <div class="feature-label">
                        <span>{{ $featureName }}</span>
                        @if(!empty($featureDescription))
                          <button type="button" class="feature-tooltip" data-tooltip="{{ $featureDescription }}" aria-label="{{ __('pricing.feature') }}: {{ $featureName }}">
                            <i class="bi bi-info-circle"></i>
                          </button>
                        @endif
                      </div>
                    </td>
                    @foreach($products as $product)
                      @php
                        $hasFeature = $product->features->contains('key', $featureKey);
                        $isMultiBranchRow = in_array($featureKey, ['multi_branch_management', 'multi-branch_management'], true);
                        $planFeature = $hasFeature ? $product->features->firstWhere('key', $featureKey) : null;
                        $planBranchLimit = $planFeature?->pivot?->limit;
                      @endphp
                      <td data-label="{{ $product->getTranslation('name', app()->getLocale()) }}">
                        @if($hasFeature)
                          @if($isMultiBranchRow)
                            <div class="compare-cell-branch">
                              <span class="compare-icon compare-icon-true" aria-hidden="true">
                                <i class="bi bi-check-circle-fill"></i>
                              </span>
                              @if($planBranchLimit !== null && $planBranchLimit !== '')
                                <span
                                  class="compare-branch-caption"
                                  role="img"
                                  aria-label="{{ __('pricing.included_with_branch_limit', ['count' => (int) $planBranchLimit]) }}"
                                >{{ __('pricing.branch_limit_up_to', ['count' => (int) $planBranchLimit]) }}</span>
                              @else
                                <span
                                  class="compare-branch-caption"
                                  role="img"
                                  aria-label="{{ __('pricing.included_unlimited_branches') }}"
                                >{{ __('pricing.branch_limit_unlimited') }}</span>
                              @endif
                            </div>
                          @else
                            <span class="compare-icon compare-icon-true" role="img" aria-label="{{ __('pricing.included') }}">
                              <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                            </span>
                          @endif
                        @else
                          <span class="compare-icon compare-icon-false" role="img" aria-label="{{ __('pricing.not_included') }}">
                            <i class="bi bi-x-circle" aria-hidden="true"></i>
                          </span>
                        @endif
                      </td>
                    @endforeach
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <div class="comparison-empty" data-aos="fade-up" data-aos-delay="150">
            <p><i class="bi bi-info-circle"></i> Feature details will appear here once they are configured for each plan.</p>
          </div>
        @endif
      </div>
    </section>
    <!-- /Pricing Comparison -->

    <!-- Compare Gymivida (links to /compare) -->
    <section id="compare-gymivida" class="home-compare section light-background">
      <div class="container section-title" data-aos="fade-up">
        <span class="subtitle">{{ __('compare.home_section.subtitle') }}</span>
        <h2>{{ __('compare.home_section.title') }}</h2>
        <p>{{ __('compare.home_section.text') }}</p>
      </div>

      <div class="container" data-aos="fade-up" data-aos-delay="100">
        <div class="row g-4">
          @foreach([
              'compare_spreadsheets' => ['route' => 'compare.spreadsheets', 'icon' => 'bi-table'],
              'compare_traditional' => ['route' => 'compare.traditional', 'icon' => 'bi-journal-text'],
              'compare_competitors' => ['route' => 'compare.competitors', 'icon' => 'bi-ui-checks'],
          ] as $key => $item)
            <div class="col-md-4">
              <a class="home-compare-card" href="{{ route($item['route'], ['locale' => $currentLocale]) }}">
                <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                <h3>{{ __('compare.cards.'.$key.'.title') }}</h3>
                <p>{{ __('compare.cards.'.$key.'.text') }}</p>
                <span class="home-compare-more">{{ __('compare.see_comparison') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
              </a>
            </div>
          @endforeach
        </div>

        <div class="text-center mt-4">
          <a href="{{ route('compare.index', ['locale' => $currentLocale]) }}" class="home-compare-btn">
            {{ __('compare.home_section.cta') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
          </a>
        </div>
      </div>
    </section>
    <!-- /Compare Gymivida -->

    <!-- System Section -->
    <section id="system" class="portfolio section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <span class="subtitle">{{ __('system.subtitle') }}</span>
        <h2>{{ __('system.title') }}</h2>
        <p>{{ __('system.description') }}</p>
      </div>
      <!-- End Section Title -->

      <div class="container" data-aos="fade-up" data-aos-delay="100">
        <div class="isotope-layout" data-default-filter="*" data-layout="masonry" data-sort="original-order">
          <ul class="portfolio-filters isotope-filters" data-aos="fade-up" data-aos-delay="200">
            <li data-filter="*" class="filter-active">{{ __('system.all') }}</li>
            <li data-filter=".filter-dashboard">{{ __('system.dashboard') }}</li>
            <li data-filter=".filter-membership">{{ __('system.membership') }}</li>
            <li data-filter=".filter-trainers">{{ __('system.trainers') }}</li>
            <li data-filter=".filter-reports">{{ __('system.reports') }}</li>
            <li data-filter=".filter-branches">{{ __('system.branches') }}</li>
          </ul>
          <!-- End Portfolio Filters -->

          <div class="row gy-5 isotope-container" data-aos="fade-up" data-aos-delay="300">

            <!-- Dashboard -->
            <div class="col-lg-12 portfolio-item isotope-item filter-dashboard">
              <article class="portfolio-card">
                <div class="row g-4">
                  <div class="col-md-6">
                    <div class="project-visual">
                      <x-system-preview-image slug="dashboard-overview" :alt="__('system.dashboard_image_alt')" />
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="project-details">
                      <div class="project-header">
                        <span class="project-category">{{ __('system.dashboard') }}</span>
                        <time class="project-year">2025</time>
                      </div>
                      <h3 class="project-title">{{ __('system.dashboard_title') }}</h3>
                      <p class="project-description">{{ __('system.dashboard_description') }}</p>
                      <div class="project-meta">
                        <div class="project-scope">
                          <span class="scope-item">{{ __('system.scope_realtime') }}</span>
                          <span class="scope-item">{{ __('system.scope_kpis') }}</span>
                          <span class="scope-item">{{ __('system.scope_smart_filters') }}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </article>
            </div>

            <!-- Membership Management -->
            <div class="col-lg-12 portfolio-item isotope-item filter-membership">
              <article class="portfolio-card">
                <div class="row g-4">
                  <div class="col-md-6 order-md-2">
                    <div class="project-visual">
                      <x-system-preview-image slug="membership-management" :alt="__('system.membership_image_alt')" />
                    </div>
                  </div>
                  <div class="col-md-6 order-md-1">
                    <div class="project-details">
                      <div class="project-header">
                        <span class="project-category">{{ __('system.membership') }}</span>
                        <time class="project-year">2025</time>
                      </div>
                      <h3 class="project-title">{{ __('system.membership_title') }}</h3>
                      <p class="project-description">{{ __('system.membership_description') }}</p>
                      <div class="project-meta">
                        <div class="project-scope">
                          <span class="scope-item">{{ __('system.scope_auto_renewal') }}</span>
                          <span class="scope-item">{{ __('system.scope_payment_tracking') }}</span>
                          <span class="scope-item">{{ __('system.scope_freeze_resume') }}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </article>
            </div>

            <!-- Trainer Management -->
            <div class="col-lg-12 portfolio-item isotope-item filter-trainers">
              <article class="portfolio-card">
                <div class="row g-4">
                  <div class="col-md-6">
                    <div class="project-visual">
                      <x-system-preview-image slug="trainer-management" :alt="__('system.trainers_image_alt')" />
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="project-details">
                      <div class="project-header">
                        <span class="project-category">{{ __('system.trainers') }}</span>
                        <time class="project-year">2025</time>
                      </div>
                      <h3 class="project-title">{{ __('system.trainers_title') }}</h3>
                      <p class="project-description">{{ __('system.trainers_description') }}</p>
                      <div class="project-meta">
                        <div class="project-scope">
                          <span class="scope-item">{{ __('system.scope_scheduling') }}</span>
                          <span class="scope-item">{{ __('system.scope_trainer_profiles') }}</span>
                          <span class="scope-item">{{ __('system.scope_performance_reports') }}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </article>
            </div>

            <!-- Reports -->
            <div class="col-lg-12 portfolio-item isotope-item filter-reports">
              <article class="portfolio-card">
                <div class="row g-4">
                  <div class="col-md-6 order-md-2">
                    <div class="project-visual">
                      <x-system-preview-image slug="analytics-reports" :alt="__('system.reports_image_alt')" />
                    </div>
                  </div>
                  <div class="col-md-6 order-md-1">
                    <div class="project-details">
                      <div class="project-header">
                        <span class="project-category">{{ __('system.reports') }}</span>
                        <time class="project-year">2025</time>
                      </div>
                      <h3 class="project-title">{{ __('system.reports_title') }}</h3>
                      <p class="project-description">{{ __('system.reports_description') }}</p>
                      <div class="project-meta">
                        <div class="project-scope">
                          <span class="scope-item">{{ __('system.scope_pdf_csv') }}</span>
                          <span class="scope-item">{{ __('system.scope_custom_filters') }}</span>
                          <span class="scope-item">{{ __('system.scope_kpi_analysis') }}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </article>
            </div>

            <!-- Branch Management -->
            <div class="col-lg-12 portfolio-item isotope-item filter-branches">
              <article class="portfolio-card">
                <div class="row g-4">
                  <div class="col-md-6">
                    <div class="project-visual">
                      <x-system-preview-image slug="multi-branch-management" :alt="__('system.branches_image_alt')" />
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="project-details">
                      <div class="project-header">
                        <span class="project-category">{{ __('system.branches') }}</span>
                        <time class="project-year">2025</time>
                      </div>
                      <h3 class="project-title">{{ __('system.branches_title') }}</h3>
                      <p class="project-description">{{ __('system.branches_description') }}</p>
                      <div class="project-meta">
                        <div class="project-scope">
                          <span class="scope-item">{{ __('system.scope_centralized') }}</span>
                          <span class="scope-item">{{ __('system.scope_area_scoring') }}</span>
                          <span class="scope-item">{{ __('system.scope_branch_analytics') }}</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </article>
            </div>

          </div>
        </div>

        <div class="portfolio-conclusion" data-aos="fade-up" data-aos-delay="400">
          <div class="conclusion-content">
            <h4>{{ __('system.see_in_action') }}</h4>
            <p>{{ __('system.see_in_action_description') }}</p>
            <div class="conclusion-actions">
              <a href="{{ route('demo.show', ['locale' => $currentLocale, 'source' => 'system_section']) }}" class="primary-action" data-demo-placement="system">
                {{ __('interactive_demo.cta') }} <i class="bi bi-arrow-right"></i>
              </a>
              <a href="#book-demo" class="primary-action">
                {{ __('system.book_demo') }} <i class="bi bi-arrow-right"></i>
              </a>
              <a href="{{ config('app.gymivida_website') }}" class="secondary-action" target="_blank">
                {{ __('system.explore_website') }}
              </a>
            </div>
          </div>
        </div>
      </div>

    </section>
    <!-- /System Section -->

    <!-- Book Demo Section -->
    <section id="book-demo" class="book-demo section light-background">
      <div class="container section-title" data-aos="fade-up">
        <span class="subtitle">{{ __('demo.subtitle') }}</span>
        <h2>{{ __('demo.title') }}</h2>
        <p>{{ __('demo.description') }}</p>
      </div>

      <div class="container" data-aos="fade-up" data-aos-delay="100">
        @if(filled(config('app.calendly_url')))
          <div
            class="calendly-inline-widget book-demo-widget"
            data-url="{{ config('app.calendly_url') }}"
            style="min-width:320px;height:700px;"
            role="region"
            aria-label="{{ __('demo.title') }}"
          ></div>
        @else
          <div class="book-demo-fallback text-center">
            <p>{{ __('demo.unavailable') }}</p>
            <a href="#contact" class="primary-action">
              {{ __('demo.contact_instead') }} <i class="bi bi-arrow-right"></i>
            </a>
          </div>
        @endif
      </div>
    </section>
    <!-- /Book Demo Section -->

    <!-- Team Section -->
    {{-- Hidden for now --}}
    {{-- <section id="team" class="team section">

      <div class="container section-title" data-aos="fade-up">
        <span class="subtitle">Team</span>
        <h2>Meet the Minds Behind Gymivida</h2>
        <p>Our team brings together a unique blend of technology, fitness expertise, and business strategy — all focused on helping gyms thrive in a digital-first world.</p>
      </div>

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row gy-5 justify-content-center">

          <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="250">
            <div class="team-member">
              <div class="member-img">
                <img src="{{ asset('assets/img/person/person-m-12.webp') }}" class="img-fluid" alt="Assem Mohsen" loading="lazy">
              </div>
              <div class="member-info">
                <h4>Assem Mohsen</h4>
                <span>Founder & Chief Executive Officer</span>
                <p>A passionate developer and system architect dedicated to transforming how gyms operate through smart technology. With a deep focus on performance, automation, and scalability.</p>
                <div class="social">
                  <a href="https://www.instagram.com/assem__mohsen/" target="_blank"><i class="bi bi-instagram"></i></a>
                  <a href="https://www.linkedin.com/in/assem-m-89a61414b/" target="_blank"><i class="bi bi-linkedin"></i></a>
                  <a href=https://www.facebook.com/asem.semsm" target="_blank"><i class="bi bi-facebook"></i></a>
                  <a href="https://github.com/Asem-mohsen" target="_blank"><i class="bi bi-github"></i></a>
                  <a href="mailto:asemmohsen911@gmail.com" target="_blank"><i class="bi bi-envelope"></i></a>
                </div>
              </div>
            </div>
          </div>

        </div>

      </div>

    </section> --}}
    <!-- /Team Section -->

    <!-- Testimonials Section -->
    {{-- <section id="testimonials" class="testimonials section">

      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <span class="subtitle">Testimonials</span>
        <h2>What Our Partners Say</h2>
        <p>Discover how Gymivida is helping gym owners streamline operations, improve member experiences, and grow their business — all from one powerful platform.</p>
      </div>
      <!-- End Section Title -->

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="testimonial-slider swiper init-swiper">
          <script type="application/json" class="swiper-config">
            {
              "loop": true,
              "speed": 600,
              "autoplay": {
                "delay": 4000
              },
              "slidesPerView": 1,
              "spaceBetween": 30,
              "navigation": {
                "nextEl": ".swiper-button-next",
                "prevEl": ".swiper-button-prev"
              },
              "breakpoints": {
                "768": {
                  "slidesPerView": 2
                },
                "1200": {
                  "slidesPerView": 3
                }
              }
            }
          </script>

          <div class="swiper-wrapper">

            <!-- Testimonial Slide 1 -->
            <div class="swiper-slide">
              <div class="testimonial-item" data-aos="zoom-in" data-aos-delay="200">
                <div class="testimonial-header">
                  <img src="{{ asset('assets/img/person/person-f-12.webp') }}" alt="Client" class="img-fluid" loading="lazy">
                  <div class="rating">
                    <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                  </div>
                </div>
                <div class="testimonial-body">
                  <p>Gymivida transformed how we manage our entire gym chain. From scheduling trainers to tracking memberships, everything is organized and effortless now.</p>
                </div>
                <div class="testimonial-footer">
                  <h5>Jessica Martinez</h5>
                  <span>Owner, FitZone Cairo</span>
                  <div class="quote-icon"><i class="bi bi-chat-quote-fill"></i></div>
                </div>
              </div>
            </div>

            <!-- Testimonial Slide 2 -->
            <div class="swiper-slide">
              <div class="testimonial-item" data-aos="zoom-in" data-aos-delay="300">
                <div class="testimonial-header">
                  <img src="{{ asset('assets/img/person/person-m-8.webp') }}" alt="Client" class="img-fluid" loading="lazy">
                  <div class="rating">
                    <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                  </div>
                </div>
                <div class="testimonial-body">
                  <p>We manage multiple branches across Egypt — Gymivida made it easy to monitor performance, track member growth, and keep everything connected in real-time.</p>
                </div>
                <div class="testimonial-footer">
                  <h5>David Rodriguez</h5>
                  <span>Regional Operations Manager, IronCore Gyms</span>
                  <div class="quote-icon"><i class="bi bi-chat-quote-fill"></i></div>
                </div>
              </div>
            </div>

            <!-- Testimonial Slide 3 -->
            <div class="swiper-slide">
              <div class="testimonial-item" data-aos="zoom-in" data-aos-delay="400">
                <div class="testimonial-header">
                  <img src="{{ asset('assets/img/person/person-f-6.webp') }}" alt="Client" class="img-fluid" loading="lazy">
                  <div class="rating">
                    <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                  </div>
                </div>
                <div class="testimonial-body">
                  <p>Their support team helped us migrate all our data from our old system without downtime. Within days, our staff and trainers were fully onboard.</p>
                </div>
                <div class="testimonial-footer">
                  <h5>Amanda Wilson</h5>
                  <span>Co-Founder, Pulse Fitness</span>
                  <div class="quote-icon"><i class="bi bi-chat-quote-fill"></i></div>
                </div>
              </div>
            </div>

            <!-- Testimonial Slide 4 -->
            <div class="swiper-slide">
              <div class="testimonial-item" data-aos="zoom-in" data-aos-delay="500">
                <div class="testimonial-header">
                  <img src="{{ asset('assets/img/person/person-m-12.webp') }}" alt="Client" class="img-fluid" loading="lazy">
                  <div class="rating">
                    <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                  </div>
                </div>
                <div class="testimonial-body">
                  <p>The scoring system feature is brilliant — it helps us track and compare gym performance across our city and plan our marketing smarter.</p>
                </div>
                <div class="testimonial-footer">
                  <h5>Ryan Thompson</h5>
                  <span>Branch Director, ShapeUp Gyms</span>
                  <div class="quote-icon"><i class="bi bi-chat-quote-fill"></i></div>
                </div>
              </div>
            </div>

            <!-- Testimonial Slide 5 -->
            <div class="swiper-slide">
              <div class="testimonial-item" data-aos="zoom-in" data-aos-delay="600">
                <div class="testimonial-header">
                  <img src="{{ asset('assets/img/person/person-f-10.webp') }}" alt="Client" class="img-fluid" loading="lazy">
                  <div class="rating">
                    <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                  </div>
                </div>
                <div class="testimonial-body">
                  <p>Gymivida is not just software — it’s like having an extra manager. It saves us hours every week and keeps our team completely in sync.</p>
                </div>
                <div class="testimonial-footer">
                  <h5>Rachel Chen</h5>
                  <span>General Manager, CoreZone Gym</span>
                  <div class="quote-icon"><i class="bi bi-chat-quote-fill"></i></div>
                </div>
              </div>
            </div>

          </div>

          <div class="swiper-navigation">
            <div class="swiper-button-prev"></div>
            <div class="swiper-button-next"></div>
          </div>

        </div>

      </div>

    </section> --}}
    <!-- /Testimonials Section -->

    <!-- Contact Section -->
    <section id="contact" class="contact section light-background">
      <!-- Section Title -->
      <div class="container section-title" data-aos="fade-up">
        <span class="subtitle">{{ __('contact.subtitle') }}</span>
        <h2>{{ __('contact.title') }}</h2>
        <p>{{ __('contact.description') }}</p>
      </div><!-- End Section Title -->

      <div class="container">
        <div class="row gy-4">
          <div class="col-lg-5">

            <div class="info-item">
              <div class="info-icon">
                <i class="bi bi-chat-dots"></i>
              </div>
              <div class="info-content">
                <h3>{{ __('contact.we_here_to_help') }}</h3>
                <p>{{ __('contact.we_here_to_help_description') }}</p>
              </div>
            </div>

            <div class="contact-details">

              <div class="detail-item">
                <div class="detail-icon">
                  <i class="bi bi-envelope-open"></i>
                </div>
                <div class="detail-content">
                  <span class="detail-label">{{ __('contact.email_us') }}</span>
                  <span class="detail-value">{{ config('app.gymivida_email') }}</span>
                </div>
              </div>

              <div class="detail-item">
                <div class="detail-icon">
                  <i class="bi bi-telephone-outbound"></i>
                </div>
                <div class="detail-content">
                  <span class="detail-label">{{ __('contact.call_us') }}</span>
                  <span class="detail-value">{{ config('app.gymivida_phone') }}</span>
                </div>
              </div>

              <div class="detail-item">
                <div class="detail-icon">
                  <i class="bi bi-geo-alt-fill"></i>
                </div>
                <div class="detail-content">
                  <span class="detail-label">{{ __('contact.visit_us') }}</span>
                  <span class="detail-value">Gymivida HQ<br>New Cairo, Egypt</span>
                </div>
              </div>

              @if($registrationDemo && $registrationDemo->file_path)
                <div class="detail-item">
                  <div class="detail-icon">
                    <i class="bi bi-file-earmark-pdf"></i>
                  </div>
                  <div class="detail-content">
                    <span class="detail-label">{{ __('contact.registration_demo') }}</span>
                    <span class="detail-value">
                      <a href="{{ $registrationDemo->file_url }}" download="{{ $registrationDemo->file_name ?: basename($registrationDemo->file_path) }}" style="text-decoration: underline;">
                        {{ __('contact.download_registration_demo') }}
                      </a>
                    </span>
                  </div>
                </div>
              @endif

            </div>

          </div>

          <div class="col-lg-7">
            <div class="form-wrapper">
              <div class="form-header">
                <h3>{{ __('contact.send_message') }}</h3>
                <p>{{ __('contact.send_message_description') }}</p>
              </div>

              <form id="contactForm" class="contact-form">
                @csrf

                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="name">{{ __('contact.full_name') }} <span class="text-danger">*</span></label>
                      <input type="text" name="name" id="name" class="form-control" required>
                      <span class="error-text text-danger" id="name-error"></span>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="email">{{ __('contact.email_address') }} <span class="text-danger">*</span></label>
                      <input type="email" name="email" id="email" class="form-control" required>
                      <span class="error-text text-danger" id="email-error"></span>
                    </div>
                  </div>
                </div>

                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="phone">{{ __('contact.phone_number') }}</label>
                      <input type="text" name="phone" id="phone" class="form-control">
                      <span class="error-text text-danger" id="phone-error"></span>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="subject">{{ __('contact.subject') }}</label>
                      <input type="text" name="subject" id="subject" class="form-control">
                      <span class="error-text text-danger" id="subject-error"></span>
                    </div>
                  </div>
                </div>

                <div class="form-group">
                  <label for="message">{{ __('contact.message') }} <span class="text-danger">*</span></label>
                  <textarea name="message" id="message" class="form-control" rows="5" required></textarea>
                  <span class="error-text text-danger" id="message-error"></span>
                </div>

                @if(\App\Rules\Turnstile::enabled())
                  <div class="form-group contact-turnstile">
                    <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-language="{{ $currentLocale }}" data-theme="light" data-size="flexible" data-action="contact"></div>
                    <span class="error-text text-danger" id="cf-turnstile-response-error"></span>
                  </div>
                  @push('scripts')
                    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                  @endpush
                @endif

                <button type="submit" class="submit-btn" id="submitBtn">
                  <span id="btnText">{{ __('contact.send_message_button') }}</span>
                  <i class="bi bi-arrow-right" id="btnIcon"></i>
                  <span class="spinner-border spinner-border-sm d-none" id="btnSpinner" role="status">
                    <span class="visually-hidden">Loading...</span>
                  </span>
                </button>
                <p class="form-privacy-notice">{!! __('legal.form_notice', ['privacy' => '<a href="'.e(route('privacy', ['locale' => $currentLocale])).'">'.e(__('legal.privacy_link')).'</a>']) !!}</p>

              </form>

            </div>

          </div>

        </div>
      </div>

    </section>
    <!-- /Contact Section -->

    @if(isset($faqsHomePreview) && $faqsHomePreview->isNotEmpty())
    <section id="faqs" class="faq section">
      <div class="container section-title" data-aos="fade-up">
        <span class="subtitle">{{ __('faq.section_subtitle') }}</span>
        <h2>{{ __('faq.section_title') }}</h2>
        <p>{{ __('faq.section_description') }}</p>
      </div>
      <div class="container" data-aos="fade-up" data-aos-delay="100">
        <div class="row justify-content-center">
          <div class="col-lg-9 col-xl-8">
            <x-faq-accordion
              :faqs="$faqsHomePreview"
              :products="$products"
              accordion-id="faqHomeAccordion"
            />
            <div class="faq-cta" data-aos="fade-up" data-aos-delay="150">
              <a href="{{ route('faqs', ['locale' => $currentLocale]) }}" class="btn-faq-primary">
                {{ __('faq.view_all') }}
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
              </a>
              <p class="faq-cta-hint">{{ __('faq.home_cta_hint') }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>
    @endif
@endsection

@section('scripts')
@if(filled(config('app.calendly_url')))
<script>
  // Calendly's inline widget pulls ~3 MB of JS/CSS (plus Stripe) and seconds of main-thread work.
  // Load it only when the demo section gets close to the viewport (or is linked via #book-demo).
  (function () {
    var target = document.getElementById('book-demo');
    if (!target) return;
    var loaded = false;
    function loadCalendly() {
      if (loaded) return;
      loaded = true;
      var s = document.createElement('script');
      s.src = 'https://assets.calendly.com/assets/external/widget.js';
      s.async = true;
      document.body.appendChild(s);
    }
    if (location.hash === '#book-demo' || !('IntersectionObserver' in window)) {
      loadCalendly();
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      if (entries.some(function (e) { return e.isIntersecting; })) {
        io.disconnect();
        loadCalendly();
      }
    }, { rootMargin: '800px 0px' });
    io.observe(target);
  })();
</script>
@endif
<script>

    document.addEventListener('DOMContentLoaded', function() {

        try {
            const upgradeToastRaw = sessionStorage.getItem('upgrade_toast');
            if (upgradeToastRaw) {
                sessionStorage.removeItem('upgrade_toast');
                const upgradeToast = JSON.parse(upgradeToastRaw);
                if (upgradeToast && upgradeToast.type && upgradeToast.message && typeof toastr !== 'undefined') {
                    toastr[upgradeToast.type](upgradeToast.message);
                }
            }
        } catch (e) {
            // ignore
        }

        const billingToggle = document.getElementById('billingToggle');
        const monthlyPrices = document.querySelectorAll('.monthly-price');
        const yearlyPrices = document.querySelectorAll('.yearly-price');
        const monthlyPeriods = document.querySelectorAll('.monthly-period');
        const yearlyPeriods = document.querySelectorAll('.yearly-period');
        const yearlyTotals = document.querySelectorAll('.yearly-total');
        const monthlyLabel = document.getElementById('monthlyLabel');
        const yearlyLabel = document.getElementById('yearlyLabel');

        if (billingToggle) {
            billingToggle.addEventListener('change', function() {
                const isYearly = this.checked;

                document.querySelectorAll('.js-get-started[data-plan-slug]').forEach((link) => {
                    try {
                        const url = new URL(link.href, window.location.origin);
                        url.searchParams.set('billing', isYearly ? 'yearly' : 'monthly');
                        url.searchParams.set('plan', link.dataset.planSlug);
                        link.href = url.pathname + url.search;
                    } catch (e) {}
                });
                
                monthlyPrices.forEach(price => {
                    price.style.display = isYearly ? 'none' : 'inline';
                });
                
                yearlyPrices.forEach(price => {
                    price.style.display = isYearly ? 'inline' : 'none';
                });
                
                monthlyPeriods.forEach(period => {
                    period.style.display = isYearly ? 'none' : 'inline';
                });
                
                yearlyPeriods.forEach(period => {
                    period.style.display = isYearly ? 'inline' : 'none';
                });
                
                yearlyTotals.forEach(total => {
                    total.style.display = isYearly ? 'block' : 'none';
                });

                // Update label styling
                if (isYearly) {
                    monthlyLabel.style.opacity = '0.6';
                    yearlyLabel.style.opacity = '1';
                    yearlyLabel.style.fontWeight = '600';
                    monthlyLabel.style.fontWeight = '400';
                } else {
                    monthlyLabel.style.opacity = '1';
                    yearlyLabel.style.opacity = '0.6';
                    monthlyLabel.style.fontWeight = '600';
                    yearlyLabel.style.fontWeight = '400';
                }
            });
        }


        const contactForm = document.getElementById('contactForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const btnIcon = document.getElementById('btnIcon');
        const btnSpinner = document.getElementById('btnSpinner');

        if (contactForm) {
            contactForm.addEventListener('submit', function(e) {
                e.preventDefault();

                // Clear previous error messages
                clearErrors();

                // Disable submit button and show loading state
                submitBtn.disabled = true;
                btnText.textContent = '{{ __('contact.sending') }}';
                btnIcon.classList.add('d-none');
                btnSpinner.classList.remove('d-none');

                // Prepare form data (include site locale so emails match /en or /ar)
                const formData = new FormData(contactForm);
                formData.append('locale', @json($currentLocale));

                // Send AJAX request
                fetch('/api/v1/contact', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                        'Accept': 'application/json',
                    },
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Show success toastr
                        toastr.success(data.message, @json(__('common.success')));
                        if (window.gvTrack) window.gvTrack('contact_form_submit', { form: 'contact' });
                        
                        // Reset form
                        contactForm.reset();
                        
                        // Scroll to top of form smoothly
                        contactForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    } else {
                        // Handle validation errors
                        if (data.errors) {
                            displayErrors(data.errors);
                            toastr.error('Please check the form and fix the errors.', 'Validation Error');
                        } else {
                            toastr.error(data.message || 'Something went wrong. Please try again.', 'Error!');
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    toastr.error('An error occurred. Please try again later.', 'Error!');
                })
                .finally(() => {
                    // Turnstile tokens are single use: get a fresh one for the next submit.
                    if (window.turnstile && contactForm.querySelector('.cf-turnstile')) {
                        try { window.turnstile.reset(contactForm.querySelector('.cf-turnstile')); } catch (e) {}
                    }
                    // Re-enable submit button and restore original state
                    submitBtn.disabled = false;
                    btnText.textContent = '{{ __('contact.send_message_button') }}';
                    btnIcon.classList.remove('d-none');
                    btnSpinner.classList.add('d-none');
                });
            });
        }

        /**
         * Clear all error messages
         */
        function clearErrors() {
            const errorElements = document.querySelectorAll('.error-text');
            errorElements.forEach(element => {
                element.textContent = '';
            });

            const formControls = document.querySelectorAll('.form-control');
            formControls.forEach(control => {
                control.classList.remove('is-invalid');
            });
        }

        /**
         * Display validation errors
         */
        function displayErrors(errors) {
            for (const [field, messages] of Object.entries(errors)) {
                const errorElement = document.getElementById(`${field}-error`);
                const inputElement = document.getElementById(field);
                
                if (errorElement && messages.length > 0) {
                    errorElement.textContent = messages[0];
                }
                
                if (inputElement) {
                    inputElement.classList.add('is-invalid');
                }
            }
        }

        // Clear error on input change
        const formInputs = document.querySelectorAll('#contactForm input, #contactForm textarea, #contactForm select');
        formInputs.forEach(input => {
            const clearFieldError = function() {
                const errorElement = document.getElementById(`${this.id}-error`);
                if (errorElement) {
                    errorElement.textContent = '';
                }
                this.classList.remove('is-invalid');
            };
            input.addEventListener('input', clearFieldError);
            input.addEventListener('change', clearFieldError);
        });

        // Prevent swipe gestures on comparison table
        const comparisonTableWrapper = document.querySelector('.comparison-table-wrapper');
        if (comparisonTableWrapper) {
            let touchStartX = 0;
            let touchStartY = 0;
            let touchStartTime = 0;
            let lastTouchX = 0;
            let lastTouchY = 0;
            let isScrolling = false;

            comparisonTableWrapper.addEventListener('touchstart', function(e) {
                touchStartX = e.touches[0].clientX;
                touchStartY = e.touches[0].clientY;
                lastTouchX = touchStartX;
                lastTouchY = touchStartY;
                touchStartTime = Date.now();
                isScrolling = false;
            }, { passive: true });

            comparisonTableWrapper.addEventListener('touchmove', function(e) {
                const touchX = e.touches[0].clientX;
                const touchY = e.touches[0].clientY;
                const deltaX = touchX - lastTouchX;
                const deltaY = touchY - lastTouchY;
                const totalDeltaX = Math.abs(touchX - touchStartX);
                const totalDeltaY = Math.abs(touchY - touchStartY);

                lastTouchX = touchX;
                lastTouchY = touchY;

                // If there's significant vertical movement, it's scrolling
                if (totalDeltaY > 10) {
                    isScrolling = true;
                }

                // Check if this is a horizontal swipe gesture (not table scrolling)
                if (Math.abs(deltaX) > Math.abs(deltaY) && totalDeltaX > 30 && !isScrolling) {
                    const scrollLeft = comparisonTableWrapper.scrollLeft;
                    const scrollWidth = comparisonTableWrapper.scrollWidth;
                    const clientWidth = comparisonTableWrapper.clientWidth;
                    const maxScroll = scrollWidth - clientWidth;

                    // Only prevent if we're trying to swipe beyond scroll boundaries
                    const tryingToSwipeLeft = deltaX < 0 && scrollLeft <= 5;
                    const tryingToSwipeRight = deltaX > 0 && scrollLeft >= (maxScroll - 5);

                    if (tryingToSwipeLeft || tryingToSwipeRight || maxScroll <= 0) {
                        // This is a swipe gesture, prevent it
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    }
                }
            }, { passive: false });

            comparisonTableWrapper.addEventListener('touchend', function(e) {
                const touchEndX = e.changedTouches[0].clientX;
                const touchEndY = e.changedTouches[0].clientY;
                const deltaX = touchEndX - touchStartX;
                const deltaY = Math.abs(touchEndY - touchStartY);
                const deltaTime = Date.now() - touchStartTime;
                const minSwipeDistance = 50;
                const maxSwipeTime = 400;

                // Prevent fast horizontal swipes that aren't scrolling
                if (!isScrolling && 
                    Math.abs(deltaX) > deltaY && 
                    Math.abs(deltaX) > minSwipeDistance && 
                    deltaTime < maxSwipeTime) {
                    // This is a swipe gesture - prevent any navigation
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                }
            }, { passive: true });
        }

        // Fix tooltip positioning to prevent clipping (only for comparison table)
        const comparisonTableTooltips = document.querySelectorAll('.comparison-table-wrapper .feature-tooltip');
        comparisonTableTooltips.forEach(function(button) {
            let tooltipElement = null;
            let closeHandler = null;

            function showTooltip() {
                if (tooltipElement) {
                    return;
                }

                const tooltipText = button.getAttribute('data-tooltip');
                if (!tooltipText) return;

                // Hide CSS tooltip by adding a class
                button.classList.add('js-tooltip-active');

                const rect = button.getBoundingClientRect();
                tooltipElement = document.createElement('div');
                tooltipElement.className = 'dynamic-tooltip';
                tooltipElement.textContent = tooltipText;
                
                // Calculate position
                const leftPos = rect.left + (rect.width / 2);
                const bottomPos = window.innerHeight - rect.top + 10;
                
                tooltipElement.style.cssText = `
                    position: fixed;
                    background: #111;
                    color: #fff;
                    padding: 8px 12px;
                    border-radius: 6px;
                    font-size: 12px;
                    line-height: 1.4;
                    max-width: 220px;
                    z-index: 99999;
                    pointer-events: none;
                    opacity: 0;
                    transition: opacity 0.2s ease;
                    left: ${leftPos}px;
                    bottom: ${bottomPos}px;
                    transform: translateX(-50%);
                    white-space: normal;
                    word-wrap: break-word;
                    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
                `;
                document.body.appendChild(tooltipElement);

                // Show tooltip
                setTimeout(() => {
                    tooltipElement.style.opacity = '1';
                }, 10);
            }

            function hideTooltip() {
                if (tooltipElement) {
                    tooltipElement.style.opacity = '0';
                    setTimeout(() => {
                        if (tooltipElement && tooltipElement.parentNode) {
                            tooltipElement.remove();
                        }
                        tooltipElement = null;
                    }, 200);
                }
                // Remove class to restore CSS tooltip
                button.classList.remove('js-tooltip-active');
                
                // Remove close handler if exists
                if (closeHandler) {
                    document.removeEventListener('click', closeHandler);
                    closeHandler = null;
                }
            }

            // For mobile (touch devices) - click to toggle
            button.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                if (tooltipElement) {
                    hideTooltip();
                } else {
                    showTooltip();
                    // Close on outside click
                    setTimeout(() => {
                        closeHandler = function(event) {
                            if (!button.contains(event.target) && (!tooltipElement || !tooltipElement.contains(event.target))) {
                                hideTooltip();
                            }
                        };
                        document.addEventListener('click', closeHandler);
                    }, 100);
                }
            });

            // For desktop (hover) - use JavaScript tooltip to prevent clipping
            button.addEventListener('mouseenter', showTooltip);
            button.addEventListener('mouseleave', hideTooltip);
            button.addEventListener('focus', showTooltip);
            button.addEventListener('blur', hideTooltip);
        });

        initUpgradePlanFlow();

        function initUpgradePlanFlow() {
            const url = new URL(window.location.href);
            const upgradeToken =
                url.searchParams.get('upgrade_token') ||
                new URLSearchParams((window.location.hash || '').split('?')[1] || '').get('upgrade_token');
            if (!upgradeToken) {
                return;
            }

            const locale = @json($currentLocale);

            try {
                window.history.replaceState({}, '', `/${locale}#pricing`);
            } catch (e) {
                // ignore
            }

            // Plan ids the gym may upgrade to; filled only by a successful validate-token call.
            // Nothing outside this set can ever reach /api/subscription/upgrade.
            const upgradeState = { token: upgradeToken, allowedIds: new Set(), inFlight: false };

            // Enter upgrade mode right away: no sign-up CTAs, upgrade buttons disabled while loading.
            const pricingSection = document.getElementById('pricing');
            document.documentElement.classList.add('js-upgrade-mode');
            if (pricingSection) {
                pricingSection.classList.add('js-upgrade-loading');
            }
            document.querySelectorAll('.js-get-started').forEach((el) => el.classList.add('d-none'));
            document.querySelectorAll('.js-upgrade-mode-bar').forEach((el) => el.classList.remove('d-none'));
            const upgradeActionsRow = document.querySelector('.js-upgrade-actions-row');
            if (upgradeActionsRow) {
                upgradeActionsRow.classList.remove('d-none');
            }
            getUpgradeButtons().forEach((btn) => {
                btn.classList.remove('d-none');
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'true');
            });
            scrollToPricing();

            document.addEventListener('click', function(e) {
                const target = e.target;
                if (!(target instanceof Element)) {
                    return;
                }
                const upgradeBtn = target.closest('.js-upgrade-plan-btn');
                if (!(upgradeBtn instanceof HTMLButtonElement) || upgradeBtn.disabled || upgradeState.inFlight) {
                    return;
                }
                const selectedPlanId = String(upgradeBtn.dataset.planId || '');
                if (!upgradeState.allowedIds.has(selectedPlanId)) {
                    return;
                }
                upgradeState.inFlight = true;
                // On success the browser is leaving for the payment page, so keep everything locked.
                runUpgrade({ token: upgradeState.token, selectedPlanId, upgradeBtn })
                    .then((ok) => { if (ok === false) { upgradeState.inFlight = false; } });
            });

            const gymividaWebsiteBaseUrl = @json(rtrim((string) config('app.gymivida_website'), '/'));
            fetch(`${gymividaWebsiteBaseUrl}/api/v1/subscription/validate-token`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ token: upgradeToken }),
            })
            .then(async (response) => {
                if (!response.ok) {
                    throw new Error(`Token validation failed (${response.status})`);
                }
                const payload = await response.json();
                if (!payload || payload.status === false || !payload.data || typeof payload.data !== 'object') {
                    throw new Error('Token validation failed');
                }
                applyUpgradeState(payload.data, upgradeState);
            })
            .catch(() => {
                // Fail closed: 403 (expired / used), network error or bad payload.
                upgradeState.allowedIds.clear();
                getUpgradeButtons().forEach((btn) => { btn.disabled = true; });
                document.querySelectorAll('.js-upgrade-expired').forEach((el) => el.classList.remove('d-none'));
            })
            .finally(() => {
                if (pricingSection) {
                    pricingSection.classList.remove('js-upgrade-loading');
                }
                getUpgradeButtons().forEach((btn) => btn.removeAttribute('aria-busy'));
                requestAnimationFrame(scrollToPricing);
            });
        }

        function getUpgradeButtons() {
            return document.querySelectorAll('.js-upgrade-plan-btn[data-plan-id]');
        }

        function scrollToPricing() {
            const section = document.getElementById('pricing');
            if (!section) {
                return;
            }
            // Home sections use content-visibility placeholders; reveal them so the offset is real.
            document.querySelectorAll('body.home-page main.main > section').forEach((s) => {
                s.style.contentVisibility = 'visible';
            });
            const margin = parseInt(getComputedStyle(section).scrollMarginTop, 10) || 0;
            window.scrollTo({ top: Math.max(0, section.getBoundingClientRect().top + window.scrollY - margin), behavior: 'auto' });
        }

        function applyUpgradeState(data, upgradeState) {
            const normalizeName = (value) => String(value ?? '').trim().toLowerCase();
            const currentPlanName = normalizeName(data.current_plan);

            // id -> English name, as the platform reports it.
            const allowed = new Map();
            (Array.isArray(data.allowed_upgrades) ? data.allowed_upgrades : []).forEach((plan) => {
                if (plan && plan.id !== undefined && plan.id !== null && String(plan.id) !== '') {
                    allowed.set(String(plan.id), normalizeName(plan.name));
                }
            });

            const classify = (planId, planName) => {
                const name = normalizeName(planName);
                if (currentPlanName && name === currentPlanName) {
                    return 'current';
                }
                if (allowed.has(planId)) {
                    // Safety net: if the platform names this id differently, don't sell the wrong plan.
                    const allowedName = allowed.get(planId);
                    if (!allowedName || allowedName === name) {
                        return 'upgrade';
                    }
                }
                return 'downgrade';
            };

            const labels = {
                current: @json(__('pricing.current_plan')),
                downgrade: @json(__('pricing.downgrade')),
            };

            upgradeState.allowedIds.clear();

            getUpgradeButtons().forEach((btn) => {
                const planId = String(btn.dataset.planId || '');
                const state = classify(planId, btn.dataset.planName);
                btn.dataset.upgradeState = state;
                btn.disabled = state !== 'upgrade';
                btn.textContent = state === 'upgrade' ? (btn.dataset.upgradeLabel || btn.textContent) : labels[state];
                if (state === 'upgrade') {
                    upgradeState.allowedIds.add(planId);
                }
            });

            document.querySelectorAll('.pricing-card[data-plan-id]').forEach((card) => {
                const state = classify(String(card.dataset.planId || ''), card.dataset.planName);
                card.classList.toggle('current-plan', state === 'current');
                card.classList.toggle('is-downgrade', state === 'downgrade');
                const badge = card.querySelector('.current-plan-badge');
                if (badge) {
                    badge.classList.toggle('d-none', state !== 'current');
                }
            });

            document.querySelectorAll('.comparison-table thead th[data-plan-id]').forEach((th) => {
                const btn = document.querySelector(`.js-upgrade-actions-row .js-upgrade-plan-btn[data-plan-id="${CSS.escape(th.dataset.planId || '')}"]`);
                th.classList.toggle('current-plan', !!btn && btn.dataset.upgradeState === 'current');
            });
        }

        function runUpgrade({ token, selectedPlanId, upgradeBtn }) {
            const originalText = upgradeBtn.textContent;
            upgradeBtn.disabled = true;
            upgradeBtn.classList.add('js-upgrading');
            upgradeBtn.textContent = @json(__('pricing.upgrading'));

            return fetch('/api/subscription/upgrade', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    token,
                    selected_plan_id: Number(selectedPlanId),
                }),
            })
            .then(async (response) => {
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const message = data?.message || @json(__('pricing.upgrade_failed'));
                    throw new Error(message);
                }

                const paymentUrl = (function resolvePaymentUrl(payload) {
                    if (!payload || typeof payload !== 'object') {
                        return null;
                    }
                    const inner = payload.data && typeof payload.data === 'object' ? payload.data : null;
                    const candidates = [
                        payload.payment_url,
                        payload.paymentUrl,
                        inner?.payment_url,
                        inner?.paymentUrl,
                    ];
                    for (let i = 0; i < candidates.length; i++) {
                        const u = candidates[i];
                        if (typeof u === 'string' && u.trim()) {
                            return u.trim();
                        }
                    }
                    return null;
                })(data);

                try {
                    sessionStorage.setItem('upgrade_toast', JSON.stringify({
                        type: 'success',
                        message: data?.message || @json(__('pricing.upgrade_request_sent')),
                    }));
                } catch (e) {
                    // ignore
                }

                const locale = @json($currentLocale);
                try {
                    window.history.replaceState({}, '', `/${locale}#pricing`);
                } catch (e) {
                    // ignore
                }

                if (paymentUrl) {
                    // Full navigation avoids popup blockers (window.open after async fetch is often blocked).
                    window.location.assign(paymentUrl);
                    return;
                }

                window.location.reload();
            })
            .catch((err) => {
                if (typeof toastr !== 'undefined') {
                    toastr.error(err?.message || @json(__('pricing.upgrade_failed')));
                }
                upgradeBtn.disabled = false;
                upgradeBtn.classList.remove('js-upgrading');
                upgradeBtn.textContent = originalText;
                return false;
            });
        }
    });
</script>
@endsection
