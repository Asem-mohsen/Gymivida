@if(request()->routeIs('home'))
{{-- Home page footer (canvas). Every other page keeps the footer in @else. --}}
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
@else
<footer id="footer" class="footer dark-background">

  <div class="container footer-top">
    <div class="row gy-4">
      
      <div class="col-lg-5 col-md-12 footer-about">
        <a href="{{ route('home', ['locale' => $currentLocale]) }}" class="logo d-flex align-items-center">
          <span class="sitename">Gymivida</span>
        </a>
        <p>{{ __('common.footer_tagline') }}</p>
        <div class="social-links d-flex mt-4">
          {{-- <a href="#" aria-label="Twitter" title="Twitter"><i class="bi bi-twitter-x" aria-hidden="true"></i></a> --}}
          <a href="{{ config('app.gymivida_facebook') }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook" title="Facebook"><i class="bi bi-facebook" aria-hidden="true"></i></a>
          <a href="{{ config('app.gymivida_instagram') }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram" title="Instagram"><i class="bi bi-instagram" aria-hidden="true"></i></a>
          <a href="{{ config('app.gymivida_linkedin') }}" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn" title="LinkedIn"><i class="bi bi-linkedin" aria-hidden="true"></i></a>
        </div>
      </div>

      <div class="col-lg-2 col-6 footer-links">
        <p class="footer-heading">{{ __('common.footer_quick_links') }}</p>
        <ul>
          <li><a href="{{ route('home', ['locale' => $currentLocale]) }}">{{ __('nav.home') }}</a></li>
          <li><a href="{{ route('registration.show', ['locale' => $currentLocale]) }}">{{ __('registration.page_title') }}</a></li>
          <li><a href="{{ \App\Support\Marketing\OutboundLink::url(str_replace('{locale}', $currentLocale, config('app.affiliate_url'))) }}" data-gv-out target="_blank" rel="noopener noreferrer">{{__('nav.affiliate')}}</a></li>
          <li><a href="{{ route('pricing', ['locale' => $currentLocale]) }}">{{ __('nav.pricing') }}</a></li>
          <li><a href="{{ route('faqs', ['locale' => $currentLocale]) }}">{{ __('nav.faq') }}</a></li>
          <li><a href="{{ route('compare.index', ['locale' => $currentLocale]) }}">{{ __('compare.hub.title') }}</a></li>
        </ul>
      </div>

      <div class="col-lg-2 col-6 footer-links">
        <p class="footer-heading">{{ __('common.footer_legal') }}</p>
        <ul>
          <li><a href="{{ route('legal.index', ['locale' => $currentLocale]) }}">{{ __('nav.legal') }}</a></li>
          <li><a href="{{ route('terms', ['locale' => $currentLocale]) }}">{{ __('nav.terms') }}</a></li>
          <li><a href="{{ route('terms', ['locale' => $currentLocale]) }}#refund-policy">{{ __('nav.refund_policy') }}</a></li>
          <li><a href="{{ route('privacy', ['locale' => $currentLocale]) }}">{{ __('nav.privacy') }}</a></li>
          <li><a href="{{ route('legal.cookies', ['locale' => $currentLocale]) }}">{{ __('nav.cookies') }}</a></li>
          <li><a href="{{ route('legal.data_processing', ['locale' => $currentLocale]) }}">{{ __('legal.documents.data-processing.title') }}</a></li>
          <li><a href="{{ route('legal.data_retention', ['locale' => $currentLocale]) }}">{{ __('legal.documents.data-retention.breadcrumb') }}</a></li>
          <li><button type="button" class="footer-link-button" data-cookie-settings>{{ __('legal.cookie_banner.settings') }}</button></li>
        </ul>
      </div>

      <div class="col-lg-3 col-md-12 footer-contact text-center text-md-start">
        <p class="footer-heading">{{ __('common.footer_contact_us') }}</p>
        <p>{{ __('common.footer_address_line1') }}</p>
        <p>{{ __('common.footer_address_line2') }}</p>
        <p class="mt-4"><strong>{{ __('common.footer_phone') }}:</strong> <span>{{ config('app.gymivida_phone') }}</span></p>
        <p><strong>{{ __('common.footer_email') }}:</strong> <span>{{ config('app.gymivida_email') }}</span></p>
      </div>

    </div>
  </div>

  <div class="container copyright text-center mt-4">
    <p>© <span>{{ __('common.footer_copyright') }}</span> <strong class="px-1 sitename">{{ config('app.name') }}</strong> <span>{{ __('common.footer_all_rights') }}</span></p>
    <p class="small mb-0">{{ __('common.footer_operator') }}</p>
  </div>
</footer>
@endif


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
