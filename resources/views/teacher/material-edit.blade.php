@extends('layouts.teacher', [
  'activeMenu' => 'materials',
  'pageTitle' => 'Edit Materi',
  'pageSubtitle' => 'Perbarui isi, lampiran, urutan, atau status publikasi materi'
])

@section('title', 'Edit Materi — Guru')
@section('page_id', 'teacher-material-edit')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => route('teacher.dashboard')],
  ['label' => 'Materi', 'url' => route('teacher.materials')],
  ['label' => 'Edit Materi']
]])

<div class="card" style="max-width: 860px;">
  <div class="card-header"><span class="card-title"><i data-lucide="file-edit"></i> Edit Materi Pembelajaran</span></div>
  <div class="card-body">
    <form id="teacher-material-edit-form" class="form-grid" enctype="multipart/form-data" novalidate>
      <div class="form-group">
        <label class="form-label" for="edit-mat-class">Kelas Tujuan</label>
        <select id="edit-mat-class" name="classId" class="form-control"></select>
      </div>
      <div class="form-group">
        <label class="form-label" for="edit-mat-status">Status Publikasi</label>
        <select id="edit-mat-status" name="status" class="form-control">
          <option value="published">Terbit</option>
          <option value="draft">Draft</option>
        </select>
      </div>
      <div class="form-group form-group--full">
        <label class="form-label" for="edit-mat-title">Judul Materi <span class="form-required">*</span></label>
        <input id="edit-mat-title" name="title" type="text" class="form-control" required>
        <span class="form-error" data-error-for="title"></span>
      </div>
      <div class="form-group form-group--full">
        <label class="form-label" for="edit-mat-desc">Deskripsi Singkat</label>
        <input id="edit-mat-desc" name="description" type="text" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label" for="edit-mat-order">Urutan Materi</label>
        <input id="edit-mat-order" name="order" type="number" min="1" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label" for="edit-mat-duration">Estimasi Waktu Baca</label>
        <input id="edit-mat-duration" name="duration" type="text" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label" for="edit-mat-video">URL Video Pendukung (Opsional)</label>
        <input id="edit-mat-video" name="videoUrl" type="url" class="form-control" placeholder="https://...">
        <span class="form-error" data-error-for="videoUrl"></span>
      </div>
      <div class="form-group">
        <label class="form-label" for="edit-mat-file">Ganti Lampiran File (Opsional — maks 10MB)</label>
        <input id="edit-mat-file" name="attachment" type="file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.png,.jpg,.jpeg,.webp,.zip">
        <div id="edit-mat-current-file" class="form-hint mt-2"></div>
        <span class="form-error" data-error-for="attachment"></span>
      </div>
      <div class="form-group form-group--full">
        <label class="form-label" for="edit-mat-caption">Keterangan Media Pendukung</label>
        <input id="edit-mat-caption" name="mediaCaption" type="text" class="form-control">
      </div>
      <div class="form-group form-group--full">
        <label class="form-label" for="edit-mat-content">Isi Materi <span class="form-required">*</span></label>
        <textarea id="edit-mat-content" name="content" class="form-control" rows="10" required></textarea>
        <span class="form-error" data-error-for="content"></span>
      </div>
      <div class="form-group--full row-between mt-2">
        <a href="{{ route('teacher.materials') }}" class="btn btn-outline"><i data-lucide="arrow-left"></i> Batal</a>
        <button type="submit" class="btn btn-secondary btn-lg"><i data-lucide="save"></i> Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>
@endsection
