{{-- Page title + visible breadcrumbs (BreadcrumbList JSON-LD comes from SeoService). --}}
<div class="page-title">
  <div class="breadcrumbs">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('home', ['locale' => $currentLocale]) }}"><i class="bi bi-house" aria-hidden="true"></i> {{ __('nav.home') }}</a></li>
        @if(!empty($isHub))
          <li class="breadcrumb-item active current" aria-current="page">{{ __('compare.breadcrumb') }}</li>
        @else
          <li class="breadcrumb-item"><a href="{{ route('compare.index', ['locale' => $currentLocale]) }}">{{ __('compare.breadcrumb') }}</a></li>
          <li class="breadcrumb-item active current" aria-current="page">{{ $title }}</li>
        @endif
      </ol>
    </nav>
  </div>

  <div class="title-wrapper">
    <h1>{{ $title }}</h1>
    <p>{{ $intro }}</p>
  </div>
</div>
