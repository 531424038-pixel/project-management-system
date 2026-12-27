@extends('layouts.app')

@section('title', 'Tambah Sumber Daya')
@section('eyebrow', 'Manajemen Sumber Daya')

@section('content')
<div class="page-head">
    <div>
        <h2>Tambah Sumber Daya</h2>
        <p>Tambahkan anggota tim baru. Setelah itu anggota dapat ditugaskan pada aktivitas proyek.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('resources.index') }}" class="btn btn-secondary">Kembali ke Daftar</a>
    </div>
</div>

@include('resources._form', ['resource' => $resource])
@endsection
