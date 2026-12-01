{{-- Internal links: the other comparisons, pricing and FAQ. $current = seo key of this page (or null on the hub). --}}
<section class="cmp-related section" aria-labelledby="cmp-related-title">
  <div class="container">
    <h2 id="cmp-related-title" class="cmp-section-title">{{ $heading ?? __('compare.related_title') }}</h2>
    <div class="row g-4">
      @foreach(\App\Services\ComparisonService::PAGES as $key => $routeName)
        @continue($key === ($current ?? null))
        <div class="col-md-6 col-lg-4">
          <a class="cmp-card" href="{{ route($routeName, ['locale' => $currentLocale]) }}">
            <h3>{{ __('compare.cards.'.$key.'.title') }}</h3>
            <p>{{ __('compare.cards.'.$key.'.text') }}</p>
            <span class="cmp-card-link">{{ __('compare.see_comparison') }} <i class="bi bi-arrow-right cmp-arrow" aria-hidden="true"></i></span>
          </a>
        </div>
      @endforeach
      @if(!empty($current))
        <div class="col-md-6 col-lg-4">
          <div class="cmp-card cmp-card--links">
            <h3>{{ __('compare.hub.title') }}</h3>
            <ul>
              <li><a href="{{ route('compare.index', ['locale' => $currentLocale]) }}">{{ __('compare.hub.matrix_title') }}</a></li>
              <li><a href="{{ route('home', ['locale' => $currentLocale]) }}#pricing">{{ __('compare.see_pricing') }}</a></li>
              <li><a href="{{ route('faqs', ['locale' => $currentLocale]) }}">{{ __('compare.see_faq') }}</a></li>
            </ul>
          </div>
        </div>
      @endif
    </div>
  </div>
</section>
