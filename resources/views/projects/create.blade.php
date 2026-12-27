@extends('layouts.app')

@section('title', 'Tambah Proyek')
@section('eyebrow', 'Manajemen Proyek')

@section('content')
<div class="page-head">
    <div>
        <h2>Buat Proyek Baru</h2>
        <p>Isi informasi proyek dan periode pengerjaan. Setelah itu Anda dapat menambahkan aktivitas dan dependensi.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('projects.index') }}" class="btn btn-secondary">Kembali ke Daftar</a>
    </div>
</div>

@include('projects._form', ['project' => $project])
@endsection
