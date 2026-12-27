<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — Project Management System</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-body">

<div class="auth-card">
    <div class="auth-brand">
        <div class="brand-logo">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 3v18h18"></path>
                <path d="M7 15h4"></path>
                <path d="M7 11h7"></path>
                <path d="M7 7h10"></path>
                <rect x="13" y="13" width="7" height="4" rx="1"></rect>
            </svg>
        </div>
        <div>
            <h1>Project Management System</h1>
        </div>
    </div>

    <p class="subtitle">Sistem Informasi Perencanaan dan Penjadwalan Proyek. Silakan masuk dengan akun Anda.</p>

    @if($errors->any())
        <div class="alert alert-error">
            <span>!</span>
            <div>{{ $errors->first() }}</div>
        </div>
    @endif

    <form method="POST" action="{{ route('login.submit') }}" novalidate>
        @csrf
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="nama@perusahaan.test" autocomplete="username" autofocus required>
        </div>

        <div class="form-group">
            <label for="password">Kata Sandi</label>
            <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
        </div>

        <div class="check-row mb-12">
            <input type="checkbox" id="remember" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
            <label for="remember" style="font-weight:500; cursor:pointer;">Ingat saya di perangkat ini</label>
        </div>

        <button type="submit" class="btn btn-primary">Masuk ke Aplikasi</button>
    </form>

    <div class="auth-demo">
        <strong>Akun demo:</strong><br>
        Administrator — <code>admin@proyek.test</code> / <code>password</code><br>
        Manajer Proyek — <code>manajer@proyek.test</code> / <code>password</code>
        <div style="margin-top:8px; display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn btn-light btn-sm" data-fill-email="admin@proyek.test">Isi akun admin</button>
            <button type="button" class="btn btn-light btn-sm" data-fill-email="manajer@proyek.test">Isi akun manajer</button>
        </div>
    </div>
</div>

<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
