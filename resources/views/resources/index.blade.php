@extends('layouts.app')

@section('title', 'Sumber Daya')
@section('eyebrow', 'Manajemen Sumber Daya')

@section('content')
<div class="page-head">
    <div>
        <h2>Anggota Tim &amp; Penugasan</h2>
        <p>Kelola anggota tim proyek. Penugasan anggota ke aktivitas dilakukan pada form tambah/edit aktivitas.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('resources.create') }}" class="btn btn-primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14"></path><path d="M5 12h14"></path></svg>
            Tambah Sumber Daya
        </a>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <div>
            <h3>Daftar Sumber Daya</h3>
            <div class="sub">{{ $resources->count() }} anggota terdaftar</div>
        </div>
    </div>
    <div class="table-wrap">
        @if($resources->isEmpty())
            <div class="empty">
                <strong>Belum ada sumber daya</strong>
                Tambahkan anggota tim agar dapat ditugaskan pada aktivitas proyek.
                <div style="margin-top:12px;">
                    <a href="{{ route('resources.create') }}" class="btn btn-primary btn-sm">Tambah Sumber Daya</a>
                </div>
            </div>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th class="num">No</th>
                        <th>Nama Anggota</th>
                        <th>Peran / Jabatan</th>
                        <th>Kontak</th>
                        <th>Penugasan Aktivitas</th>
                        <th class="num">Jumlah</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($resources as $res)
                        <tr>
                            <td class="num text-muted">{{ $loop->iteration }}</td>
                            <td>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <div class="avatar" style="background:#6366f1; width:32px; height:32px; flex:0 0 32px; font-size:12px;">{{ mb_strtoupper(mb_substr($res->name, 0, 1)) }}</div>
                                    <span class="fw-600">{{ $res->name }}</span>
                                </div>
                            </td>
                            <td><span class="badge badge-indigo">{{ $res->role }}</span></td>
                            <td class="text-small">
                                @if($res->email)<div>{{ $res->email }}</div>@endif
                                @if($res->phone)<div class="text-muted">{{ $res->phone }}</div>@endif
                                @if(! $res->email && ! $res->phone)<span class="text-muted">—</span>@endif
                            </td>
                            <td style="max-width:360px;">
                                @forelse($res->activities->take(3) as $act)
                                    <div class="text-small" style="margin-bottom:3px;">
                                        <a href="{{ route('projects.show', $act->project_id) }}" class="fw-600">{{ $act->name }}</a>
                                        <span class="text-muted">· {{ $act->project->code ?: $act->project->name }}</span>
                                    </div>
                                @empty
                                    <span class="text-muted text-small">Belum ada penugasan</span>
                                @endforelse
                                @if($res->activities->count() > 3)
                                    <div class="text-small text-muted">+{{ $res->activities->count() - 3 }} aktivitas lainnya</div>
                                @endif
                            </td>
                            <td class="num"><span class="badge {{ $res->activities_count > 0 ? 'badge-blue' : 'badge-gray' }}">{{ $res->activities_count }} tugas</span></td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('resources.edit', $res) }}" class="btn btn-light btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('resources.destroy', $res) }}" data-confirm="Hapus sumber daya &quot;{{ $res->name }}&quot;? Penugasan anggota ini pada aktivitas juga akan dihapus.">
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
@endsection
