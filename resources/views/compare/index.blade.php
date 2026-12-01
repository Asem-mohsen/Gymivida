@extends('layout.master')

@section('seo_page', 'compare')
@section('body-class', 'compare-page')

@push('styles')
  <link href="{{ \App\Support\Asset::url('assets/css/compare.css') }}" rel="stylesheet">
@endpush

@section('content')
  @include('compare.partials.header', ['isHub' => true, 'title' => __('compare.hub.title'), 'intro' => __('compare.hub.intro')])

  @if($rows->isNotEmpty())
  <section class="cmp-summary section" aria-labelledby="cmp-summary-title">
    <div class="container">
      <h2 id="cmp-summary-title" class="cmp-section-title">{{ __('compare.hub.summary_title') }}</h2>
      <p class="cmp-section-text">{{ __('compare.hub.summary_text', ['total' => $rows->count()]) }}</p>
      <ul class="cmp-summary-list">
        @foreach(['available', 'partial', 'planned', 'not_supported'] as $value)
          @continue(empty($summary[$value]))
          <li class="cmp-summary-item cmp-summary-item--{{ $value }}">
            <span class="cmp-summary-count">{{ $summary[$value] }}</span>
            @include('compare.partials.status', ['status' => \App\Enums\ComparisonStatus::from($value)])
          </li>
        @endforeach
      </ul>
    </div>
  </section>
  @endif

  @include('compare.partials.related', ['current' => null, 'heading' => __('compare.hub.pages_title')])

  <section class="cmp-matrix section light-background" aria-labelledby="cmp-matrix-title">
    <div class="container">
      <h2 id="cmp-matrix-title" class="cmp-section-title">{{ __('compare.hub.matrix_title') }}</h2>
      <p class="cmp-section-text">{{ __('compare.hub.matrix_text') }}</p>
      @include('compare.partials.legend')
      @include('compare.partials.table', [
          'columns' => ['gymivida', 'spreadsheet', 'manual', 'traditional'],
          'compact' => true,
          'caption' => __('compare.hub.matrix_title'),
      ])
    </div>
  </section>

  <section class="cmp-method section" aria-labelledby="cmp-method-title">
    <div class="container cmp-narrow">
      <h2 id="cmp-method-title" class="cmp-section-title">{{ __('compare.hub.method_title') }}</h2>
      <p>{{ __('compare.hub.method_text') }}</p>
    </div>
  </section>

  @include('compare.partials.cta', ['placement' => 'hub'])
@endsection
