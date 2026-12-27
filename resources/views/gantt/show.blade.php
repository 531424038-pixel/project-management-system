@extends('layouts.app')

@section('title', 'Gantt Chart')
@section('eyebrow', $project->name)

@section('content')
@php
    $innerWidth = $labelWidth + $timelineWidth + 150;
    $today = \Carbon\Carbon::today();
@endphp

<div class="page-head">
    <div>
        <h2>Gantt Chart — {{ $project->name }}</h2>
        <p>Diagram batang jadwal aktivitas berdasarkan hasil perhitungan CPM. Setiap perubahan aktivitas atau dependensi langsung memperbarui diagram ini.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('projects.show', $project) }}" class="btn btn-secondary">Kembali ke Proyek</a>
        <a href="{{ route('projects.cpm', $project) }}" class="btn btn-light">Analisis CPM</a>
        <a href="{{ route('projects.network', $project) }}" class="btn btn-light">Network Diagram</a>
    </div>
</div>

@include('projects._tabs', ['active' => 'gantt'])

<div class="summary-strip">
    <div class="summary-tile">
        <div class="label">Tanggal Mulai</div>
        <div class="value" style="font-size:17px;">{{ $project->start_date?->translatedFormat('d M Y') }}</div>
    </div>
    <div class="summary-tile">
        <div class="label">Durasi Proyek (CPM)</div>
        <div class="value">{{ $cpmDuration }} <span style="font-size:13px; font-weight:600; color:#6b7280;">hari</span></div>
    </div>
    <div class="summary-tile">
        <div class="label">Selesai Menurut CPM</div>
        <div class="value" style="font-size:17px;">{{ $project->cpm_end_date?->translatedFormat('d M Y') ?? '-' }}</div>
    </div>
    <div class="summary-tile">
        <div class="label">Aktivitas</div>
        <div class="value">{{ $activities->count() }} <span style="font-size:13px; font-weight:600; color:#6b7280;">total</span></div>
    </div>
    <div class="summary-tile">
        <div class="label">Aktivitas Kritis</div>
        <div class="value red">{{ $activities->where('is_critical', true)->count() }}</div>
    </div>
</div>

@if($activities->isEmpty())
    <div class="card">
        <div class="empty">
            <strong>Belum ada aktivitas untuk ditampilkan</strong>
            Tambahkan aktivitas pada proyek ini agar Gantt Chart terbentuk otomatis.
            <div style="margin-top:12px;">
                <a href="{{ route('projects.activities.create', $project) }}" class="btn btn-primary btn-sm">Tambah Aktivitas</a>
            </div>
        </div>
    </div>
@else
    <div class="gantt-toolbar">
        <div class="gantt-legend">
            <span class="lg"><span class="bar" style="background:linear-gradient(180deg,#f87171,#dc2626);"></span> Aktivitas kritis (Float = 0)</span>
            <span class="lg"><span class="bar" style="background:linear-gradient(180deg,#6366f1,#4f46e5);"></span> Aktivitas non-kritis</span>
            <span class="lg"><span class="bar" style="background:linear-gradient(180deg,#34d399,#059669);"></span> Aktivitas selesai</span>
            <span class="lg"><span class="bar" style="background:#ef4444; width:3px; height:14px; border-radius:1px;"></span> Hari ini</span>
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <button type="button" class="btn btn-secondary btn-sm gantt-label-toggle" id="ganttToggleLabels">Tampilkan daftar aktivitas</button>
            <span class="text-small text-muted">Geser ke kanan/kiri untuk melihat seluruh jadwal · hari ke-0 = {{ $project->start_date?->translatedFormat('d M Y') }}</span>
        </div>
    </div>

    <div class="gantt-scroll">
        <div class="gantt-inner" style="width: {{ $innerWidth }}px;" data-label-width="{{ $labelWidth }}" data-base-width="{{ $innerWidth }}">

            {{-- Header bulan & hari --}}
            <div class="gantt-row gantt-head">
                <div class="gantt-label" style="width: {{ $labelWidth }}px; flex: 0 0 {{ $labelWidth }}px;">Aktivitas</div>
                <div class="gantt-timeline-head" style="width: {{ $timelineWidth }}px;">
                    <div class="gantt-months">
                        @foreach($months as $month)
                            <div class="gantt-month" style="width: {{ $month['span'] * $dayWidth }}px;">{{ $month['label'] }}</div>
                        @endforeach
                    </div>
                    <div class="gantt-days">
                        @foreach($days as $i => $day)
                            <div class="gantt-day {{ $day['weekend'] ? 'weekend' : '' }} {{ $todayVisible && $i === $todayOffset ? 'today' : '' }}" style="width: {{ $dayWidth }}px; flex: 0 0 {{ $dayWidth }}px;" title="{{ $day['date']->translatedFormat('l, d F Y') }}">
                                <span>{{ $day['num'] }}</span>
                                <span class="dow">{{ $day['dow'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Body --}}
            <div class="gantt-body" style="height: {{ $rowsHeight }}px;">
                {{-- Grid & shading akhir pekan --}}
                <div class="gantt-grid" style="left: {{ $labelWidth }}px; width: {{ $timelineWidth }}px;">
                    @foreach($days as $day)
                        <div class="gantt-grid-cell {{ $day['weekend'] ? 'weekend' : '' }}" style="width: {{ $dayWidth }}px;"></div>
                    @endforeach
                </div>

                {{-- Garis hari ini --}}
                @if($todayVisible)
                    <div class="gantt-today-line" style="left: {{ $labelWidth + $todayOffset * $dayWidth }}px;" title="Hari ini: {{ $today->translatedFormat('d F Y') }}"></div>
                @endif

                {{-- Panah dependensi (SVG) --}}
                <svg class="gantt-arrows" style="left: {{ $labelWidth }}px;" width="{{ $timelineWidth }}" height="{{ $rowsHeight }}" viewBox="0 0 {{ $timelineWidth }} {{ $rowsHeight }}">
                    <defs>
                        <marker id="gantt-arrow" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                            <path d="M 0 1 L 9 5 L 0 9 z" fill="#94a3b8"></path>
                        </marker>
                        <marker id="gantt-arrow-critical" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                            <path d="M 0 1 L 9 5 L 0 9 z" fill="#ef4444"></path>
                        </marker>
                    </defs>
                    @foreach($arrows as $arrow)
                        <path d="{{ $arrow['path'] }}" fill="none" stroke="{{ $arrow['critical'] ? '#ef4444' : '#94a3b8' }}" stroke-width="{{ $arrow['critical'] ? 2 : 1.5 }}" stroke-linejoin="round" marker-end="url(#{{ $arrow['critical'] ? 'gantt-arrow-critical' : 'gantt-arrow' }})"></path>
                    @endforeach
                </svg>

                {{-- Baris aktivitas --}}
                @foreach($activities as $activity)
                    @php
                        $barLeft = $activity->es * $dayWidth + 2;
                        $barWidth = max($activity->duration * $dayWidth - 4, 8);
                        $isDone = $activity->status === 'selesai';
                    @endphp
                    <div class="gantt-row gantt-row-body" style="height: {{ $rowHeight }}px;">
                        <div class="gantt-label" style="width: {{ $labelWidth }}px; flex: 0 0 {{ $labelWidth }}px;">
                            <span class="name" title="{{ $activity->name }}">{{ $activity->name }}</span>
                            <span class="meta">{{ $activity->duration }} hari · TF {{ $activity->total_float }} · {{ $activity->status_label }}</span>
                        </div>
                        <div class="gantt-track" style="width: {{ $timelineWidth + 150 }}px; height: {{ $rowHeight }}px;">
                            <div class="gantt-bar {{ $activity->is_critical ? 'critical' : '' }} {{ $isDone ? 'done' : '' }}"
                                 style="left: {{ $barLeft }}px; width: {{ $barWidth }}px;"
                                 title="{{ $activity->name }}&#10;{{ $activity->start_date?->translatedFormat('d M Y') }} – {{ $activity->end_date?->translatedFormat('d M Y') }}&#10;Durasi: {{ $activity->duration }} hari · ES {{ $activity->es }} / EF {{ $activity->ef }} · LS {{ $activity->ls }} / LF {{ $activity->lf }} · Total Float {{ $activity->total_float }}&#10;Status: {{ $activity->status_label }}{{ $activity->is_critical ? ' · Aktivitas Kritis' : '' }}">
                                @if($barWidth >= 54)
                                    <span class="bar-label">{{ $activity->duration }}h</span>
                                @endif
                            </div>
                            <span class="gantt-side-label" style="left: {{ $barLeft + $barWidth + 7 }}px;">
                                {{ $activity->start_date?->translatedFormat('d M') }} – {{ $activity->end_date?->translatedFormat('d M') }}
                                @if($activity->total_float > 0) · Float {{ $activity->total_float }}h @endif
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <p class="text-small text-muted mt-16">
        Keterangan: panjang batang = durasi aktivitas. Posisi batang dimulai dari ES (Early Start). Panah menghubungkan predecessor ke successor (Finish-to-Start).
        Aktivitas dengan Total Float = 0 berada pada jalur kritis dan digambarkan berwarna merah.
    </p>
@endif
@endsection
