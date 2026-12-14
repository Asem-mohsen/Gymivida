@extends('layout.master')

@section('seo_page', $seoPage)

@section('body-class', 'legal-page legal-'.$slug)

@section('content')
    <div class="page-title">
      <div class="breadcrumbs">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home', ['locale' => $currentLocale]) }}"><i class="bi bi-house"></i> {{ __('nav.home') }}</a></li>
            <li class="breadcrumb-item"><a href="{{ route('legal.index', ['locale' => $currentLocale]) }}">{{ __('legal.center_breadcrumb') }}</a></li>
            <li class="breadcrumb-item active current">{{ __("legal.documents.$slug.breadcrumb") }}</li>
          </ol>
        </nav>
      </div>

      <div class="title-wrapper">
        <h1>{{ __("legal.documents.$slug.title") }}</h1>
        <p>{{ __("legal.documents.$slug.intro") }}</p>
      </div>
    </div>

    <section class="legal-doc section">
      <div class="container">
        <div class="row">
          <div class="col-lg-9 mx-auto">

            <p class="legal-meta">
              <span>{{ __('legal.version') }} {{ $meta['version'] }}</span>
              <span>{{ __('legal.last_updated') }}: <time datetime="{{ $meta['updated'] }}">{{ $updated }}</time></span>
            </p>

            @if(count($document['toc']) > 2)
              <nav class="legal-toc" aria-label="{{ __('legal.on_this_page') }}">
                <details open>
                  <summary>{{ __('legal.on_this_page') }}</summary>
                  {{-- Headings already carry their own numbers --}}
                  <ul>
                    @foreach($document['toc'] as $item)
                      <li><a href="#{{ $item['id'] }}">{{ $item['title'] }}</a></li>
                    @endforeach
                  </ul>
                </details>
              </nav>
            @endif

            <article class="legal-body">
              {!! $document['html'] !!}
            </article>

            <p class="legal-contact">{{ __('legal.questions', ['email' => config('app.pyraven_email')]) }}</p>

            <nav class="legal-others" aria-label="{{ __('legal.other_documents') }}">
              <h2>{{ __('legal.other_documents') }}</h2>
              <ul>
                @foreach(\App\Support\LegalDocuments::DOCUMENTS as $other => $otherMeta)
                  @continue($other === $slug)
                  <li><a href="{{ \App\Support\LegalDocuments::url($other, $currentLocale) }}"><i class="bi {{ $otherMeta['icon'] }}" aria-hidden="true"></i> {{ __("legal.documents.$other.title") }}</a></li>
                @endforeach
              </ul>
            </nav>

          </div>
        </div>
      </div>
    </section>
@endsection
