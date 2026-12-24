@extends('layouts.student', [
  'activeMenu' => 'practice',
  'pageTitle' => 'Virtual Practice Lab',
  'pageSubtitle' => 'Laboratorium praktik HTML5 dasar dengan live preview sandbox aman'
])

@section('title', 'Virtual Practice Lab — HTML')
@section('page_id', 'student-practice')
@section('content_modifier', 'app-content--wide')

@section('content')
<div id="virtual-practice-lab">
  <div id="lab-assignment-banner" class="alert alert-info mb-4" hidden></div>

  <div class="lab-header">
    <div>
      <h1>Virtual Practice Lab — HTML5</h1>
      <p class="text-small">Tulis kode HTML di editor, jalankan, dan amati hasilnya langsung di dalam preview sandbox aman. Pintasan keyboard: <code>Ctrl+Enter</code> untuk menjalankan.</p>
    </div>

    <div class="lab-controls">
      <label for="lab-exercise-select" class="sr-only">Pilih latihan praktik</label>
      <select id="lab-exercise-select" class="form-control lab-exercise-select"></select>
      <button type="button" class="btn btn-primary" id="lab-run-btn">
        <i data-lucide="play"></i> Jalankan
      </button>
      <button type="button" class="btn btn-success" id="lab-submit-assignment-btn" hidden>
        <i data-lucide="send"></i> Kumpulkan ke Tugas
      </button>
    </div>
  </div>

  {{-- Mobile Tab Bar (otomatis muncul di <= 1024px) --}}
  <div class="lab-mobile-tabs" role="tablist" aria-label="Navigasi panel Virtual Lab">
    <button type="button" class="lab-mobile-tab is-active" data-lab-tab="instructions" role="tab" aria-selected="true">
      <i data-lucide="book-open"></i> Instruksi
    </button>
    <button type="button" class="lab-mobile-tab" data-lab-tab="editor" role="tab" aria-selected="false">
      <i data-lucide="code-2"></i> Editor
    </button>
    <button type="button" class="lab-mobile-tab" data-lab-tab="preview" role="tab" aria-selected="false">
      <i data-lucide="monitor"></i> Preview
    </button>
  </div>

  {{-- 3-Pane Workspace --}}
  <div class="lab-workspace" id="lab-workspace">
    {{-- Panel 1: Instruksi & Tantangan --}}
    <section class="lab-pane lab-pane--instructions is-mobile-active" data-lab-pane="instructions" aria-label="Instruksi Latihan">
      <div class="lab-pane-header">
        <span class="lab-pane-title"><i data-lucide="list-checks"></i> Instruksi</span>
        <span class="badge badge-primary" id="lab-difficulty-badge">Dasar</span>
      </div>
      <div class="lab-instructions-body">
        <div>
          <h4>Deskripsi Latihan</h4>
          <p class="lab-task-desc mt-2" id="lab-task-desc">Memuat instruksi...</p>
        </div>

        <div class="lab-challenge-box">
          <strong>Tantangan:</strong>
          <p class="mt-2" id="lab-challenge-text" style="color: inherit;"></p>
        </div>

        <div>
          <h4 class="mb-2">Kriteria Pemeriksaan Elemen HTML</h4>
          <ul class="lab-checklist" id="lab-checklist"></ul>
        </div>

        <p class="lab-feedback-note">
          <i data-lucide="info" style="display:inline-block; width:13px; height:13px; vertical-align:-2px;"></i>
          Pemeriksaan ini menggunakan validasi keberadaan elemen HTML dasar di browser (bukan penilaian AI).
        </p>
      </div>
    </section>

    {{-- Panel 2: Code Editor --}}
    <section class="lab-pane lab-pane--editor" data-lab-pane="editor" aria-label="Editor Kode HTML">
      <div class="lab-pane-header">
        <span class="lab-pane-title"><i data-lucide="file-code-2"></i> index.html</span>
        <div class="lab-editor-toolbar">
          <button type="button" class="lab-dark-btn" id="lab-copy-btn" title="Salin kode HTML">
            <i data-lucide="copy"></i> Salin
          </button>
          <button type="button" class="lab-dark-btn" id="lab-reset-btn" title="Reset ke kode awal">
            <i data-lucide="rotate-ccw"></i> Reset
          </button>
          <button type="button" class="lab-dark-btn" id="lab-clear-btn" title="Bersihkan editor">
            <i data-lucide="trash-2"></i> Bersihkan
          </button>
          <button type="button" class="lab-dark-btn lab-expand-btn" id="lab-expand-btn" title="Perbesar area editor">
            <i data-lucide="maximize-2"></i> Perbesar Editor
          </button>
        </div>
      </div>

      <div class="lab-editor-shell">
        <div class="lab-line-numbers" id="lab-line-numbers" aria-hidden="true">1</div>
        <label for="lab-code-editor" class="sr-only">Area penulisan kode HTML</label>
        <textarea id="lab-code-editor" class="lab-textarea" spellcheck="false" autocomplete="off" autocapitalize="off" wrap="off"></textarea>
      </div>

      <div class="lab-editor-footer">
        <label class="form-check" style="color: #CBD5E1; font-size: 0.72rem;">
          <input type="checkbox" id="lab-autorun-toggle" checked>
          <span>Auto-preview saat mengetik</span>
        </label>
        <span id="lab-char-count">0 baris • 0 karakter</span>
      </div>
    </section>

    {{-- Panel 3: Live Preview & Feedback --}}
    <section class="lab-pane lab-pane--preview" data-lab-pane="preview" aria-label="Live Preview HTML">
      <div class="lab-pane-header">
        <span class="lab-pane-title"><i data-lucide="monitor"></i> Live Preview</span>
        <span class="badge badge-neutral" title="Iframe menggunakan atribut sandbox kosong demi keamanan"><i data-lucide="shield-check"></i> Sandbox Aman</span>
      </div>

      {{-- Attribute sandbox="" memblokir script, akses DOM parent, storage, dan form submit --}}
      <iframe id="lab-preview-frame" class="lab-preview-frame" sandbox="" referrerpolicy="no-referrer" title="Hasil preview HTML siswa"></iframe>

      <div class="lab-feedback-panel" aria-live="polite">
        <div class="lab-feedback-header">
          <span class="lab-feedback-title"><i data-lucide="check-square"></i> Umpan Balik Pemeriksaan HTML</span>
          <span id="lab-feedback-status"></span>
        </div>
        <div id="lab-feedback-body"></div>
      </div>
    </section>
  </div>
</div>
@endsection
