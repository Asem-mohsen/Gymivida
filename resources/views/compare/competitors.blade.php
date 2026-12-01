@extends('layout.master')

@section('seo_page', 'compare_competitors')
@section('body-class', 'compare-page')

@push('styles')
  <link href="{{ \App\Support\Asset::url('assets/css/compare.css') }}" rel="stylesheet">
@endpush

@php
    // The trial card states the real trial length from the active plans, or a generic line if none.
    $diffs = collect(__('compare.competitors.diffs'))->map(function ($item) use ($trialDays) {
        if (str_contains($item['text'], ':days')) {
            $item['text'] = $trialDays
                ? str_replace(':days', (string) $trialDays, $item['text'])
                : __('compare.competitors.diff_trial_generic');
        }

        return $item;
    })->all();
@endphp

@section('content')
  @include('compare.partials.header', ['title' => __('compare.competitors.title'), 'intro' => __('compare.competitors.intro')])

  <section class="cmp-diffs section" aria-labelledby="cmp-diff-title">
    <div class="container">
      <h2 id="cmp-diff-title" class="cmp-section-title">{{ __('compare.competitors.diff_title') }}</h2>
      @include('compare.partials.features', ['items' => $diffs])
    </div>
  </section>

  <section class="cmp-detail section light-background" aria-labelledby="cmp-table-title">
    <div class="container">
      <h2 id="cmp-table-title" class="cmp-section-title">{{ __('compare.competitors.table_title') }}</h2>
      <p class="cmp-section-text">{{ __('compare.competitors.table_text') }}</p>
      @include('compare.partials.legend', ['statuses' => ['available', 'partial', 'planned', 'not_supported']])
      @include('compare.partials.table', ['columns' => ['gymivida'], 'mode' => 'questions', 'caption' => __('compare.competitors.table_title')])
    </div>
  </section>

  <section class="cmp-prose section" aria-labelledby="cmp-why-title">
    <div class="container cmp-narrow">
      <h2 id="cmp-why-title" class="cmp-section-title">{{ __('compare.competitors.why_title') }}</h2>
      <p>{{ __('compare.competitors.why_text') }}</p>

      <h2 class="cmp-section-title">{{ __('compare.competitors.fit_title') }}</h2>
      <p>{{ __('compare.competitors.fit_text') }}</p>
      <ul class="cmp-fit-list">
        @foreach(__('compare.competitors.fit_items') as $item)
          <li>{{ $item }}</li>
        @endforeach
      </ul>
    </div>
  </section>

  @include('compare.partials.cta', ['placement' => 'competitors'])
  @include('compare.partials.related', ['current' => 'compare_competitors'])
@endsection
