{{--
  "How Gymivida compares": counts and statuses from the same rows as /compare
  (ComparisonService, Filament → Comparison Rows). The 10 rows shown, and their short labels, are
  lang/{locale}/homepage.php compare.rows (keyed by the row's key); a row missing from the data is
  skipped. Every status is written out in words; colour only repeats it.
  #compare-gymivida: the old home anchor still lands here.
--}}
@php
  $homeCompareKeys = array_keys(__('homepage.compare.rows'));
  $compareColumns = ['gymivida', 'spreadsheet', 'manual', 'traditional'];
  $chipStatuses = ['available', 'partial', 'planned'];
@endphp
@if($compareRows->isNotEmpty())
<section id="compare" class="hp-section hp-section--tint" aria-labelledby="hp-compare-title">
  <span id="compare-gymivida" class="hp-anchor"></span>
  <div class="hp-wrap">
    <div class="hp-compare__head">
      <div class="hp-compare__intro">
        <h2 id="hp-compare-title" class="hp-h2">{{ __('homepage.compare.title') }}</h2>
        <p class="hp-lead">{{ __('homepage.compare.text') }}</p>
      </div>
      <dl class="hp-summary" aria-label="{{ __('homepage.compare.summary_label') }}">
        @foreach($chipStatuses as $status)
          <div class="hp-summary__item hp-summary__item--{{ $status }}">
            <dt>{{ __("homepage.compare.summary.$status") }}</dt>
            <dd>{{ $compareSummary[$status] ?? 0 }}</dd>
          </div>
        @endforeach
      </dl>
    </div>
    <p class="hp-compare__out-of">{{ __('homepage.compare.out_of', ['total' => $compareTotal]) }}</p>

    <div class="hp-table-scroll" role="region" aria-labelledby="hp-compare-caption" tabindex="0">
      <table class="hp-table hp-compare">
        <caption id="hp-compare-caption" class="visually-hidden">{{ __('homepage.compare.table_caption') }}</caption>
        <thead>
          <tr>
            <th scope="col" class="hp-compare__corner">{{ __('homepage.compare.col_area') }}</th>
            @foreach($compareColumns as $col)
              <th scope="col" class="{{ $col === 'gymivida' ? 'is-featured' : '' }}">{{ __("homepage.compare.col_$col") }}</th>
            @endforeach
          </tr>
        </thead>
        <tbody>
          @foreach($homeCompareKeys as $key)
            @continue(! $compareRows->has($key))
            @php $row = $compareRows->get($key); @endphp
            <tr>
              <th scope="row">{{ __("homepage.compare.rows.$key") }}</th>
              @foreach($compareColumns as $col)
                @php $status = $row[$col]['status']->value; @endphp
                <td class="{{ $col === 'gymivida' ? 'is-featured' : '' }}">
                  @if(in_array($status, $chipStatuses, true))
                    <span class="hp-chip hp-chip--{{ $status }}">{{ __("homepage.compare.status.$status") }}</span>
                  @else
                    <span class="hp-status-text">{{ __("homepage.compare.status.$status") }}</span>
                  @endif
                </td>
              @endforeach
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <ul class="hp-links">
      @foreach(['spreadsheets' => 'compare.spreadsheets', 'traditional' => 'compare.traditional', 'competitors' => 'compare.competitors'] as $linkKey => $routeName)
        <li><a href="{{ route($routeName, ['locale' => $currentLocale]) }}">{{ __("homepage.compare.link_$linkKey") }}</a></li>
      @endforeach
      <li><a href="{{ route('compare.index', ['locale' => $currentLocale]) }}">{{ __('homepage.compare.link_all', ['total' => $compareTotal]) }}</a></li>
    </ul>
  </div>
</section>
@endif
