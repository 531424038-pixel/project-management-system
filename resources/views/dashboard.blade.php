@extends('layouts.app')

@section('title', 'Dashboard')
@section('eyebrow', 'Ringkasan Proyek')

@section('content')
@php
    $statusColors = [
        'belum_mulai' => '#94a3b8',
        'berjalan' => '#3b82f6',
        'selesai' => '#10b981',
        'tertunda' => '#f59e0b',
    ];
    $totalStatus = array_sum($statusCounts);
    $parts = [];
    $acc = 0;
    foreach ($statusCounts as $key => $count) {
        if ($count <= 0) continue;
        $start = $acc / max($totalStatus, 1) * 100;
        $acc += $count;
        $end = $acc / max($totalStatus, 1) * 100;
        $parts[] = $statusColors[$key] . ' ' . round($start, 2) . '% ' . round($end, 2) . '%';
    }
    $donutStyle = $totalStatus > 0 ? 'conic-gradient(' . implode(', ', $parts) . ')' : '#e5e7eb';

    $projectBadge = [
        'perencanaan' => 'badge-gray',
        'berjalan' => 'badge-blue',
        'selesai' => 'badge-green',
        'ditunda' => 'badge-amber',
    ];
    $activityBadge = [
        'belum_mulai' => 'badge-gray',
        'berjalan' => 'badge-blue',
        'selesai' => 'badge-green',
        'tertunda' => 'badge-amber',
    ];
    $maxLoad = max((int) $resourceLoads->max('activities_count'), 1);
@endphp

<div class="page-head">
    <div>
        <h2>Selamat datang, {{ auth()->user()->name }}</h2>
        <p>Ringkasan proyek, aktivitas, jadwal, dan sumber daya pada {{ now()->translatedFormat('l, d F Y') }}.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('projects.create') }}" class="btn btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14"></path><path d="M5 12h14"></path></svg>
            Proyek Baru
        </a>
    </div>
</div>

{{-- Kartu statistik --}}
<div class="stats">
    <div class="stat">
        <div class="stat-icon indigo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
        </div>
        <div>
            <div class="stat-label">Total Proyek</div>
            <div class="stat-value">{{ $stats['projects'] }}</div>
            <div class="stat-sub">{{ $stats['running_projects'] }} proyek sedang berjalan</div>
        </div>
    </div>

    <div class="stat">
        <div class="stat-icon blue">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3 8-8"></path><path d="M20 12v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9"></path></svg>
        </div>
        <div>
            <div class="stat-label">Total Aktivitas</div>
            <div class="stat-value">{{ $stats['activities'] }}</div>
            <div class="stat-sub">{{ $stats['done_activities'] }} selesai · {{ $stats['running_activities'] }} berjalan</div>
        </div>
    </div>

    <div class="stat">
        <div class="stat-icon red">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"></path><path d="M12 17h.01"></path><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"></path></svg>
        </div>
        <div>
            <div class="stat-label">Aktivitas Kritis</div>
            <div class="stat-value">{{ $stats['critical_activities'] }}</div>
            <div class="stat-sub">Total Float = 0 (berada di jalur kritis)</div>
        </div>
    </div>

    <div class="stat">
        <div class="stat-icon green">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
        </div>
        <div>
            <div class="stat-label">Sumber Daya</div>
            <div class="stat-value">{{ $stats['resources'] }}</div>
            <div class="stat-sub">Anggota tim terdaftar</div>
        </div>
    </div>

    <div class="stat">
        <div class="stat-icon amber">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"></path><path d="M7 15l4-4 3 3 5-6"></path></svg>
        </div>
        <div style="flex:1; min-width:0;">
            <div class="stat-label">Rata-rata Progres</div>
            <div class="stat-value">{{ $stats['avg_progress'] }}%</div>
            <div class="progress" style="margin-top:6px;">
                <div class="progress-bar green" style="width: {{ $stats['avg_progress'] }}%;"></div>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-main">
    {{-- Daftar proyek --}}
    <div>
        <div class="card">
            <div class="card-head">
                <div>
                    <h3>Ringkasan Proyek</h3>
                    <div class="sub">Progres dan jadwal setiap proyek berdasarkan perhitungan CPM</div>
                </div>
                <a href="{{ route('projects.index') }}" class="btn btn-light btn-sm">Lihat semua</a>
            </div>
            <div class="card-body tight">
                @forelse($projects as $proj)
                    <div class="list-row" style="align-items:flex-start;">
                        <div class="grow">
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                                <a href="{{ route('projects.show', $proj) }}" class="title" style="display:inline;">{{ $proj->name }}</a>
                                <span class="badge {{ $projectBadge[$proj->status] ?? 'badge-gray' }}">{{ $proj->status_label }}</span>
                            </div>
                            <div class="sub" style="margin-bottom:8px;">
                                {{ $proj->code ?: 'Tanpa kode' }} · {{ $proj->activities_count }} aktivitas · Durasi CPM {{ $proj->cpm_duration }} hari
                                @if($proj->cpm_end_date) · Selesai {{ $proj->cpm_end_date->translatedFormat('d M Y') }} @endif
                            </div>
                            <div class="progress-row">
                                <div class="progress"><div class="progress-bar {{ $proj->progress >= 100 ? 'green' : '' }}" style="width: {{ $proj->progress }}%;"></div></div>
                                <span class="text-small fw-700 mono">{{ $proj->progress }}%</span>
                            </div>
                        </div>
                        <div style="display:flex; flex-direction:column; gap:6px;">
                            <a href="{{ route('projects.gantt', $proj) }}" class="btn btn-light btn-sm">Gantt</a>
                            <a href="{{ route('projects.cpm', $proj) }}" class="btn btn-secondary btn-sm">CPM</a>
                        </div>
                    </div>
                @empty
                    <div class="empty">
                        <strong>Belum ada proyek</strong>
                        Buat proyek pertama Anda untuk mulai merencanakan jadwal.
                        <div style="margin-top:12px;"><a href="{{ route('projects.create') }}" class="btn btn-primary btn-sm">Buat Proyek</a></div>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Ringkasan jadwal --}}
        <div class="card mt-20">
            <div class="card-head">
                <div>
                    <h3>Ringkasan Jadwal Terdekat</h3>
                    <div class="sub">Aktivitas yang belum selesai, diurutkan berdasarkan tanggal selesai</div>
                </div>
            </div>
            <div class="table-wrap">
                @if($upcoming->isEmpty())
                    <div class="empty"><strong>Tidak ada aktivitas terjadwal</strong>Semua aktivitas sudah selesai atau belum ada aktivitas.</div>
                @else
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Aktivitas</th>
                                <th>Proyek</th>
                                <th class="num">Mulai</th>
                                <th class="num">Selesai</th>
                                <th>Status</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($upcoming as $act)
                                @php
                                    $end = $act->end_date;
                                    $diff = (int) round($today->diffInDays($end, false));
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('projects.show', $act->project) }}" class="fw-600">{{ $act->name }}</a>
                                        @if($act->is_critical)<span class="badge badge-red" style="margin-left:4px;">Kritis</span>@endif
                                    </td>
                                    <td class="text-small text-muted">{{ $act->project->code ?: \Illuminate\Support\Str::limit($act->project->name, 24) }}</td>
                                    <td class="num text-small">{{ $act->start_date?->translatedFormat('d M Y') }}</td>
                                    <td class="num text-small">{{ $end?->translatedFormat('d M Y') }}</td>
                                    <td><span class="badge {{ $activityBadge[$act->status] ?? 'badge-gray' }}">{{ $act->status_label }}</span></td>
                                    <td class="text-small">
                                        @if($diff < 0)
                                            <span class="badge badge-red">Terlambat {{ abs($diff) }} hari</span>
                                        @elseif($diff === 0)
                                            <span class="badge badge-amber">Jatuh tempo hari ini</span>
                                        @else
                                            <span class="text-muted">{{ $diff }} hari lagi</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>

    {{-- Kolom kanan --}}
    <div>
        <div class="card">
            <div class="card-head">
                <h3>Status Aktivitas</h3>
            </div>
            <div class="card-body">
                <div class="donut-wrap">
                    <div class="donut" style="background: {{ $donutStyle }};">
                        <div class="donut-center">
                            <strong>{{ $totalStatus }}</strong>
                            <span>aktivitas</span>
                        </div>
                    </div>
                    <div class="legend">
                        @foreach(['belum_mulai' => 'Belum Mulai', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'tertunda' => 'Tertunda'] as $key => $label)
                            <div class="legend-item">
                                <span class="swatch" style="background: {{ $statusColors[$key] }};"></span>
                                <span>{{ $label }}</span>
                                <span class="count">{{ $statusCounts[$key] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-20">
            <div class="card-head">
                <div>
                    <h3>Aktivitas Kritis Aktif</h3>
                    <div class="sub">Total Float = 0 dan belum selesai</div>
                </div>
            </div>
            <div class="card-body tight">
                @forelse($criticalList as $act)
                    <div class="list-row">
                        <div class="rank" style="background:#fef2f2; color:#dc2626;">!</div>
                        <div class="grow">
                            <a href="{{ route('projects.cpm', $act->project) }}" class="title">{{ $act->name }}</a>
                            <div class="sub">{{ $act->project->code ?: $act->project->name }} · {{ $act->start_date?->translatedFormat('d M') }} – {{ $act->end_date?->translatedFormat('d M') }}</div>
                        </div>
                        <span class="badge badge-red">{{ $act->duration }} hari</span>
                    </div>
                @empty
                    <div class="empty">Tidak ada aktivitas kritis yang belum selesai.</div>
                @endforelse
            </div>
        </div>

        <div class="card mt-20">
            <div class="card-head">
                <div>
                    <h3>Beban Sumber Daya</h3>
                    <div class="sub">Jumlah penugasan aktivitas per anggota</div>
                </div>
                <a href="{{ route('resources.index') }}" class="btn btn-light btn-sm">Kelola</a>
            </div>
            <div class="card-body tight">
                @forelse($resourceLoads as $res)
                    <div class="list-row">
                        <div class="rank">{{ $loop->iteration }}</div>
                        <div class="grow">
                            <div class="title">{{ $res->name }}</div>
                            <div class="sub">{{ $res->role }}</div>
                            <div class="progress" style="margin-top:6px;">
                                <div class="progress-bar" style="width: {{ round($res->activities_count / $maxLoad * 100) }}%;"></div>
                            </div>
                        </div>
                        <span class="badge badge-indigo">{{ $res->activities_count }} tugas</span>
                    </div>
                @empty
                    <div class="empty">Belum ada sumber daya terdaftar.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
