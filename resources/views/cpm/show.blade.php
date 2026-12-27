@extends('layouts.app')

@section('title', 'Analisis CPM')
@section('eyebrow', $project->name)

@section('content')
@php
    $sorted = $activities->sortBy([['es', 'asc'], ['id', 'asc']])->values();
    $criticalCount = $activities->where('is_critical', true)->count();
    $nonCriticalCount = $activities->count() - $criticalCount;
    $hasCycle = $result['has_cycle'] ?? false;
@endphp

<div class="page-head">
    <div>
        <h2>Critical Path Method (CPM) — {{ $project->name }}</h2>
        <p>Perhitungan forward pass dan backward pass dengan hubungan Finish-to-Start (FS) untuk menentukan jadwal dan jalur kritis proyek.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('projects.show', $project) }}" class="btn btn-secondary">Kembali ke Proyek</a>
        <a href="{{ route('projects.gantt', $project) }}" class="btn btn-light">Gantt Chart</a>
        <a href="{{ route('projects.network', $project) }}" class="btn btn-light">Network Diagram</a>
    </div>
</div>

@include('projects._tabs', ['active' => 'cpm'])

@if($hasCycle)
    <div class="alert alert-error">
        <span>!</span>
        <div>Dependensi melingkar terdeteksi. Perhitungan CPM tidak dapat dilakukan sampai siklus dihapus.</div>
    </div>
@endif

<div class="summary-strip">
    <div class="summary-tile">
        <div class="label">Durasi Proyek</div>
        <div class="value">{{ $result['project_duration'] }} <span style="font-size:13px; font-weight:600; color:#6b7280;">hari</span></div>
    </div>
    <div class="summary-tile">
        <div class="label">Selesai Menurut CPM</div>
        <div class="value" style="font-size:17px;">{{ $project->cpm_end_date?->translatedFormat('d M Y') ?? '-' }}</div>
    </div>
    <div class="summary-tile">
        <div class="label">Aktivitas Kritis</div>
        <div class="value red">{{ $criticalCount }}</div>
    </div>
    <div class="summary-tile">
        <div class="label">Aktivitas Non-Kritis</div>
        <div class="value">{{ $nonCriticalCount }}</div>
    </div>
    <div class="summary-tile">
        <div class="label">Jumlah Dependensi</div>
        <div class="value">{{ $dependencies->count() }}</div>
    </div>
</div>

<div class="card mb-16">
    <div class="card-head">
        <div>
            <h3>Rumus Perhitungan CPM</h3>
            <div class="sub">Satuan waktu dalam hari, hari ke-0 adalah tanggal mulai proyek ({{ $project->start_date?->translatedFormat('d M Y') }})</div>
        </div>
    </div>
    <div class="card-body">
        <div class="formula-box">
            <div><strong>Forward Pass:</strong> <code>ES = max(EF predecessor)</code> · <code>EF = ES + Durasi</code></div>
            <div><strong>Backward Pass:</strong> <code>LF = min(LS successor)</code> · <code>LS = LF − Durasi</code></div>
            <div><strong>Total Float:</strong> <code>TF = LS − ES</code></div>
            <div><strong>Jalur Kritis:</strong> aktivitas dengan <code>Total Float = 0</code></div>
        </div>
    </div>
</div>

@if($activities->isEmpty())
    <div class="card">
        <div class="empty">
            <strong>Belum ada aktivitas untuk dihitung</strong>
            Tambahkan aktivitas dan dependensi agar analisis CPM dapat ditampilkan.
            <div style="margin-top:12px;">
                <a href="{{ route('projects.activities.create', $project) }}" class="btn btn-primary btn-sm">Tambah Aktivitas</a>
            </div>
        </div>
    </div>
@else
    {{-- Jalur kritis --}}
    <div class="card mb-16">
        <div class="card-head">
            <div>
                <h3>Jalur Kritis (Critical Path)</h3>
                <div class="sub">Aktivitas kritis yang saling terhubung dari awal hingga akhir proyek</div>
            </div>
            <span class="badge badge-red">{{ $criticalPaths->count() }} jalur</span>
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

    {{-- Tabel CPM --}}
    <div class="card mb-16">
        <div class="card-head">
            <div>
                <h3>Tabel Perhitungan CPM</h3>
                <div class="sub">Diurutkan berdasarkan ES (Early Start). ES, EF, LS, LF, Total Float, dan status kritis diperbarui otomatis saat data berubah.</div>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Aktivitas</th>
                        <th class="num">Durasi (D)</th>
                        <th class="num">ES</th>
                        <th class="num">EF = ES + D</th>
                        <th class="num">LS = LF − D</th>
                        <th class="num">LF</th>
                        <th class="num">Total Float = LS − ES</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sorted as $activity)
                        <tr class="{{ $activity->is_critical ? 'row-critical' : '' }}">
                            <td>
                                <div class="fw-600">{{ $activity->name }}</div>
                                <div class="text-small text-muted">{{ $activity->start_date?->translatedFormat('d M Y') }} – {{ $activity->end_date?->translatedFormat('d M Y') }}</div>
                            </td>
                            <td class="num fw-600">{{ $activity->duration }}</td>
                            <td class="num">{{ $activity->es }}</td>
                            <td class="num">{{ $activity->ef }}</td>
                            <td class="num">{{ $activity->ls }}</td>
                            <td class="num">{{ $activity->lf }}</td>
                            <td class="num">
                                @if($activity->total_float === 0)
                                    <span class="badge badge-red">0</span>
                                @else
                                    <span class="badge badge-gray">{{ $activity->total_float }}</span>
                                @endif
                            </td>
                            <td>
                                @if($activity->is_critical)
                                    <span class="badge badge-red">Kritis</span>
                                @else
                                    <span class="badge badge-blue">Float {{ $activity->total_float }} hari</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Dependensi --}}
    <div class="card">
        <div class="card-head">
            <div>
                <h3>Dependensi Aktivitas (Finish-to-Start)</h3>
                <div class="sub">{{ $dependencies->count() }} hubungan predecessor → successor</div>
            </div>
        </div>
        <div class="table-wrap">
            @if($dependencies->isEmpty())
                <div class="empty">Belum ada dependensi. Semua aktivitas dianggap dapat dimulai bersamaan.</div>
            @else
                <table class="table">
                    <thead>
                        <tr>
                            <th>Predecessor</th>
                            <th>Successor</th>
                            <th>Tipe</th>
                            <th class="num">EF Predecessor</th>
                            <th class="num">ES Successor</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dependencies as $dep)
                            @php
                                $isCriticalEdge = $dep->predecessor->is_critical && $dep->successor->is_critical && $dep->successor->es === $dep->predecessor->ef;
                            @endphp
                            <tr class="{{ $isCriticalEdge ? 'row-critical' : '' }}">
                                <td class="fw-600">{{ $dep->predecessor->name }}</td>
                                <td class="fw-600">{{ $dep->successor->name }}</td>
                                <td><span class="badge badge-indigo">FS</span></td>
                                <td class="num">{{ $dep->predecessor->ef }}</td>
                                <td class="num">{{ $dep->successor->es }}</td>
                                <td>
                                    @if($isCriticalEdge)
                                        <span class="badge badge-red">Jalur kritis</span>
                                    @else
                                        <span class="badge badge-gray">Ada kelonggaran</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
@endif
@endsection
