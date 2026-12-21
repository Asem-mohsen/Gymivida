{{--
  Home FAQ: the 8 questions of the canvas (lang/{locale}/homepage.php faq.questions) with the FAQ
  table's answers (App\Support\HomeFaqs, partials/faq-answer as on /faq). Accordion, one open at a
  time, first open: public/assets/js/home.js. #faqs: the old home anchor still lands here.
--}}
@if($homeFaqs->isNotEmpty())
<section id="faq" class="hp-section" aria-labelledby="hp-faq-title">
  <span id="faqs" class="hp-anchor"></span>
  <div class="hp-wrap hp-split">
    <div class="hp-split__aside">
      <h2 id="hp-faq-title" class="hp-h2">{{ __('homepage.faq.title') }}</h2>
      <p class="hp-lead">{!! __('homepage.faq.text', [
          'all' => '<a href="'.e(route('faqs', ['locale' => $currentLocale])).'">'.e(__('homepage.faq.read_all')).'</a>',
          'ask' => '<a href="#contact">'.e(__('homepage.faq.ask_us')).'</a>',
      ]) !!}</p>
    </div>
    <div class="hp-faq" data-hp-accordion>
      @foreach($homeFaqs as $key => $faq)
        <div class="hp-faq__item">
          <h3 class="hp-faq__heading">
            <button type="button" class="hp-faq__btn" id="hp-faq-q-{{ $key }}" aria-controls="hp-faq-a-{{ $key }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}">
              <span>{{ __("homepage.faq.questions.$key") }}</span>
              <span class="hp-faq__sign" aria-hidden="true"></span>
            </button>
          </h3>
          <div class="hp-faq__answer" id="hp-faq-a-{{ $key }}" role="region" aria-labelledby="hp-faq-q-{{ $key }}" @unless($loop->first) hidden @endunless>
            @include('partials.faq-answer', ['faq' => $faq, 'products' => $products])
          </div>
        </div>
      @endforeach
    </div>
  </div>
</section>
@endif
