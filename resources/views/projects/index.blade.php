{{-- resources/views/projects/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Manajemen Proyek')
@section('eyebrow', 'Perencanaan Proyek')

@section('content')
@php
    $projectBadge = [
        'perencanaan' => 'badge-gray',
        'berjalan' => 'badge-blue',
        'selesai' => 'badge-green',
        'ditunda' => 'badge-amber',
    ];
@endphp

<div class="page-head">
    <div>
        <h2>Daftar Proyek</h2>
        <p>Kelola proyek beserta informasi, periode pengerjaan, aktivitas, dan jadwalnya.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('projects.create') }}" class="btn btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14"></path><path d="M5 12h14"></path></svg>
            Tambah Proyek
        </a>
    </div>
</div>

@if($projects->isEmpty())
    <div class="card">
        <div class="empty">
            <strong>Belum ada proyek</strong>
            Mulai dengan membuat proyek baru, lalu tambahkan aktivitas dan dependensinya.
            <div style="margin-top:14px;">
                <a href="{{ route('projects.create') }}" class="btn btn-primary">Buat Proyek Pertama</a>
            </div>
        </div>
    </div>
@else
    <div class="project-list">
        @foreach($projects as $proj)
            <div class="project-card">
                <div class="project-card-top">
                    <span class="project-code">{{ $proj->code ?: 'PRJ-' . str_pad($proj->id, 3, '0', STR_PAD_LEFT) }}</span>
                    <span class="badge {{ $projectBadge[$proj->status] ?? 'badge-gray' }}">{{ $proj->status_label }}</span>
                </div>

                <h3><a href="{{ route('projects.show', $proj) }}">{{ $proj->name }}</a></h3>
                <p class="project-desc">{{ $proj->description ?: 'Tidak ada deskripsi proyek.' }}</p>

                <div class="project-meta">
                    <span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="17" rx="2"></rect><path d="M8 2v4"></path><path d="M16 2v4"></path><path d="M3 10h18"></path></svg>
                        {{ $proj->start_date?->translatedFormat('d M Y') }}
                    </span>
                    <span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
                        {{ $proj->activities->count() }} aktivitas · {{ $proj->cpm_duration }} hari
                    </span>
                    <span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 20V10"></path><path d="M10 20V4"></path><path d="M16 20v-7"></path><path d="M22 20V8"></path></svg>
                        {{ $proj->critical_count }} kritis
                    </span>
                </div>

                <div class="progress-row">
                    <div class="progress"><div class="progress-bar {{ $proj->progress >= 100 ? 'green' : '' }}" style="width: {{ $proj->progress }}%;"></div></div>
                    <span class="text-small fw-700 mono">{{ $proj->progress }}%</span>
                </div>

                <div class="project-card-actions">
                    <a href="{{ route('projects.show', $proj) }}" class="btn btn-primary btn-sm">Buka</a>
                    <a href="{{ route('projects.gantt', $proj) }}" class="btn btn-light btn-sm">Gantt</a>
                    <a href="{{ route('projects.cpm', $proj) }}" class="btn btn-light btn-sm">CPM</a>
                    <a href="{{ route('projects.edit', $proj) }}" class="btn btn-secondary btn-sm">Edit</a>
                    <form method="POST" action="{{ route('projects.destroy', $proj) }}" data-confirm="Hapus proyek &quot;{{ $proj->name }}&quot;? Semua aktivitas, dependensi, dan penugasan di dalamnya juga akan terhapus.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
