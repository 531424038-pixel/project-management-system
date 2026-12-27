@extends('layouts.app')

@section('title', 'Tambah Aktivitas')
@section('eyebrow', $project->name)

@section('content')
<div class="page-head">
    <div>
        <h2>Tambah Aktivitas</h2>
        <p>Proyek: <strong>{{ $project->name }}</strong>. Setelah disimpan, jadwal CPM, Gantt Chart, dan Network Diagram diperbarui otomatis.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('projects.show', $project) }}" class="btn btn-secondary">Kembali ke Proyek</a>
    </div>
</div>

@include('activities._form', ['project' => $project, 'activity' => $activity, 'resources' => $resources])
@endsection
