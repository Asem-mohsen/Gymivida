{{-- Icon grid. $items: list of [icon, title, text]. --}}
<div class="row g-4 cmp-features">
  @foreach($items as $item)
    <div class="col-md-6 {{ count($items) % 3 === 0 ? 'col-lg-4' : 'col-lg-3' }}">
      <div class="cmp-feature">
        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
        <h3>{{ $item['title'] }}</h3>
        <p>{{ $item['text'] }}</p>
      </div>
    </div>
  @endforeach
</div>
