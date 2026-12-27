@php
    $isEdit = isset($activity) && $activity->exists;
    $action = $isEdit
        ? route('projects.activities.update', [$project, $activity])
        : route('projects.activities.store', $project);
    $selectedResources = collect(old('resources', $isEdit ? $activity->resources->pluck('id')->all() : []))
        ->map(fn ($id) => (string) $id)
        ->all();
@endphp

<form method="POST" action="{{ $action }}" class="card">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="card-body">
        <div class="form-grid">
            <div class="form-group full">
                <label for="name">Nama Aktivitas <span class="req">*</span></label>
                <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $activity->name) }}" maxlength="150" placeholder="Contoh: Studi Kelayakan dan Analisis Kebutuhan" required>
            </div>

            <div class="form-group">
                <label for="duration">Durasi (hari) <span class="req">*</span></label>
                <input type="number" id="duration" name="duration" class="form-control" value="{{ old('duration', $activity->duration) }}" min="1" max="365" step="1" required>
                <div class="form-help">Nilai EF = ES + durasi, LS = LF − durasi.</div>
            </div>

            <div class="form-group">
                <label for="status">Status Pekerjaan <span class="req">*</span></label>
                <select id="status" name="status" class="form-control" required>
                    @foreach(\App\Models\Activity::STATUSES as $value => $label)
                        <option value="{{ $value }}" {{ old('status', $activity->status) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="form-help">Status memengaruhi progres proyek di dashboard.</div>
            </div>

            <div class="form-group full">
                <label for="description">Deskripsi Aktivitas</label>
                <textarea id="description" name="description" class="form-control" maxlength="2000" placeholder="Uraian singkat pekerjaan aktivitas...">{{ old('description', $activity->description) }}</textarea>
            </div>

            <div class="form-group full">
                <label>Penugasan Sumber Daya</label>
                @if($resources->isEmpty())
                    <div class="text-muted text-small">Belum ada sumber daya. <a href="{{ route('resources.create') }}">Tambahkan sumber daya</a> terlebih dahulu.</div>
                @else
                    <div class="checkbox-grid">
                        @foreach($resources as $res)
                            <label class="checkbox-item">
                                <input type="checkbox" name="resources[]" value="{{ $res->id }}" {{ in_array((string) $res->id, $selectedResources, true) ? 'checked' : '' }}>
                                <span>
                                    {{ $res->name }}
                                    <small>{{ $res->role }}</small>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <div class="form-help">Centang anggota tim yang bertanggung jawab pada aktivitas ini.</div>
                @endif
            </div>
        </div>
    </div>

    <div class="card-body" style="border-top:1px solid var(--border);">
        <div class="form-actions" style="border-top:none; padding-top:0; margin-top:0;">
            <a href="{{ route('projects.show', $project) }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Aktivitas' }}</button>
        </div>
    </div>
</form>
