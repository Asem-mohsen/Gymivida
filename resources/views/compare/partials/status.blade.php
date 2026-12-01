{{-- Status pill. Text label is always present (colour is never the only signal). --}}
<span class="cmp-status cmp-status--{{ $status->value }}">
  <i class="bi {{ $status->icon() }}" aria-hidden="true"></i>
  <span>{{ $status->label() }}</span>
</span>
