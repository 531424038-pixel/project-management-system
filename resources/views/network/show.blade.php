@extends('layouts.app')

@section('title', 'Network Diagram')
@section('eyebrow', $project->name)

@section('content')
<div class="page-head">
    <div>
        <h2>Network Diagram — {{ $project->name }}</h2>
        <p>Visualisasi hubungan antaraktivitas menggunakan node dan panah. Setiap node menampilkan ES, EF, LS, LF, dan Total Float dari perhitungan CPM.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('projects.show', $project) }}" class="btn btn-secondary">Kembali ke Proyek</a>
        <a href="{{ route('projects.gantt', $project) }}" class="btn btn-light">Gantt Chart</a>
        <a href="{{ route('projects.cpm', $project) }}" class="btn btn-light">Analisis CPM</a>
    </div>
</div>

@include('projects._tabs', ['active' => 'network'])

@if($hasCycle)
    <div class="alert alert-error">
        <span>!</span>
        <div>Dependensi melingkar terdeteksi. Diagram tidak dapat disusun sampai siklus dependensi dihapus.</div>
    </div>
@endif

@if(count($nodes) === 0)
    <div class="card">
        <div class="empty">
            <strong>Belum ada aktivitas untuk ditampilkan</strong>
            Tambahkan aktivitas dan dependensi agar Network Diagram terbentuk otomatis.
            <div style="margin-top:12px;">
                <a href="{{ route('projects.activities.create', $project) }}" class="btn btn-primary btn-sm">Tambah Aktivitas</a>
            </div>
        </div>
    </div>
@else
    <div class="network-scroll">
        <svg class="network-svg" width="{{ $width }}" height="{{ $height }}" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="Network Diagram {{ $project->name }}">
            <defs>
                <marker id="net-arrow" viewBox="0 0 10 10" refX="8.5" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                    <path d="M 0 1 L 9 5 L 0 9 z" fill="#94a3b8"></path>
                </marker>
                <marker id="net-arrow-critical" viewBox="0 0 10 10" refX="8.5" refY="5" markerWidth="7.5" markerHeight="7.5" orient="auto-start-reverse">
                    <path d="M 0 1 L 9 5 L 0 9 z" fill="#ef4444"></path>
                </marker>
            </defs>

            {{-- Panah dependensi --}}
            @foreach($edges as $edge)
                <path d="{{ $edge['path'] }}" class="edge {{ $edge['critical'] ? 'critical' : '' }}" marker-end="url(#{{ $edge['critical'] ? 'net-arrow-critical' : 'net-arrow' }})">
                    <title>{{ $edge['title'] }}</title>
                </path>
            @endforeach

            {{-- Node aktivitas --}}
            @foreach($nodes as $node)
                <g class="node {{ $node['is_critical'] ? 'critical' : '' }}">
                    <title>{{ $node['letter'] }}. {{ $node['full_name'] }}&#10;Durasi: {{ $node['duration'] }} hari · Status: {{ $node['status'] }}&#10;ES {{ $node['es'] }} · EF {{ $node['ef'] }} · LS {{ $node['ls'] }} · LF {{ $node['lf'] }}&#10;Total Float: {{ $node['total_float'] }}{{ $node['is_critical'] ? ' · Kritis' : '' }}</title>
                    <rect class="box" x="{{ $node['x'] }}" y="{{ $node['y'] }}" width="{{ $nodeW }}" height="{{ $nodeH }}" rx="10"></rect>

                    {{-- Label huruf & durasi --}}
                    <text class="letter" x="{{ $node['x'] + 13 }}" y="{{ $node['y'] + 21 }}">{{ $node['letter'] }}</text>
                    @if($node['is_critical'])
                        <text x="{{ $node['x'] + $nodeW - 13 }}" y="{{ $node['y'] + 21 }}" text-anchor="end" style="font-size:10px; font-weight:800; fill:#dc2626;">KRITIS</text>
                    @else
                        <text x="{{ $node['x'] + $nodeW - 13 }}" y="{{ $node['y'] + 21 }}" text-anchor="end" style="font-size:10px; font-weight:700; fill:#64748b;">{{ $node['duration'] }} hari</text>
                    @endif

                    {{-- Nama aktivitas (maks. 2 baris) --}}
                    @foreach($node['name_lines'] as $lineIndex => $line)
                        <text class="name" x="{{ $node['x'] + 13 }}" y="{{ $node['y'] + 39 + $lineIndex * 14 }}">{{ $line }}</text>
                    @endforeach

                    <line class="divider" x1="{{ $node['x'] + 11 }}" y1="{{ $node['y'] + 62 }}" x2="{{ $node['x'] + $nodeW - 11 }}" y2="{{ $node['y'] + 62 }}"></line>

                    {{-- Metrik CPM --}}
                    <text class="metric" x="{{ $node['x'] + 13 }}" y="{{ $node['y'] + 76 }}">ES {{ str_pad((string) $node['es'], 2, ' ', STR_PAD_LEFT) }}  EF {{ str_pad((string) $node['ef'], 2, ' ', STR_PAD_LEFT) }}  D {{ str_pad((string) $node['duration'], 2, ' ', STR_PAD_LEFT) }}</text>
                    <text class="metric" x="{{ $node['x'] + 13 }}" y="{{ $node['y'] + 89 }}">LS {{ str_pad((string) $node['ls'], 2, ' ', STR_PAD_LEFT) }}  LF {{ str_pad((string) $node['lf'], 2, ' ', STR_PAD_LEFT) }}  TF {{ str_pad((string) $node['total_float'], 2, ' ', STR_PAD_LEFT) }}</text>
                </g>
            @endforeach
        </svg>
    </div>

    <div class="network-legend">
        <span class="lg"><span class="box critical"></span> Node aktivitas kritis (Total Float = 0)</span>
        <span class="lg"><span class="box"></span> Node aktivitas non-kritis</span>
        <span class="lg"><span class="line critical"></span> Panah jalur kritis (FS)</span>
        <span class="lg"><span class="line"></span> Panah dependensi biasa (FS)</span>
        <span class="lg text-muted">Geser tampilan untuk melihat seluruh diagram · arahkan kursor ke node untuk detail</span>
    </div>

    <p class="text-small text-muted mt-16">
        Keterangan: setiap node mewakili satu aktivitas. Baris pertama berisi ES, EF, dan D (durasi). Baris kedua berisi LS, LF, dan TF (Total Float).
        Panah menunjukkan hubungan Finish-to-Start: successor dimulai setelah predecessor selesai. Urutan kolom dari kiri ke kanan mengikuti tingkat ketergantungan aktivitas.
    </p>
@endif
@endsection
