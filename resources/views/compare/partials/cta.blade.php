{{-- Conversion band: Try Interactive Demo · Book a Demo · Start Free Trial. $placement feeds analytics. --}}
<section class="cmp-cta section dark-background" aria-labelledby="cmp-cta-{{ $placement }}">
  <div class="container">
    <div class="cmp-cta-inner">
      <h2 id="cmp-cta-{{ $placement }}">{{ __('compare.cta.title') }}</h2>
      <p>{{ __('compare.cta.text') }}</p>
      <div class="cmp-cta-actions">
        <a href="{{ route('registration.show', ['locale' => $currentLocale]) }}" class="cmp-btn cmp-btn--primary">
          {{ $trialDays ? __('compare.cta.start_trial', ['days' => $trialDays]) : __('compare.cta.start_trial_generic') }}
          <i class="bi bi-arrow-right cmp-arrow" aria-hidden="true"></i>
        </a>
        <a href="{{ route('demo.show', ['locale' => $currentLocale, 'source' => 'compare_'.$placement]) }}" class="cmp-btn cmp-btn--secondary" data-demo-placement="compare_{{ $placement }}">
          <i class="bi bi-play-circle" aria-hidden="true"></i> {{ __('compare.cta.try_demo') }}
        </a>
        <a href="{{ route('home', ['locale' => $currentLocale]) }}#book-demo" class="cmp-btn cmp-btn--ghost" data-book-demo-placement="compare_{{ $placement }}">
          <i class="bi bi-calendar-event" aria-hidden="true"></i> {{ __('compare.cta.book_demo') }}
        </a>
      </div>
      <p class="cmp-cta-small">{{ __('compare.cta.no_payment') }}</p>
    </div>
  </div>
</section>
