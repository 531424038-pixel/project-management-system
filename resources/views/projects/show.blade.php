@extends('layouts.app')

@section('title', 'Detail Proyek')
@section('eyebrow', 'Manajemen Proyek')

@section('content')
@php
    $activityBadge = [
        'belum_mulai' => 'badge-gray',
        'berjalan' => 'badge-blue',
        'selesai' => 'badge-green',
        'tertunda' => 'badge-amber',
    ];
    $cpmHasCycle = $result['has_cycle'] ?? false;
@endphp

<div class="hero">
    <div class="hero-top">
        <div>
            @if($project->code)
                <span class="hero-code">{{ $project->code }}</span>
            @endif
            <h2>{{ $project->name }}</h2>
            <p>{{ $project->description ?: 'Belum ada deskripsi proyek.' }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('projects.edit', $project) }}" class="btn btn-hero btn-sm">Edit Proyek</a>
            <form method="POST" action="{{ route('projects.destroy', $project) }}" data-confirm="Hapus proyek &quot;{{ $project->name }}&quot;? Semua aktivitas, dependensi, dan penugasan di dalamnya juga akan terhapus.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-hero btn-sm">Hapus Proyek</button>
            </form>
        </div>
    </div>

    <div class="hero-meta">
        <div class="hero-meta-item">
            <div class="label">Status</div>
            <div class="value">{{ $project->status_label }}</div>
        </div>
        <div class="hero-meta-item">
            <div class="label">Tanggal Mulai</div>
            <div class="value">{{ $project->start_date?->translatedFormat('d M Y') }}</div>
        </div>
        <div class="hero-meta-item">
            <div class="label">Selesai Menurut CPM</div>
            <div class="value">{{ $project->cpm_end_date?->translatedFormat('d M Y') ?? '-' }}</div>
        </div>
        <div class="hero-meta-item">
            <div class="label">Durasi Proyek (CPM)</div>
            <div class="value">{{ $project->cpm_duration }} hari</div>
        </div>
        <div class="hero-meta-item">
            <div class="label">Progres</div>
            <div class="value">{{ $project->progress }}%</div>
        </div>
    </div>
</div>

@include('projects._tabs', ['active' => 'show'])

@if($cpmHasCycle)
    <div class="alert alert-error">
        <span>!</span>
        <div>Dependensi melingkar terdeteksi pada proyek ini. Hapus salah satu dependensi agar perhitungan CPM dapat berjalan.</div>
    </div>
@endif

{{-- Tabel aktivitas (lebar penuh) --}}
<div class="card">
    <div class="card-head">
        <div>
            <h3>Aktivitas Proyek</h3>
            <div class="sub">{{ $activities->count() }} aktivitas · jadwal dihitung otomatis dengan metode CPM</div>
        </div>
        <a href="{{ route('projects.activities.create', $project) }}" class="btn btn-primary btn-sm">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14"></path><path d="M5 12h14"></path></svg>
            Tambah Aktivitas
        </a>
    </div>

    <div class="table-wrap">
        @if($activities->isEmpty())
            <div class="empty">
                <strong>Belum ada aktivitas</strong>
                Tambahkan aktivitas pertama, misalnya "Studi Kelayakan" dengan durasi 5 hari.
                <div style="margin-top:12px;">
                    <a href="{{ route('projects.activities.create', $project) }}" class="btn btn-primary btn-sm">Tambah Aktivitas</a>
                </div>
            </div>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th class="num">No</th>
                        <th>Aktivitas</th>
                        <th class="num">Durasi</th>
                        <th>Predecessor</th>
                        <th class="num">Mulai (ES)</th>
                        <th class="num">Selesai (EF)</th>
                        <th class="num">TF</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($activities as $activity)
                        <tr class="{{ $activity->is_critical ? 'row-critical' : '' }}">
                            <td class="num text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <div class="fw-600 nowrap" style="white-space:normal; min-width:250px;">
                                    {{ $activity->name }}
                                    @if($activity->is_critical)
                                        <span class="badge badge-red" style="margin-left:4px;">Kritis</span>
                                    @endif
                                </div>
                                @if($activity->description)
                                    <div class="text-small text-muted" style="max-width:420px;">{{ $activity->description }}</div>
                                @endif
                                @if($activity->resources->isNotEmpty())
                                    <div style="display:flex; flex-wrap:wrap; gap:4px; margin-top:5px;">
                                        @foreach($activity->resources as $res)
                                            <span class="badge badge-gray" title="{{ $res->role }}">{{ $res->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="num">{{ $activity->duration }} hari</td>
                            <td class="text-small" style="min-width:170px;">
                                @forelse($activity->predecessors as $pred)
                                    <span class="badge badge-indigo" style="margin:1px 0;" title="{{ $pred->name }}">{{ \Illuminate\Support\Str::limit($pred->name, 26) }}</span>
                                @empty
                                    <span class="text-muted">—</span>
                                @endforelse
                            </td>
                            <td class="num text-small">{{ $activity->start_date?->translatedFormat('d M Y') }}</td>
                            <td class="num text-small">{{ $activity->end_date?->translatedFormat('d M Y') }}</td>
                            <td class="num">
                                @if($activity->total_float === 0)
                                    <span class="badge badge-red">0</span>
                                @else
                                    <span class="badge badge-gray">{{ $activity->total_float }}</span>
                                @endif
                            </td>
                            <td><span class="badge {{ $activityBadge[$activity->status] ?? 'badge-gray' }}">{{ $activity->status_label }}</span></td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('projects.activities.edit', [$project, $activity]) }}" class="btn btn-light btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('projects.activities.destroy', [$project, $activity]) }}" data-confirm="Hapus aktivitas &quot;{{ $activity->name }}&quot;? Dependensi yang terkait juga akan terhapus.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

{{-- Dependensi --}}
<div class="grid grid-2 mt-20">
    <div class="card">
        <div class="card-head">
            <div>
                <h3>Tambah Dependensi</h3>
                <div class="sub">Hubungan Finish-to-Start (FS)</div>
            </div>
        </div>
        <div class="card-body">
            @if($activities->count() < 2)
                <div class="text-muted text-small">Minimal dua aktivitas diperlukan untuk membuat dependensi.</div>
            @else
                <form method="POST" action="{{ route('projects.dependencies.store', $project) }}">
                    @csrf
                    <div class="form-group mb-12">
                        <label for="predecessor_id">Predecessor (harus selesai lebih dulu)</label>
                        <select id="predecessor_id" name="predecessor_id" class="form-control" required>
                            <option value="">— Pilih aktivitas —</option>
                            @foreach($activities as $activity)
                                <option value="{{ $activity->id }}" {{ (string) old('predecessor_id') === (string) $activity->id ? 'selected' : '' }}>
                                    {{ $activity->name }} ({{ $activity->duration }} hari)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-12">
                        <label for="successor_id">Successor (mulai setelah predecessor selesai)</label>
                        <select id="successor_id" name="successor_id" class="form-control" required>
                            <option value="">— Pilih aktivitas —</option>
                            @foreach($activities as $activity)
                                <option value="{{ $activity->id }}" {{ (string) old('successor_id') === (string) $activity->id ? 'selected' : '' }}>
                                    {{ $activity->name }} ({{ $activity->duration }} hari)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-help mb-12">
                        Dependensi yang membentuk siklus (circular dependency) akan ditolak otomatis oleh sistem.
                    </div>
                    <button type="submit" class="btn btn-primary">Tambah Dependensi (FS)</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h3>Daftar Dependensi</h3>
                <div class="sub">{{ $dependencies->count() }} hubungan antaraktivitas</div>
            </div>
        </div>
        <div class="card-body tight">
            @forelse($dependencies as $dep)
                <div class="list-row">
                    <div class="grow">
                        <div class="text-small">
                            <span class="fw-600">{{ $dep->predecessor->name }}</span>
                            <span class="text-muted">→</span>
                            <span class="fw-600">{{ $dep->successor->name }}</span>
                        </div>
                        <div class="sub">
                            Tipe: Finish-to-Start (FS)
                            @if($dep->predecessor->is_critical && $dep->successor->is_critical && $dep->successor->es === $dep->predecessor->ef)
                                · <span class="text-danger fw-600">Jalur kritis</span>
                            @endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('projects.dependencies.destroy', [$project, $dep]) }}" data-confirm="Hapus dependensi {{ $dep->predecessor->name }} → {{ $dep->successor->name }}?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus dependensi">✕</button>
                    </form>
                </div>
            @empty
                <div class="empty" style="padding:22px;">
                    Belum ada dependensi. Tambahkan agar urutan aktivitas dapat dihitung dengan CPM.
                </div>
            @endforelse
        </div>
    </div>
</div>

{{-- Jalur kritis --}}
@if($activities->isNotEmpty() && ! $cpmHasCycle)
    <div class="card mt-20">
        <div class="card-head">
            <div>
                <h3>Jalur Kritis (Critical Path)</h3>
                <div class="sub">Rangkaian aktivitas dengan Total Float = 0 yang menentukan durasi proyek ({{ $project->cpm_duration }} hari)</div>
            </div>
            <div class="page-actions">
                <a href="{{ route('projects.gantt', $project) }}" class="btn btn-light btn-sm">Gantt Chart</a>
                <a href="{{ route('projects.cpm', $project) }}" class="btn btn-light btn-sm">Detail CPM</a>
                <a href="{{ route('projects.network', $project) }}" class="btn btn-light btn-sm">Network Diagram</a>
            </div>
        </div>
        <div class="card-body">
            @forelse($criticalPaths as $path)
                <div class="path-chain mb-12">
                    @foreach($path as $node)
                        <span class="path-node">{{ $node->name }} <span style="opacity:.7;">({{ $node->duration }}h)</span></span>
                        @if(! $loop->last)
                            <span class="path-arrow">→</span>
                        @endif
                    @endforeach
                </div>
            @empty
                <div class="text-muted">Tidak ada jalur kritis yang dapat ditampilkan.</div>
            @endforelse
        </div>
    </div>
@endif
@endsection
