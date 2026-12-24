@extends('layouts.teacher', [
  'activeMenu' => 'assignments',
  'pageTitle' => 'Buat Tugas',
  'pageSubtitle' => 'Terbitkan tugas praktik atau evaluasi baru untuk kelas tujuan'
])

@section('title', 'Buat Tugas — Guru')
@section('page_id', 'teacher-assignment-create')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/teacher/dashboard')],
  ['label' => 'Tugas Praktik', 'url' => url('/teacher/assignments')],
  ['label' => 'Buat Tugas']
]])

<div class="card" style="max-width: 860px;">
  <div class="card-header"><span class="card-title"><i data-lucide="clipboard-plus"></i> Form Pembuatan Tugas</span></div>
  <div class="card-body">
    <form id="teacher-assignment-create-form" class="form-grid" novalidate>
      <div class="form-group">
        <label class="form-label" for="asg-class">Kelas Tujuan <span class="form-required">*</span></label>
        <select id="asg-class" name="classId" class="form-control" required></select>
        <span class="form-error" data-error-for="classId"></span>
      </div>
      <div class="form-group">
        <label class="form-label" for="asg-type">Jenis Tugas</label>
        <select id="asg-type" name="type" class="form-control">
          <option value="practice">Praktik Virtual Lab (HTML)</option>
          <option value="text">Jawaban Teks</option>
          <option value="code_upload">Pengumpulan Kode / File</option>
        </select>
      </div>
      <div class="form-group form-group--full">
        <label class="form-label" for="asg-title">Judul Tugas <span class="form-required">*</span></label>
        <input id="asg-title" name="title" type="text" class="form-control" placeholder="Contoh: Praktik 3: Membuat Navigasi Tautan HTML" required>
        <span class="form-error" data-error-for="title"></span>
      </div>
      <div class="form-group">
        <label class="form-label" for="asg-exercise">Template Latihan Virtual Lab</label>
        <select id="asg-exercise" name="practiceExerciseId" class="form-control"></select>
      </div>
      <div class="form-group">
        <label class="form-label" for="asg-max">Skor Maksimal <span class="form-required">*</span></label>
        <input id="asg-max" name="maxScore" type="number" min="1" max="1000" class="form-control" value="100" required>
        <span class="form-error" data-error-for="maxScore"></span>
      </div>
      <div class="form-group">
        <label class="form-label" for="asg-due">Batas Waktu (Deadline)</label>
        <input id="asg-due" name="dueDate" type="datetime-local" class="form-control">
      </div>
      <div class="form-group">
        <label class="form-label" for="asg-status">Status Tugas</label>
        <select id="asg-status" name="status" class="form-control">
          <option value="published">Terbitkan</option>
          <option value="draft">Draft</option>
        </select>
      </div>
      <div class="form-group form-group--full">
        <label class="form-label" for="asg-desc">Deskripsi Singkat</label>
        <input id="asg-desc" name="description" type="text" class="form-control" placeholder="Ringkasan singkat tujuan tugas...">
      </div>
      <div class="form-group form-group--full">
        <label class="form-label" for="asg-instructions">Instruksi Pengerjaan <span class="form-required">*</span></label>
        <textarea id="asg-instructions" name="instructions" class="form-control" rows="6" placeholder="1. Buat struktur HTML lengkap..." required></textarea>
        <span class="form-error" data-error-for="instructions"></span>
      </div>
      <div class="form-group--full row-between mt-2">
        <a href="{{ url('/teacher/assignments') }}" class="btn btn-outline"><i data-lucide="arrow-left"></i> Batal</a>
        <button type="submit" class="btn btn-secondary btn-lg"><i data-lucide="send"></i> Terbitkan Tugas</button>
      </div>
    </form>
  </div>
</div>
@endsection
