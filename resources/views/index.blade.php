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
              {{-- Demo leads: it needs no signup. Registration is the bigger ask, so it comes second. --}}
              <div class="hero-cta">
                <div class="hero-cta-main">
                  <a href="{{ route('demo.show', ['locale' => $currentLocale, 'source' => 'homepage_hero']) }}" class="btn-primary" data-demo-placement="hero" aria-describedby="hero-cta-note">
                    <i class="bi bi-play-circle" aria-hidden="true"></i> {{ __('hero.cta_demo') }}
                  </a>
                  <small id="hero-cta-note" class="hero-cta-note">{{ __('hero.cta_demo_note') }}</small>
                </div>
                <a href="{{ route('registration.show', ['locale' => $currentLocale]) }}" class="btn-demo">{{ __('hero.cta_trial') }}</a>
              </div>
              @if($whatsapp = preg_replace('/\D/', '', (string) config('app.gymivida_whatsapp')))
                <p class="hero-cta-alt">
                  <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">
                    <i class="bi bi-whatsapp" aria-hidden="true"></i> {{ __('hero.cta_whatsapp') }}
                  </a>
                </p>
              @endif
            </div>
          </div>

          <div class="col-lg-6">
            <div class="hero-image">
              <picture>
                <source type="image/webp" srcset="{{ asset('assets/img/about/gymivida-about-2-600.webp') }} 600w, {{ asset('assets/img/about/gymivida-about-2-800.webp') }} 800w, {{ asset('assets/img/about/gymivida-about-2.webp') }} 1024w" sizes="(min-width: 992px) 50vw, 100vw">
                <img src="{{ asset('assets/img/about/gymivida-about-2.png') }}" alt="{{ __('common.brand_name') }} – {{ __('hero.title') }}" class="img-fluid" width="1024" height="1024" fetchpriority="high" loading="eager">
              </picture>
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

              <div class="cta-section">
                <a href="#contact" class="btn-outline">{{ __('about.contact_us') }}</a>
              </div>
            </div>
          </div>

          <div class="col-lg-6" data-aos="fade-left" data-aos-delay="300">
            <div class="image-wrapper">
              <picture>
                <source type="image/webp" srcset="{{ asset('assets/img/about/gymivida-about-women-600.webp') }} 600w, {{ asset('assets/img/about/gymivida-about-women.webp') }} 1024w" sizes="(min-width: 992px) 50vw, 100vw">
                <img src="{{ asset('assets/img/about/gymivida-about-women.png') }}" alt="{{ __('about.heading') }}" class="img-fluid" width="1024" height="1024" loading="lazy" decoding="async">
              </picture>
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

    @include('partials.pricing')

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
              <a href="{{ \App\Support\Marketing\OutboundLink::url('/') }}" data-gv-out class="secondary-action" target="_blank">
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
                  <span class="detail-value">{{ __('common.footer_address_line1') }}<br>{{ __('common.footer_address_line2') }}</span>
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
    });
</script>
@include('partials.pricing-scripts')
@endsection
