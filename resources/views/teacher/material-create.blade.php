@extends('layouts.teacher', [
  'activeMenu' => 'materials',
  'pageTitle' => 'Tambah Materi',
  'pageSubtitle' => 'Susun materi baru untuk kelas tujuan Anda'
])

@section('title', 'Tambah Materi — Guru')
@section('page_id', 'teacher-material-create')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => route('teacher.dashboard')],
  ['label' => 'Materi', 'url' => route('teacher.materials')],
  ['label' => 'Tambah Materi']
]])

<div class="card" style="max-width: 860px;">
  <div class="card-header"><span class="card-title"><i data-lucide="file-plus-2"></i> Form Materi Pembelajaran</span></div>
  <div class="card-body">
    <form id="teacher-material-create-form" class="form-grid" enctype="multipart/form-data" novalidate>
      <div class="form-group">
        <label class="form-label" for="mat-class">Kelas Tujuan <span class="form-required">*</span></label>
        <select id="mat-class" name="classId" class="form-control" required></select>
        <span class="form-error" data-error-for="classId"></span>
      </div>
      <div class="form-group">
        <label class="form-label" for="mat-status">Status Publikasi</label>
        <select id="mat-status" name="status" class="form-control">
          <option value="published">Terbitkan Sekarang</option>
          <option value="draft">Simpan sebagai Draft</option>
        </select>
      </div>
      <div class="form-group form-group--full">
        <label class="form-label" for="mat-title">Judul Materi <span class="form-required">*</span></label>
        <input id="mat-title" name="title" type="text" class="form-control" placeholder="Contoh: Semantic HTML5 untuk Aksesibilitas" required>
        <span class="form-error" data-error-for="title"></span>
      </div>
      <div class="form-group form-group--full">
        <label class="form-label" for="mat-desc">Deskripsi Singkat</label>
        <input id="mat-desc" name="description" type="text" class="form-control" placeholder="Ringkasan singkat isi materi...">
      </div>
      <div class="form-group">
        <label class="form-label" for="mat-order">Urutan Materi</label>
        <input id="mat-order" name="order" type="number" min="1" class="form-control" value="1">
      </div>
      <div class="form-group">
        <label class="form-label" for="mat-duration">Estimasi Waktu Baca</label>
        <input id="mat-duration" name="duration" type="text" class="form-control" value="15 menit">
      </div>
      <div class="form-group">
        <label class="form-label" for="mat-video">URL Video Pendukung (Opsional)</label>
        <input id="mat-video" name="videoUrl" type="url" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
        <span class="form-error" data-error-for="videoUrl"></span>
      </div>
      <div class="form-group">
        <label class="form-label" for="mat-file">Lampiran File (Opsional — maks 10MB)</label>
        <input id="mat-file" name="attachment" type="file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.png,.jpg,.jpeg,.webp,.zip">
        <span class="form-error" data-error-for="attachment"></span>
      </div>
      <div class="form-group form-group--full">
        <label class="form-label" for="mat-caption">Keterangan Media Pendukung (Opsional)</label>
        <input id="mat-caption" name="mediaCaption" type="text" class="form-control" placeholder="Contoh: Diagram alur permintaan HTTP browser ke server Laravel.">
      </div>
      <div class="form-group form-group--full">
        <label class="form-label" for="mat-content">Isi Materi <span class="form-required">*</span></label>
        <textarea id="mat-content" name="content" class="form-control" rows="10" placeholder="Tuliskan materi pembelajaran di sini..." required></textarea>
        <span class="form-error" data-error-for="content"></span>
      </div>
      <div class="form-group--full row-between mt-2">
        <a href="{{ route('teacher.materials') }}" class="btn btn-outline"><i data-lucide="arrow-left"></i> Batal</a>
        <button type="submit" class="btn btn-secondary btn-lg"><i data-lucide="save"></i> Simpan Materi</button>
      </div>
    </form>
  </div>
</div>
@endsection
