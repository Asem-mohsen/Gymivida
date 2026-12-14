@extends('layout.master')

@section('seo_page', 'pricing')

@section('body-class', 'pricing-page')

@section('content')
    <div class="page-title">
      <div class="breadcrumbs">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home', ['locale' => $currentLocale]) }}"><i class="bi bi-house"></i> {{ __('nav.home') }}</a></li>
            <li class="breadcrumb-item active current">{{ __('pricing.breadcrumb') }}</li>
          </ol>
        </nav>
      </div>

      <div class="title-wrapper">
        <h1>{{ __('pricing.page_title') }}</h1>
        <p>{{ __('pricing.page_intro') }}</p>
      </div>
    </div>

    @include('partials.pricing', ['showSectionTitle' => false])

    <section class="section pricing-page-faq-link">
      <div class="container text-center">
        <p class="mb-0">
          {{ __('pricing.page_faq_hint') }}
          <a href="{{ route('faqs', ['locale' => $currentLocale]) }}" class="text-decoration-underline fw-semibold">{{ __('faq.view_all') }}</a>
        </p>
      </div>
    </section>
@endsection

@section('scripts')
@include('partials.pricing-scripts')
@endsection
