@extends('layout.master')

{{--
  Home page (/en, /ar). Layout and copy: the "Homepage (EN)" and "Homepage (AR, RTL)" artboards of the
  homepage redesign canvas; copy in lang/{locale}/homepage.php. Styles: public/assets/css/home.css
  (scoped to .hp-*), behaviour: public/assets/js/home.js plus partials/pricing-scripts (billing
  switch and the dashboard's upgrade mode, shared with /pricing).

  Data (HomeController::index): $products, $comparisonFeatures and $averageDiscount as on /pricing,
  $compareRows / $compareTotal / $compareSummary as on /compare, $homeFaqs (App\Support\HomeFaqs),
  $trialDays, $upgradeMode.

  No entrance animations: nothing waits for JavaScript or scrolling to become visible.
--}}

@section('body-class', 'home-page')

@push('styles')
  <link href="{{ \App\Support\Asset::url('assets/css/home.css') }}" rel="stylesheet">
@endpush

@php
  $days = $trialDays > 0 ? $trialDays : null;
@endphp

@section('content')
<div class="hp">

  {{-- Hero --}}
  <section id="top" class="hp-hero" aria-labelledby="hp-hero-title">
    <div class="hp-wrap">
      <h1 id="hp-hero-title" class="hp-hero__title">{{ __('homepage.hero.title') }}</h1>
      <div class="hp-hero__row">
        <p class="hp-hero__text">{{ __('homepage.hero.text') }}</p>
        <div class="hp-hero__actions">
          <div class="hp-hero__buttons">
            <a href="{{ route('demo.show', ['locale' => $currentLocale, 'source' => 'homepage_hero']) }}" class="hp-btn hp-btn--primary" data-demo-placement="hero" aria-describedby="hero-cta-note">{{ __('homepage.hero.cta_demo') }}</a>
            <a href="{{ route('registration.show', ['locale' => $currentLocale]) }}" class="hp-btn hp-btn--secondary">{{ $days ? __('homepage.hero.cta_trial', ['days' => $days]) : __('homepage.nav.register') }}</a>
          </div>
          <p id="hero-cta-note" class="hp-hero__note">{{ __('homepage.hero.cta_note') }}</p>
        </div>
      </div>
      <div class="hp-hero__shot">
        {{-- LCP image: same candidates/sizes as the preload in layout/header/head.blade.php --}}
        <img src="{{ \App\Support\HomeImage::src('gymivida-gym-management-software') }}"
             srcset="{{ \App\Support\HomeImage::srcset('gymivida-gym-management-software', 1024) }}"
             sizes="{{ \App\Support\HomeImage::HERO_SIZES }}"
             width="1024" height="1024" loading="eager" fetchpriority="high"
             alt="{{ __('homepage.hero.image_alt') }}">
      </div>
    </div>
  </section>

  {{-- Facts strip --}}
  <section class="hp-facts" aria-label="{{ __('homepage.facts.label') }}">
    <div class="hp-wrap">
      <ul class="hp-facts__list">
        @if($days)
          <li class="hp-facts__item">
            <p class="hp-facts__title">{{ __('homepage.facts.trial_title', ['days' => $days]) }}</p>
            <p class="hp-facts__text">{{ __('homepage.facts.trial_text', ['next' => $days + 1]) }}</p>
          </li>
        @endif
        @foreach(['languages', 'checkin', 'branches'] as $fact)
          <li class="hp-facts__item">
            <p class="hp-facts__title">{{ __("homepage.facts.{$fact}_title") }}</p>
            <p class="hp-facts__text">{{ __("homepage.facts.{$fact}_text") }}</p>
          </li>
        @endforeach
      </ul>
    </div>
  </section>

  {{-- What the front desk stops doing by hand. #about / #why-us: old home anchors still land here. --}}
  <section class="hp-section" aria-labelledby="hp-desk-title">
    <span id="about" class="hp-anchor"></span><span id="why-us" class="hp-anchor"></span>
    <div class="hp-wrap hp-split">
      <div class="hp-split__aside">
        <h2 id="hp-desk-title" class="hp-h2">{{ __('homepage.front_desk.title') }}</h2>
        <p class="hp-lead">{{ __('homepage.front_desk.text') }}</p>
      </div>
      <ol class="hp-steps">
        @foreach(__('homepage.front_desk.items') as $i => $item)
          <li class="hp-steps__item">
            <span class="hp-steps__num">{{ sprintf('%02d', $i + 1) }}</span>
            <div>
              <h3 class="hp-steps__title">{{ $item['title'] }}</h3>
              <p class="hp-steps__text">{{ $item['text'] }}</p>
            </div>
          </li>
        @endforeach
      </ol>
    </div>
  </section>

  @include('home.product')

  @include('home.pricing')

  @include('home.compare')

  @include('home.faq')

  {{-- Book a live demo --}}
  <section id="book-demo" class="hp-section hp-section--tint" aria-labelledby="hp-book-title">
    <div class="hp-wrap hp-split hp-split--top">
      <div class="hp-split__aside">
        <h2 id="hp-book-title" class="hp-h2">{{ __('homepage.book.title') }}</h2>
        <p class="hp-lead">{{ __('homepage.book.text') }}</p>
        <dl class="hp-details" aria-label="{{ __('homepage.book.details_label') }}">
          <div><dt>{{ __('homepage.book.length') }}</dt><dd>{{ __('homepage.book.length_value') }}</dd></div>
          <div><dt>{{ __('homepage.book.with') }}</dt><dd>{{ __('homepage.book.with_value') }}</dd></div>
          <div><dt>{{ __('homepage.book.cost') }}</dt><dd>{{ __('homepage.book.cost_value') }}</dd></div>
        </dl>
        <p class="hp-small">{!! __('homepage.book.self_serve', ['link' => '<a href="'.e(route('demo.show', ['locale' => $currentLocale, 'source' => 'homepage_book'])).'" data-demo-placement="book">'.e(__('homepage.book.self_serve_link')).'</a>']) !!}</p>
      </div>
      <div class="hp-calendar">
        @if(filled(config('app.calendly_url')))
          <div
            class="calendly-inline-widget hp-calendar__widget"
            data-url="{{ config('app.calendly_url') }}"
            role="region"
            aria-label="{{ __('homepage.book.calendar_label') }}"
          ></div>
        @else
          <div class="hp-calendar__fallback">
            <p>{{ __('demo.unavailable') }}</p>
            <a href="#contact" class="hp-btn hp-btn--primary">{{ __('demo.contact_instead') }}</a>
          </div>
        @endif
      </div>
    </div>
  </section>

  @include('home.contact')

</div>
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
    // Contact form: same endpoint, fields and validation as before the redesign (POST /api/v1/contact,
    // App\Http\Requests\StoreContactUsRequest). Errors are tied to their fields with aria-describedby.
    document.addEventListener('DOMContentLoaded', function() {

        const contactForm = document.getElementById('contactForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const btnSpinner = document.getElementById('btnSpinner');

        if (contactForm) {
            contactForm.addEventListener('submit', function(e) {
                e.preventDefault();

                // Clear previous error messages
                clearErrors();

                // Disable submit button and show loading state
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
                btnText.textContent = @json(__('homepage.contact.sending'));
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
                    submitBtn.removeAttribute('aria-busy');
                    btnText.textContent = @json(__('homepage.contact.send'));
                    btnSpinner.classList.add('d-none');
                });
            });
        }

        /**
         * Clear all error messages
         */
        function clearErrors() {
            contactForm.querySelectorAll('.error-text').forEach(element => {
                element.textContent = '';
            });

            contactForm.querySelectorAll('.form-control').forEach(control => {
                control.classList.remove('is-invalid');
                control.removeAttribute('aria-invalid');
            });
        }

        /**
         * Display validation errors, then move focus to the first field that has one
         */
        function displayErrors(errors) {
            let first = null;
            for (const [field, messages] of Object.entries(errors)) {
                const errorElement = document.getElementById(`${field}-error`);
                const inputElement = document.getElementById(field);

                if (errorElement && messages.length > 0) {
                    errorElement.textContent = messages[0];
                }

                if (inputElement) {
                    inputElement.classList.add('is-invalid');
                    inputElement.setAttribute('aria-invalid', 'true');
                    first = first || inputElement;
                }
            }
            if (first) {
                first.focus();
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
                this.removeAttribute('aria-invalid');
            };
            input.addEventListener('input', clearFieldError);
            input.addEventListener('change', clearFieldError);
        });
    });
</script>
@include('partials.pricing-scripts')
<script src="{{ \App\Support\Asset::url('assets/js/home.js') }}" defer></script>
@endsection
