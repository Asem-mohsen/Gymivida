{{-- Site footer, the same on every page (styles: public/assets/css/site-chrome.css) --}}
<footer id="footer" class="footer hp-footer">
  <div class="hp-footer__top">
    <div class="hp-footer__about">
      <p class="hp-footer__brand">Gymivida</p>
      <p class="hp-footer__tagline">{{ __('homepage.footer.tagline') }}</p>
      <div class="hp-footer__social">
        <a href="{{ config('app.gymivida_facebook') }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook" title="Facebook"><i class="bi bi-facebook" aria-hidden="true"></i></a>
        <a href="{{ config('app.gymivida_instagram') }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram" title="Instagram"><i class="bi bi-instagram" aria-hidden="true"></i></a>
        <a href="{{ config('app.gymivida_linkedin') }}" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn" title="LinkedIn"><i class="bi bi-linkedin" aria-hidden="true"></i></a>
      </div>
    </div>
    <nav class="hp-footer__nav" aria-label="{{ __('homepage.footer.product') }}">
      <a href="{{ route('registration.show', ['locale' => $currentLocale]) }}">{{ __('homepage.nav.register') }}</a>
      <a href="{{ route('pricing', ['locale' => $currentLocale]) }}">{{ __('nav.pricing') }}</a>
      <a href="{{ route('compare.index', ['locale' => $currentLocale]) }}">{{ __('homepage.footer.compare') }}</a>
      <a href="{{ route('faqs', ['locale' => $currentLocale]) }}">{{ __('nav.faq') }}</a>
      <a href="{{ \App\Support\Marketing\OutboundLink::url(str_replace('{locale}', $currentLocale, config('app.affiliate_url'))) }}" data-gv-out target="_blank" rel="noopener noreferrer">{{ __('nav.affiliate') }}</a>
    </nav>
    <nav class="hp-footer__nav" aria-label="{{ __('homepage.footer.legal') }}">
      <a href="{{ route('legal.index', ['locale' => $currentLocale]) }}">{{ __('nav.legal') }}</a>
      <a href="{{ route('terms', ['locale' => $currentLocale]) }}">{{ __('nav.terms') }}</a>
      <a href="{{ route('privacy', ['locale' => $currentLocale]) }}">{{ __('nav.privacy') }}</a>
      <a href="{{ route('terms', ['locale' => $currentLocale]) }}#refund-policy">{{ __('nav.refund_policy') }}</a>
      <a href="{{ route('legal.cookies', ['locale' => $currentLocale]) }}">{{ __('nav.cookies') }}</a>
      <a href="{{ route('legal.data_processing', ['locale' => $currentLocale]) }}">{{ __('legal.documents.data-processing.title') }}</a>
      <a href="{{ route('legal.data_retention', ['locale' => $currentLocale]) }}">{{ __('legal.documents.data-retention.breadcrumb') }}</a>
      <button type="button" class="footer-link-button" data-cookie-settings>{{ __('legal.cookie_banner.settings') }}</button>
    </nav>
  </div>
  <p class="hp-footer__legal">{{ __('homepage.footer.copyright') }}</p>
</footer>


<!-- Scroll Top -->
<a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

<!-- Vendor JS Files: all deferred (execute in order after parsing, before DOMContentLoaded) -->
{{-- Self-hosted (same file as code.jquery.com 3.7.1, SRI-verified): avoids an extra third-party connection --}}
<script src="{{ asset('assets/vendor/jquery/jquery-3.7.1.min.js') }}" defer></script>
<script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}" defer></script>
<script src="{{ asset('assets/vendor/aos/aos.js') }}" defer></script>
<script src="{{ asset('assets/js/toastr.min.js') }}" defer></script>
<!-- Main JS File -->
<script src="{{ \App\Support\Asset::url('assets/js/main.js') }}" defer></script>
<script src="{{ \App\Support\Asset::url('assets/js/analytics-events.js') }}" defer></script>

<script src="{{ \App\Support\Asset::url('assets/js/cookie-consent.js') }}" defer></script>

@include('components.cookie-consent')
@include('components.toastr')
