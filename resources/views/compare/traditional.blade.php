@extends('layout.master')

@section('seo_page', 'compare_traditional')
@section('body-class', 'compare-page')

@push('styles')
  <link href="{{ \App\Support\Asset::url('assets/css/compare.css') }}" rel="stylesheet">
@endpush

@section('content')
  @include('compare.partials.header', ['title' => __('compare.traditional.title'), 'intro' => __('compare.traditional.intro')])

  <section class="cmp-two section" aria-labelledby="cmp-two-title">
    <div class="container">
      <h2 id="cmp-two-title" class="cmp-section-title">{{ __('compare.traditional.two_title') }}</h2>
      <div class="row g-4">
        <div class="col-md-6">
          <div class="cmp-feature">
            <i class="bi bi-journal-text" aria-hidden="true"></i>
            <h3>{{ __('compare.traditional.manual_title') }}</h3>
            <p>{{ __('compare.traditional.manual_text') }}</p>
          </div>
        </div>
        <div class="col-md-6">
          <div class="cmp-feature">
            <i class="bi bi-pc-display" aria-hidden="true"></i>
            <h3>{{ __('compare.traditional.software_title') }}</h3>
            <p>{{ __('compare.traditional.software_text') }}</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="cmp-detail section light-background" aria-labelledby="cmp-table-title">
    <div class="container">
      <h2 id="cmp-table-title" class="cmp-section-title">{{ __('compare.traditional.table_title') }}</h2>
      <p class="cmp-section-text">{{ __('compare.traditional.table_text') }}</p>
      @include('compare.partials.legend')
      @include('compare.partials.table', ['columns' => ['gymivida', 'manual', 'traditional'], 'caption' => __('compare.traditional.title')])
    </div>
  </section>

  <section class="cmp-diffs section" aria-labelledby="cmp-diff-title">
    <div class="container">
      <h2 id="cmp-diff-title" class="cmp-section-title">{{ __('compare.traditional.diff_title') }}</h2>
      @include('compare.partials.features', ['items' => __('compare.traditional.diffs')])
      <div class="cmp-narrow cmp-prose-block">
        <h2 class="cmp-section-title">{{ __('compare.traditional.switch_title') }}</h2>
        <p>{{ __('compare.traditional.switch_text') }}</p>
      </div>
    </div>
  </section>

  @include('compare.partials.cta', ['placement' => 'traditional'])
  @include('compare.partials.related', ['current' => 'compare_traditional'])
@endsection
