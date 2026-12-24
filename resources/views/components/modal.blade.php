@props([
  'id' => 'modal-default',
  'title' => 'Dialog',
  'size' => ''
])

<div class="modal-backdrop" id="{{ $id }}" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="{{ $id }}-title">
  <div class="modal-dialog {{ $size ? 'modal-dialog--' . $size : '' }}">
    <div class="modal-header">
      <h3 class="modal-title" id="{{ $id }}-title">{{ $title }}</h3>
      <button type="button" class="modal-close" data-modal-close aria-label="Tutup dialog">
        <i data-lucide="x"></i>
      </button>
    </div>
    <div class="modal-body">
      {{ $slot ?? '' }}
    </div>
    @if(isset($footer))
      <div class="modal-footer">
        {{ $footer }}
      </div>
    @endif
  </div>
</div>
