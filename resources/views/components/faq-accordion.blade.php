@props([
    'faqs',
    'products',
    'accordionId' => 'faqAccordion',
    // 3 under a section H2 (homepage); 2 where the questions sit directly under the page H1
    'headingLevel' => 3,
])

<div class="faq-list-wrapper">
  <div class="accordion faq-accordion" id="{{ $accordionId }}">
  @foreach($faqs as $index => $faq)
    @php
      $headingId = $accordionId . '-h' . $faq->id;
      $collapseId = $accordionId . '-c' . $faq->id;
    @endphp
    <div class="accordion-item">
      <h{{ $headingLevel }} class="accordion-header" id="{{ $headingId }}">
        <button
          class="accordion-button {{ $index > 0 ? 'collapsed' : '' }}"
          type="button"
          data-bs-toggle="collapse"
          data-bs-target="#{{ $collapseId }}"
          aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
          aria-controls="{{ $collapseId }}"
        >
          <span class="faq-q-icon" aria-hidden="true"><i class="bi bi-chat-square-text"></i></span>
          <span class="faq-q-text">{{ $faq->questionForLocale() }}</span>
        </button>
      </h{{ $headingLevel }}>
      <div
        id="{{ $collapseId }}"
        class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}"
        aria-labelledby="{{ $headingId }}"
        data-bs-parent="#{{ $accordionId }}"
      >
        <div class="accordion-body">
          @include('partials.faq-answer', ['faq' => $faq, 'products' => $products])
        </div>
      </div>
    </div>
  @endforeach
  </div>
</div>
