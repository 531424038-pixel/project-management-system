@extends('layouts.app')

@section('title', 'Edit Sumber Daya')
@section('eyebrow', 'Manajemen Sumber Daya')

@section('content')
<div class="page-head">
    <div>
        <h2>Edit Sumber Daya</h2>
        <p>Perbarui data anggota tim. Penugasan aktivitas tidak berubah.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('resources.index') }}" class="btn btn-secondary">Kembali ke Daftar</a>
    </div>
</div>

@include('resources._form', ['resource' => $resource])
@endsection
