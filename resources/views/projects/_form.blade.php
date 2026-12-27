@php
    $isEdit = isset($project) && $project->exists;
    $action = $isEdit ? route('projects.update', $project) : route('projects.store');
@endphp

<form method="POST" action="{{ $action }}" class="card">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="card-body">
        <div class="form-grid">
            <div class="form-group full">
                <label for="name">Nama Proyek <span class="req">*</span></label>
                <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $project->name) }}" maxlength="150" placeholder="Contoh: Pengadaan Sistem Informasi Perusahaan" required>
            </div>

            <div class="form-group">
                <label for="code">Kode Proyek</label>
                <input type="text" id="code" name="code" class="form-control" value="{{ old('code', $project->code) }}" maxlength="30" placeholder="Contoh: PRJ-2026-01">
                <div class="form-help">Opsional, harus unik untuk setiap proyek.</div>
            </div>

            <div class="form-group">
                <label for="status">Status Proyek <span class="req">*</span></label>
                <select id="status" name="status" class="form-control" required>
                    @foreach(\App\Models\Project::STATUSES as $value => $label)
                        <option value="{{ $value }}" {{ old('status', $project->status) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="start_date">Tanggal Mulai <span class="req">*</span></label>
                <input type="date" id="start_date" name="start_date" class="form-control" value="{{ old('start_date', $project->start_date?->format('Y-m-d')) }}" required>
                <div class="form-help">Menjadi acuan hari ke-0 perhitungan CPM dan Gantt Chart.</div>
            </div>

            <div class="form-group">
                <label for="end_date">Target Tanggal Selesai</label>
                <input type="date" id="end_date" name="end_date" class="form-control" value="{{ old('end_date', $project->end_date?->format('Y-m-d')) }}">
                <div class="form-help">Opsional. Tanggal selesai menurut CPM dihitung otomatis dari aktivitas.</div>
            </div>

            <div class="form-group full">
                <label for="description">Deskripsi Proyek</label>
                <textarea id="description" name="description" class="form-control" maxlength="2000" placeholder="Tujuan, ruang lingkup, dan keterangan proyek...">{{ old('description', $project->description) }}</textarea>
            </div>
        </div>
    </div>

    <div class="card-body" style="border-top:1px solid var(--border);">
        <div class="form-actions" style="border-top:none; padding-top:0; margin-top:0;">
            <a href="{{ $isEdit ? route('projects.show', $project) : route('projects.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Proyek' }}</button>
        </div>
    </div>
</form>
