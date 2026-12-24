@php
  $items = $items ?? [];
@endphp

@if(count($items))
<nav class="breadcrumb" aria-label="Breadcrumb">
  @foreach($items as $index => $item)
    @if($index > 0)
      <span class="breadcrumb-sep" aria-hidden="true"><i data-lucide="chevron-right"></i></span>
    @endif
    @if(!empty($item['url']) && $index < count($items) - 1)
      <a href="{{ $item['url'] }}" class="breadcrumb-link">{{ $item['label'] }}</a>
    @else
      <span class="breadcrumb-current" aria-current="page">{{ $item['label'] }}</span>
    @endif
  @endforeach
</nav>
@endif
