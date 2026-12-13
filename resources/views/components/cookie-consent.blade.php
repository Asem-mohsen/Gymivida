{{-- Cookie consent banner. Hidden until assets/js/cookie-consent.js finds no saved choice,
     or the visitor presses "Cookie settings" in the footer. Choice cookie: gv_consent. --}}
<div id="cookie-consent" class="cookie-consent" role="dialog" aria-live="polite" aria-labelledby="cookie-consent-title" aria-describedby="cookie-consent-text" hidden>
  <div class="cookie-consent-body">
    <p id="cookie-consent-title" class="cookie-consent-title">{{ __('legal.cookie_banner.title') }}</p>
    <p id="cookie-consent-text" class="cookie-consent-text">
      {{ __('legal.cookie_banner.text') }}
      <a href="{{ route('legal.cookies', ['locale' => $currentLocale]) }}">{{ __('legal.cookie_banner.policy') }}</a>
    </p>
  </div>
  <div class="cookie-consent-actions">
    <button type="button" class="cookie-btn cookie-btn-secondary" data-cookie-choice="denied">{{ __('legal.cookie_banner.reject') }}</button>
    <button type="button" class="cookie-btn cookie-btn-primary" data-cookie-choice="granted">{{ __('legal.cookie_banner.accept') }}</button>
  </div>
</div>
