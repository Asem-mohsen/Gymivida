{{-- One optional image upload on the gym step. Expects $type and $r (the draft). --}}
@php $hasPreview = !empty($r['media'][$type]['url']); @endphp
<div class="media-card {{ $hasPreview ? 'has-file' : '' }}" data-media-card="{{ $type }}">
  <div class="media-card-head">
    <strong>{{ __('registration.'.$type) }}</strong>
    <p>{{ __('registration.'.$type.'_hint') }}</p>
  </div>
  <label class="media-dropzone" for="media-input-{{ $type }}">
    <input
      id="media-input-{{ $type }}"
      type="file"
      accept="image/jpeg,image/png,image/webp,image/gif"
      data-media-type="{{ $type }}"
      @isset($describedBy) aria-describedby="{{ $describedBy }}" @endisset
    >
    <div class="media-dropzone-empty" @if($hasPreview) hidden @endif>
      <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
      <span class="media-drop-title">{{ __('registration.media_drop_title') }}</span>
      <span class="media-drop-hint">{{ __('registration.media_drop_hint') }}</span>
    </div>
    <div class="media-preview" id="preview-{{ $type }}" @if(!$hasPreview) hidden @endif>
      @if($hasPreview)
        <img src="{{ $r['media'][$type]['url'] }}" alt="{{ __('registration.'.$type) }}">
      @endif
    </div>
    <span class="media-status" data-media-status="{{ $type }}" hidden></span>
  </label>
  @isset($note)
    <small class="media-note" id="{{ $describedBy ?? '' }}">{{ $note }}</small>
  @endisset
  <button type="button" class="media-replace-btn" data-media-replace="{{ $type }}" @if(!$hasPreview) hidden @endif>
    {{ __('registration.media_replace') }}
  </button>
</div>
