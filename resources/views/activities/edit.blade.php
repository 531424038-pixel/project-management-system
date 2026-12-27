@extends('layouts.app')

@section('title', 'Edit Aktivitas')
@section('eyebrow', $project->name)

@section('content')
<div class="page-head">
    <div>
        <h2>Edit Aktivitas</h2>
        <p>Proyek: <strong>{{ $project->name }}</strong>. Perubahan durasi atau status akan menghitung ulang jadwal dan diagram.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('projects.show', $project) }}" class="btn btn-secondary">Kembali ke Proyek</a>
    </div>
</div>

@include('activities._form', ['project' => $project, 'activity' => $activity, 'resources' => $resources])
@endsection
