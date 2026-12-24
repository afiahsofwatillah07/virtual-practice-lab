@props([
  'icon' => 'inbox',
  'title' => 'Belum ada data',
  'description' => 'Data yang Anda cari belum tersedia saat ini.',
  'actionLabel' => '',
  'actionUrl' => ''
])

<div class="empty-state">
  <div class="empty-state-icon" aria-hidden="true">
    <i data-lucide="{{ $icon }}"></i>
  </div>
  <div class="empty-state-title">{{ $title }}</div>
  <p class="empty-state-desc">{{ $description }}</p>
  @if($actionLabel && $actionUrl)
    <a href="{{ $actionUrl }}" class="btn btn-primary mt-2">{{ $actionLabel }}</a>
  @endif
</div>
