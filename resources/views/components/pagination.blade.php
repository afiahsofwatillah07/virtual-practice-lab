@props([
  'currentPage' => 1,
  'lastPage' => 1,
  'summary' => 'Menampilkan halaman 1 dari 1'
])

<div class="pagination" role="navigation" aria-label="Navigasi Halaman">
  <span class="pagination-info">{{ $summary }}</span>
  <div class="pagination-controls">
    <button type="button" class="page-btn" disabled aria-label="Halaman sebelumnya">
      <i data-lucide="chevron-left" style="width:14px;height:14px;"></i>
    </button>
    <button type="button" class="page-btn is-active" aria-current="page">{{ $currentPage }}</button>
    <button type="button" class="page-btn" disabled aria-label="Halaman berikutnya">
      <i data-lucide="chevron-right" style="width:14px;height:14px;"></i>
    </button>
  </div>
</div>
