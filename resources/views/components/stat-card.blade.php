@props([
  'label' => 'Statistik',
  'value' => '0',
  'valueId' => '',
  'hint' => '',
  'icon' => 'activity',
  'variant' => 'primary'
])

<div class="stat-card">
  <div class="stat-card-content">
    <span class="stat-card-label">{{ $label }}</span>
    <span class="stat-card-value" @if($valueId) id="{{ $valueId }}" @endif>{{ $value }}</span>
    @if($hint)
      <span class="stat-card-hint">{{ $hint }}</span>
    @endif
  </div>
  <div class="stat-card-icon stat-card-icon--{{ $variant }}" aria-hidden="true">
    <i data-lucide="{{ $icon }}"></i>
  </div>
</div>
