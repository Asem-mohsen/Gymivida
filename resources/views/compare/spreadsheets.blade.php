@extends('layout.master')

@section('seo_page', 'compare_spreadsheets')
@section('body-class', 'compare-page')

@push('styles')
  <link href="{{ \App\Support\Asset::url('assets/css/compare.css') }}" rel="stylesheet">
@endpush

@section('content')
  @include('compare.partials.header', ['title' => __('compare.spreadsheets.title'), 'intro' => __('compare.spreadsheets.intro')])

  <section class="cmp-pains section" aria-labelledby="cmp-pains-title">
    <div class="container">
      <h2 id="cmp-pains-title" class="cmp-section-title">{{ __('compare.spreadsheets.pains_title') }}</h2>
      @include('compare.partials.features', ['items' => __('compare.spreadsheets.pains')])
    </div>
  </section>

  <section class="cmp-detail section light-background" aria-labelledby="cmp-table-title">
    <div class="container">
      <h2 id="cmp-table-title" class="cmp-section-title">{{ __('compare.spreadsheets.table_title') }}</h2>
      <p class="cmp-section-text">{{ __('compare.spreadsheets.table_text') }}</p>
      @include('compare.partials.legend', ['statuses' => ['available', 'partial', 'planned', 'not_supported']])
      @include('compare.partials.table', ['columns' => ['gymivida', 'spreadsheet'], 'caption' => __('compare.spreadsheets.title')])
    </div>
  </section>

  <section class="cmp-prose section" aria-labelledby="cmp-enough-title">
    <div class="container cmp-narrow">
      <h2 id="cmp-enough-title" class="cmp-section-title">{{ __('compare.spreadsheets.enough_title') }}</h2>
      <p>{{ __('compare.spreadsheets.enough_text') }}</p>
      <h2 class="cmp-section-title">{{ __('compare.spreadsheets.switch_title') }}</h2>
      <p>{{ __('compare.spreadsheets.switch_text') }}</p>
    </div>
  </section>

  @include('compare.partials.cta', ['placement' => 'spreadsheets'])
  @include('compare.partials.related', ['current' => 'compare_spreadsheets'])
@endsection
