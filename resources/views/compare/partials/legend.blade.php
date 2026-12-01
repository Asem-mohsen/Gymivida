<div class="cmp-legend" aria-labelledby="cmp-legend-title">
  <h2 id="cmp-legend-title" class="cmp-legend-title">{{ __('compare.legend_title') }}</h2>
  <ul class="cmp-legend-list">
    @foreach(($statuses ?? ['available', 'partial', 'planned', 'not_supported', 'varies']) as $value)
      <li>
        @include('compare.partials.status', ['status' => \App\Enums\ComparisonStatus::from($value)])
        <span class="cmp-legend-text">{{ __('compare.legend.'.$value) }}</span>
      </li>
    @endforeach
  </ul>
</div>
