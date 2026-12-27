@extends('layouts.app')

@section('title', 'Edit Proyek')
@section('eyebrow', 'Manajemen Proyek')

@section('content')
<div class="page-head">
    <div>
        <h2>Edit Proyek</h2>
        <p>Perbarui informasi proyek. Perubahan tanggal mulai akan menghitung ulang jadwal seluruh aktivitas.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('projects.show', $project) }}" class="btn btn-secondary">Kembali ke Proyek</a>
    </div>
</div>

@include('projects._form', ['project' => $project])
@endsection
