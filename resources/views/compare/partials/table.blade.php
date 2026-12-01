{{--
  Comparison table. $columns: any of gymivida, spreadsheet, manual, traditional.
  $mode = 'questions' puts the vendor question first and Gymivida's answer last.
  $compact hides notes (hub matrix). Below 768px each row becomes a card (compare.css).
--}}
@php
    $mode ??= 'standard';
    $compact ??= false;
    $showPlans ??= true;
@endphp

@if($rows->isEmpty())
  <p class="cmp-empty">{{ __('compare.empty') }}</p>
@else
<div class="cmp-table-wrap">
  <table class="cmp-table {{ $compact ? 'cmp-table--compact' : '' }} cmp-cols-{{ count($columns) + 1 }}">
    <caption class="visually-hidden">{{ __('compare.table_caption', ['title' => $caption]) }}</caption>
    <thead>
      <tr>
        <th scope="col">{{ $mode === 'questions' ? __('compare.col.question') : __('compare.col.feature') }}</th>
        @foreach($columns as $col)
          <th scope="col" class="{{ $col === 'gymivida' ? 'cmp-col-gymivida' : '' }}">
            {{ $mode === 'questions' && $col === 'gymivida' ? __('compare.col.gymivida_answer') : __('compare.col.'.$col) }}
          </th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @foreach($rows as $row)
        <tr id="cmp-{{ $row['key'] }}">
          <th scope="row" class="cmp-dimension">
            @if($mode === 'questions')
              <span class="cmp-dimension-tag">{{ $row['dimension'] }}</span>
              <span class="cmp-dimension-name">{{ $row['question'] }}</span>
            @else
              <span class="cmp-dimension-name">{{ $row['dimension'] }}</span>
              @if(!$compact && filled($row['description']))
                <span class="cmp-dimension-desc">{{ $row['description'] }}</span>
              @endif
            @endif
          </th>
          @foreach($columns as $col)
            <td class="{{ $col === 'gymivida' ? 'cmp-col-gymivida' : '' }}" data-label="{{ $mode === 'questions' && $col === 'gymivida' ? __('compare.col.gymivida_answer') : __('compare.col.'.$col) }}">
              @include('compare.partials.status', ['status' => $row[$col]['status']])
              {{-- Compact (hub) tables still explain any Gymivida answer that isn't a plain "Available" --}}
              @if(filled($row[$col]['note']) && (!$compact || ($col === 'gymivida' && $row[$col]['status'] !== \App\Enums\ComparisonStatus::Available)))
                <p class="cmp-note">{{ $row[$col]['note'] }}</p>
              @endif
              @if($col === 'gymivida' && $showPlans && !$compact && !empty($row['plans']))
                <p class="cmp-plans">
                  <span class="cmp-plans-label">{{ __('compare.plans_label') }}</span>
                  @if($row['all_plans'] && collect($row['plans'])->every(fn ($p) => $p['limit'] === null))
                    <span class="cmp-plan">{{ __('compare.all_plans') }}</span>
                  @else
                    @foreach($row['plans'] as $plan)
                      <span class="cmp-plan">{{ $plan['name'] }}@if($plan['limit'] !== null) ({{ __('compare.plan_limit', ['count' => $plan['limit']]) }})@endif</span>
                    @endforeach
                  @endif
                </p>
              @endif
            </td>
          @endforeach
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
<p class="cmp-reviewed-note"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ __('compare.reviewed_note') }}</p>
@endif
