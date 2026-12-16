{{-- Branded 404 for every "not found": unknown URLs (Route::fallback in routes/web.php, so
     they run through the web middleware and follow the URL's language) and abort(404). --}}
@extends('layout.master')

@section('title', __('common.not_found.title'))
@section('meta_description', __('common.not_found.body'))
@section('robots', 'noindex')

@section('content')
<section class="not-found section">
  <div class="container text-center py-5">
    <p class="not-found-code display-1 fw-bold mb-2" aria-hidden="true">404</p>
    <h1 class="mb-3">{{ __('common.not_found.heading') }}</h1>
    <p class="lead mb-4">{{ __('common.not_found.body') }}</p>
    <div class="d-flex flex-wrap justify-content-center gap-3">
      <a href="{{ route('home', ['locale' => $currentLocale]) }}" class="btn btn-outline-secondary">{{ __('common.not_found.home') }}</a>
      <a href="{{ route('demo.show', ['locale' => $currentLocale]) }}" class="btn btn-outline-secondary">{{ __('interactive_demo.cta') }}</a>
      <a href="{{ route('registration.show', ['locale' => $currentLocale]) }}" class="btn btn-primary">{{ __('registration.nav_register') }}</a>
    </div>
  </div>
</section>
@endsection
