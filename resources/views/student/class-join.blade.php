@extends('layouts.student', [
  'activeMenu' => 'class-join',
  'pageTitle' => 'Gabung Kelas',
  'pageSubtitle' => 'Masuk ke kelas baru melalui link atau kode undangan guru'
])

@section('title', 'Gabung Kelas')
@section('page_id', 'student-class-join')

@section('content')
@include('components.breadcrumb', ['items' => [
  ['label' => 'Dashboard', 'url' => route('student.dashboard')],
  ['label' => 'Kelas Saya', 'url' => route('student.classes')],
  ['label' => 'Gabung Kelas']
]])

<div class="join-class-shell">
  <div class="card">
    <div class="card-header">
      <span class="card-title"><i data-lucide="key-round"></i> Masukkan Kode Undangan Kelas</span>
    </div>
    <div class="card-body stack">
      <p>Minta kode kelas atau link undangan dari guru mata pelajaran Anda. Anda dapat meninjau detail kelas terlebih dahulu sebelum menekan tombol <strong>Gabung Kelas</strong>.</p>

      <form id="join-by-code-form" class="join-code-box" novalidate>
        <label for="invite-code-input" class="sr-only">Kode undangan kelas</label>
        <input id="invite-code-input" name="invite_code" type="text" class="form-control" placeholder="Masukkan kode kelas dari guru" style="font-family:var(--font-mono); text-transform: uppercase;">
        <button type="submit" class="btn btn-primary">
          <i data-lucide="search"></i> Cek Kelas
        </button>
      </form>
    </div>
  </div>

  <div id="join-class-preview"></div>
</div>
@endsection
