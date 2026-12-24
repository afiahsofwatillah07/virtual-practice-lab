@extends('layouts.teacher', [
  'activeMenu' => 'classes',
  'pageTitle' => 'Buat Kelas Baru',
  'pageSubtitle' => 'Sistem otomatis menghasilkan kode dan link undangan unik untuk kelas'
])

@section('title', 'Buat Kelas Baru — Guru')
@section('page_id', 'teacher-class-create')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => url('/teacher/dashboard')],
  ['label' => 'Kelola Kelas', 'url' => url('/teacher/classes')],
  ['label' => 'Buat Kelas Baru']
]])

<div class="card" style="max-width: 820px;">
  <div class="card-header">
    <span class="card-title"><i data-lucide="folder-plus"></i> Form Pembuatan Kelas</span>
  </div>
  <div class="card-body">
    <form id="teacher-class-create-form" class="form-grid" novalidate>
      <div class="form-group">
        <label class="form-label" for="cls-name">Nama Kelas <span class="form-required">*</span></label>
        <input id="cls-name" name="name" type="text" class="form-control" placeholder="Contoh: Pemrograman Web — X RPL 2" required>
        <span class="form-error" data-error-for="name"></span>
      </div>

      <div class="form-group">
        <label class="form-label" for="cls-subject">Mata Pelajaran <span class="form-required">*</span></label>
        <input id="cls-subject" name="subject" type="text" class="form-control" placeholder="Contoh: Pemrograman Web" required>
        <span class="form-error" data-error-for="subject"></span>
      </div>

      <div class="form-group">
        <label class="form-label" for="cls-grade">Tingkat Kelas <span class="form-required">*</span></label>
        <select id="cls-grade" name="gradeLevel" class="form-control" required>
          <option value="X">X</option>
          <option value="XI">XI</option>
          <option value="XII">XII</option>
        </select>
        <span class="form-error" data-error-for="gradeLevel"></span>
      </div>

      <div class="form-group">
        <label class="form-label" for="cls-major">Jurusan / Program Keahlian</label>
        <input id="cls-major" name="major" type="text" class="form-control" value="Rekayasa Perangkat Lunak">
      </div>

      <div class="form-group">
        <label class="form-label" for="cls-year">Tahun Ajaran <span class="form-required">*</span></label>
        <input id="cls-year" name="academicYear" type="text" class="form-control" value="2026/2027" required>
        <span class="form-error" data-error-for="academicYear"></span>
      </div>

      <div class="form-group">
        <label class="form-label" for="cls-semester">Semester <span class="form-required">*</span></label>
        <select id="cls-semester" name="semester" class="form-control">
          <option value="Ganjil">Ganjil</option>
          <option value="Genap">Genap</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" for="cls-status">Status Kelas</label>
        <select id="cls-status" name="status" class="form-control">
          <option value="active">Aktif (Menerima anggota baru)</option>
          <option value="inactive">Nonaktif (Ditutup sementara)</option>
        </select>
      </div>

      <div class="form-group form-group--full">
        <label class="form-label" for="cls-desc">Deskripsi Kelas</label>
        <textarea id="cls-desc" name="description" class="form-control" rows="4" placeholder="Jelaskan ruang lingkup materi dan target praktik pada kelas ini..."></textarea>
      </div>

      <div class="form-group--full row-between mt-2">
        <a href="{{ url('/teacher/classes') }}" class="btn btn-outline"><i data-lucide="arrow-left"></i> Batal</a>
        <button type="submit" class="btn btn-secondary btn-lg">
          <i data-lucide="check"></i> Buat Kelas &amp; Generate Link Undangan
        </button>
      </div>
    </form>
  </div>
</div>
@endsection
