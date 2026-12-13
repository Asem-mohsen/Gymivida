@extends('layout.master')

@section('seo_page', 'legal')

@section('body-class', 'legal-page legal-index')

@section('content')
    <div class="page-title">
      <div class="breadcrumbs">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home', ['locale' => $currentLocale]) }}"><i class="bi bi-house"></i> {{ __('nav.home') }}</a></li>
            <li class="breadcrumb-item active current">{{ __('legal.center_breadcrumb') }}</li>
          </ol>
        </nav>
      </div>

      <div class="title-wrapper">
        <h1>{{ __('legal.center_title') }}</h1>
        <p>{{ __('legal.center_intro') }}</p>
      </div>
    </div>

    <section class="legal-doc section">
      <div class="container">
        <div class="row">
          <div class="col-lg-9 mx-auto">
            <ul class="legal-cards">
              @foreach(\App\Support\LegalDocuments::DOCUMENTS as $slug => $meta)
                <li>
                  <a href="{{ \App\Support\LegalDocuments::url($slug, $currentLocale) }}">
                    <i class="bi {{ $meta['icon'] }}" aria-hidden="true"></i>
                    <span class="legal-card-title">{{ __("legal.documents.$slug.title") }}</span>
                    <span class="legal-card-intro">{{ __("legal.documents.$slug.intro") }}</span>
                    <span class="legal-card-meta">{{ __('legal.version') }} {{ $meta['version'] }} · {{ __('legal.last_updated') }}: {{ \App\Support\LegalDocuments::updatedLabel($slug, $currentLocale) }}</span>
                  </a>
                </li>
              @endforeach
            </ul>

            <div class="legal-member-note">
              <p>{{ __('legal.member_notice') }}</p>
              <p>
                <a href="{{ \App\Support\Marketing\OutboundLink::url('/terms') }}" data-gv-out target="_blank" rel="noopener">{{ __('legal.member_terms') }}</a>
                ·
                <a href="{{ \App\Support\Marketing\OutboundLink::url('/privacy-policy') }}" data-gv-out target="_blank" rel="noopener">{{ __('legal.member_privacy') }}</a>
              </p>
            </div>

            <p class="legal-contact">{{ __('legal.questions', ['email' => config('app.pyraven_email')]) }}</p>
          </div>
        </div>
      </div>
    </section>
@endsection
