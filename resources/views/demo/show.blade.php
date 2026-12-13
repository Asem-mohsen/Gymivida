@extends('layout.master')

@section('seo_page', 'demo')

@section('body-class', 'demo-page-body')

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\Asset::url('assets/css/demo.css') }}">
@endpush

@section('content')
@php
  $errorType = session('demo_error');
  $errorMessage = session('demo_error_message') ?: ($errorType === 'expired' ? __('interactive_demo.errors.expired') : null);
  $bullets = [
    ['icon' => 'bi-people', 'key' => 'members'],
    ['icon' => 'bi-calendar-check', 'key' => 'attendance'],
    ['icon' => 'bi-graph-up-arrow', 'key' => 'revenue'],
    ['icon' => 'bi-diagram-3', 'key' => 'branches'],
  ];
  $fieldError = fn (string $field) => $errors->first($field);
@endphp

<div class="page-title">
  <div class="breadcrumbs">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('home', ['locale' => $locale]) }}"><i class="bi bi-house"></i> {{ __('nav.home') }}</a></li>
        <li class="breadcrumb-item active current">{{ __('interactive_demo.cta') }}</li>
      </ol>
    </nav>
  </div>
</div>

<section class="demo-page section">
  <div class="container">

    <div class="demo-layout">
      <div class="demo-intro">
        <span class="demo-eyebrow">{{ __('interactive_demo.eyebrow') }}</span>
        <h1>{{ __('interactive_demo.headline') }}</h1>
        <p class="demo-subcopy">{{ __('interactive_demo.subcopy') }}</p>
      </div>

      <div class="demo-features">
        <h2 class="demo-see-title">{{ __('interactive_demo.see_title') }}</h2>
        <ul class="demo-bullets">
          @foreach($bullets as $bullet)
            <li>
              <span class="demo-bullet-icon" aria-hidden="true"><i class="bi {{ $bullet['icon'] }}"></i></span>
              <span>
                <strong>{{ __('interactive_demo.bullet_'.$bullet['key'].'_title') }}</strong>
                <span>{{ __('interactive_demo.bullet_'.$bullet['key'].'_text') }}</span>
              </span>
            </li>
          @endforeach
        </ul>
      </div>

      <div class="demo-card">
        @if($options === null)
          <div class="demo-unavailable" role="status">
            <i class="bi bi-cloud-slash" aria-hidden="true"></i>
            <h2>{{ __('interactive_demo.unavailable_title') }}</h2>
            <p>{{ __('interactive_demo.unavailable_text') }}</p>
            <a href="{{ route('registration.show', ['locale' => $locale]) }}" class="demo-submit">{{ __('interactive_demo.trial_link_action') }}</a>
          </div>
        @else
          <h2 class="demo-form-title">{{ __('interactive_demo.form_title') }}</h2>
          <p class="demo-form-hint">{{ __('interactive_demo.form_hint') }}</p>

          <div class="demo-alert" id="demo-alert" role="alert" @if(! $errorMessage) hidden @endif>{{ $errorMessage }}</div>

          <form id="demo-form" class="demo-form" method="POST" action="{{ route('demo.store', ['locale' => $locale]) }}" novalidate>
            @csrf
            <input type="hidden" name="source" value="{{ old('source', $source) }}">
            {{-- Honeypot: hidden from people, filled by bots --}}
            <div class="demo-hp" aria-hidden="true">
              <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>

            <div class="demo-field">
              <label for="demo-gym-name">{{ __('interactive_demo.gym_name') }}</label>
              <input type="text" id="demo-gym-name" name="gym_name" value="{{ old('gym_name') }}" required minlength="2" maxlength="80" autocomplete="organization" placeholder="{{ __('interactive_demo.gym_name_placeholder') }}" @class(['is-invalid' => $fieldError('gym_name')]) aria-describedby="demo-gym-name-error" @if($fieldError('gym_name')) aria-invalid="true" @endif>
              <small class="field-error" id="demo-gym-name-error" data-error-for="gym_name" data-message="{{ __('interactive_demo.errors.gym_name') }}">{{ $fieldError('gym_name') }}</small>
            </div>

            <div class="demo-field">
              <label for="demo-visitor-name">{{ __('interactive_demo.visitor_name') }}</label>
              <input type="text" id="demo-visitor-name" name="visitor_name" value="{{ old('visitor_name') }}" required minlength="2" maxlength="80" autocomplete="name" placeholder="{{ __('interactive_demo.visitor_name_placeholder') }}" @class(['is-invalid' => $fieldError('visitor_name')]) aria-describedby="demo-visitor-name-error" @if($fieldError('visitor_name')) aria-invalid="true" @endif>
              <small class="field-error" id="demo-visitor-name-error" data-error-for="visitor_name" data-message="{{ __('interactive_demo.errors.visitor_name') }}">{{ $fieldError('visitor_name') }}</small>
            </div>

            <div class="demo-field">
              <label for="demo-country">{{ __('interactive_demo.country') }}</label>
              <select id="demo-country" name="country" required @class(['is-invalid' => $fieldError('country')]) aria-describedby="demo-country-error" @if($fieldError('country')) aria-invalid="true" @endif>
                <option value="">{{ __('interactive_demo.country_placeholder') }}</option>
                @foreach($countries as $country)
                  <option value="{{ $country['code'] }}" @selected(old('country') === $country['code'])>{{ $country['name'] }}</option>
                @endforeach
              </select>
              <small class="field-error" id="demo-country-error" data-error-for="country" data-message="{{ __('interactive_demo.errors.country') }}">{{ $fieldError('country') }}</small>
            </div>


            <button type="submit" class="demo-submit" id="demo-submit">
              <span class="demo-submit-spinner" aria-hidden="true"></span>
              <span class="demo-submit-label" data-idle="{{ __('interactive_demo.submit') }}" data-busy="{{ __('interactive_demo.submitting') }}">{{ __('interactive_demo.submit') }}</span>
              <i class="bi bi-arrow-right demo-submit-arrow" aria-hidden="true"></i>
            </button>

            <p class="demo-small-print"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ __('interactive_demo.small_print', ['hours' => $sessionHours]) }}</p>
            <p class="form-privacy-notice">{!! __('legal.form_notice', ['privacy' => '<a href="'.e(route('privacy', ['locale' => $locale])).'">'.e(__('legal.privacy_link')).'</a>']) !!}</p>
          </form>
        @endif

        <p class="demo-trial-link">
          {{ __('interactive_demo.trial_link', ['days' => $trialDays]) }}
          <a href="{{ route('registration.show', ['locale' => $locale]) }}">{{ __('interactive_demo.trial_link_action') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </p>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
window.GymDemo = {
  errorType: @json($errorType),
  formAvailable: @json($options !== null),
  i18n: {
    checkFields: @json(__('interactive_demo.errors.check_fields')),
    generic: @json(__('interactive_demo.errors.generic')),
    network: @json(__('interactive_demo.errors.network')),
  }
};
</script>
<script src="{{ \App\Support\Asset::url('assets/js/demo.js') }}" defer></script>
@endpush
