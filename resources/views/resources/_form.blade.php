@php
    $isEdit = isset($resource) && $resource->exists;
    $action = $isEdit ? route('resources.update', $resource) : route('resources.store');
@endphp

<form method="POST" action="{{ $action }}" class="card">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="card-body">
        <div class="form-grid">
            <div class="form-group">
                <label for="name">Nama Anggota <span class="req">*</span></label>
                <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $resource->name) }}" maxlength="120" placeholder="Contoh: Budi Santoso" required>
            </div>

            <div class="form-group">
                <label for="role">Peran / Jabatan <span class="req">*</span></label>
                <input type="text" id="role" name="role" class="form-control" value="{{ old('role', $resource->role) }}" maxlength="120" placeholder="Contoh: Analis Sistem" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $resource->email) }}" maxlength="150" placeholder="nama@perusahaan.test">
            </div>

            <div class="form-group">
                <label for="phone">Nomor Telepon</label>
                <input type="text" id="phone" name="phone" class="form-control" value="{{ old('phone', $resource->phone) }}" maxlength="30" placeholder="0812-xxxx-xxxx">
            </div>
        </div>
    </div>

    <div class="card-body" style="border-top:1px solid var(--border);">
        <div class="form-actions" style="border-top:none; padding-top:0; margin-top:0;">
            <a href="{{ route('resources.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Sumber Daya' }}</button>
        </div>
    </div>
</form>
