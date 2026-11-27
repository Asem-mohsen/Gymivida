@props(['slug', 'alt'])
@php
  // Real system screenshots (fake demo data) in public/assets/img/portfolio/system/,
  // one set per language, 16:9 at 800w and 1600w.
  $lang = app()->getLocale() === 'ar' ? 'ar' : 'en';
  $small = asset("assets/img/portfolio/system/gymivida-{$slug}-{$lang}-800.webp");
  $large = asset("assets/img/portfolio/system/gymivida-{$slug}-{$lang}-1600.webp");
@endphp
<img
  src="{{ $small }}"
  srcset="{{ $small }} 800w, {{ $large }} 1600w"
  sizes="(min-width: 1400px) 640px, (min-width: 992px) 45vw, (min-width: 768px) 50vw, 100vw"
  alt="{{ $alt }}"
  class="img-fluid"
  width="1600"
  height="900"
  loading="lazy"
  decoding="async"
>
<div class="project-overlay">
  <div class="overlay-content">
    <a href="{{ $large }}" class="view-project glightbox" data-gallery="system-preview" aria-label="{{ __('system.view_full_image') }}">
      <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
    </a>
  </div>
</div>
