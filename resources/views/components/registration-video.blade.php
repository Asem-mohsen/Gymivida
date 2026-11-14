@props(['variant' => 'icon'])

@php
    $videoLocale = app()->getLocale() === 'ar' ? 'AR' : 'EN';
    $videoPath = 'assets/video/registration/Gymivida_' . $videoLocale . '_Final.mp4';
    $videoVersion = file_exists(public_path($videoPath)) ? filemtime(public_path($videoPath)) : null;
    $videoUrl = asset($videoPath) . ($videoVersion ? '?v=' . $videoVersion : '');
@endphp

@if($variant === 'button')
    <button type="button" {{ $attributes->merge(['class' => 'registration-video-trigger registration-video-trigger--button']) }}
            data-bs-toggle="modal" data-bs-target="#registrationVideoModal">
        <span class="registration-video-trigger__icon" aria-hidden="true"><i class="bi bi-play-fill"></i></span>
        <span>{{ __('registration.watch_video') }}</span>
    </button>
@else
    <button type="button" {{ $attributes->merge(['class' => 'registration-video-trigger registration-video-trigger--icon']) }}
            data-bs-toggle="modal" data-bs-target="#registrationVideoModal"
            aria-label="{{ __('registration.watch_video') }}" title="{{ __('registration.watch_video') }}">
        <span class="registration-video-trigger__icon" aria-hidden="true"><i class="bi bi-play-fill"></i></span>
        <span class="registration-video-trigger__label">{{ __('registration.watch_video_short') }}</span>
    </button>
@endif

@once
@push('styles')
<style>
  .registration-video-trigger {
    display: inline-flex;
    align-items: center;
    gap: .6rem;
    background: none;
    border: 0;
    padding: 0;
    color: var(--heading-color, #000);
    font-weight: 500;
    cursor: pointer;
    transition: color .3s ease;
  }
  .registration-video-trigger:hover,
  .registration-video-trigger:focus-visible { color: var(--accent-color, #313131); }
  .registration-video-trigger__icon {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: var(--accent-color, #313131);
    color: var(--contrast-color, #fff);
    font-size: 1.6rem;
    box-shadow: 0 4px 15px color-mix(in srgb, var(--accent-color, #313131), transparent 75%);
    transition: transform .3s ease;
  }
  .registration-video-trigger__icon i { margin-left: 3px; line-height: 1; }
  .registration-video-trigger__icon::after {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: 50%;
    border: 2px solid var(--accent-color, #313131);
    animation: registration-video-pulse 2s ease-out infinite;
  }
  .registration-video-trigger:hover .registration-video-trigger__icon { transform: scale(1.08); }
  @keyframes registration-video-pulse {
    0% { transform: scale(1); opacity: .6; }
    100% { transform: scale(1.6); opacity: 0; }
  }
  @media (prefers-reduced-motion: reduce) {
    .registration-video-trigger__icon::after { animation: none; display: none; }
  }
  .registration-video-trigger--button {
    margin-top: 1rem;
    font-size: 1rem;
  }
  .registration-video-trigger--button .registration-video-trigger__icon { width: 40px; height: 40px; font-size: 1.35rem; }
  #registrationVideoModal .modal-content { background: #000; border: 0; border-radius: 12px; overflow: hidden; }
  #registrationVideoModal .modal-header { border: 0; padding: .5rem .75rem; background: #000; color: #fff; }
  #registrationVideoModal .modal-title { font-size: 1rem; color: #fff; }
  #registrationVideoModal .btn-close { filter: invert(1); margin: 0; margin-inline-start: auto; }
  #registrationVideoModal video { display: block; width: 100%; max-height: 80vh; background: #000; }
</style>
@endpush

@push('scripts')
<div class="modal fade" id="registrationVideoModal" tabindex="-1" aria-labelledby="registrationVideoModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="registrationVideoModalLabel">{{ __('registration.video_title') }}</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('registration.close') }}"></button>
      </div>
      <video id="registrationVideoPlayer" controls playsinline preload="none" data-src="{{ $videoUrl }}">
        {{ __('registration.video_unsupported') }}
      </video>
    </div>
  </div>
</div>
<script>
  (function () {
    var modal = document.getElementById('registrationVideoModal');
    var video = document.getElementById('registrationVideoPlayer');
    if (!modal || !video) return;
    modal.addEventListener('shown.bs.modal', function () {
      if (!video.getAttribute('src')) {
        video.setAttribute('src', video.dataset.src);
      }
      var p = video.play();
      if (p && typeof p.catch === 'function') p.catch(function () {});
    });
    modal.addEventListener('hide.bs.modal', function () {
      video.pause();
    });
  })();
</script>
@endpush
@endonce
