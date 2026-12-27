<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Project Management System</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php
    $authUser = auth()->user();
    $initials = $authUser ? mb_strtoupper(mb_substr($authUser->name, 0, 1)) : 'U';
    $activeProject = (isset($project) && $project instanceof \App\Models\Project && $project->exists) ? $project : null;
@endphp

<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-logo">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 3v18h18"></path>
                    <path d="M7 15h4"></path>
                    <path d="M7 11h7"></path>
                    <path d="M7 7h10"></path>
                    <rect x="13" y="13" width="7" height="4" rx="1"></rect>
                </svg>
            </div>
            <div>
                <div class="brand-name">Project Management<br>System</div>
                <div class="brand-sub">Perencanaan &amp; Penjadwalan Proyek</div>
            </div>
        </div>

        <nav class="nav">
            <div class="nav-section">Menu Utama</div>

            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"></rect><rect x="14" y="3" width="7" height="5" rx="1.5"></rect><rect x="14" y="12" width="7" height="9" rx="1.5"></rect><rect x="3" y="16" width="7" height="5" rx="1.5"></rect></svg>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('projects.index') }}" class="nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
                <span>Manajemen Proyek</span>
            </a>

            <a href="{{ route('resources.index') }}" class="nav-link {{ request()->routeIs('resources.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                <span>Sumber Daya</span>
            </a>

            @if($activeProject)
                <div class="nav-section">Proyek Aktif</div>
                <div class="nav-project">
                    <div class="nav-project-title">{{ $activeProject->code ?: 'Proyek #' . $activeProject->id }}</div>
                    <a href="{{ route('projects.show', $activeProject) }}" class="nav-project-name" title="{{ $activeProject->name }}">
                        {{ \Illuminate\Support\Str::limit($activeProject->name, 38) }}
                    </a>
                    <a href="{{ route('projects.show', $activeProject) }}" class="nav-sublink {{ request()->routeIs('projects.show') ? 'active' : '' }}">
                        <span class="dot"></span> Aktivitas &amp; Dependensi
                    </a>
                    <a href="{{ route('projects.gantt', $activeProject) }}" class="nav-sublink {{ request()->routeIs('projects.gantt') ? 'active' : '' }}">
                        <span class="dot"></span> Gantt Chart
                    </a>
                    <a href="{{ route('projects.cpm', $activeProject) }}" class="nav-sublink {{ request()->routeIs('projects.cpm') ? 'active' : '' }}">
                        <span class="dot"></span> Analisis CPM
                    </a>
                    <a href="{{ route('projects.network', $activeProject) }}" class="nav-sublink {{ request()->routeIs('projects.network') ? 'active' : '' }}">
                        <span class="dot"></span> Network Diagram
                    </a>
                </div>
            @endif
        </nav>

        <div class="sidebar-footer">
            <div class="avatar">{{ $initials }}</div>
            <div style="min-width:0; flex:1;">
                <div class="sidebar-user-name">{{ $authUser->name ?? '' }}</div>
                <div class="sidebar-user-role">{{ $authUser->email ?? '' }}</div>
            </div>
        </div>
    </aside>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn menu-toggle" id="menuToggle" aria-label="Buka menu">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16"></path><path d="M4 12h16"></path><path d="M4 18h16"></path></svg>
            </button>

            <div class="topbar-title">
                <div class="topbar-eyebrow">@yield('eyebrow', 'Project Management System')</div>
                <h1>@yield('title', 'Dashboard')</h1>
            </div>

            <div class="topbar-user">
                <div class="topbar-user-name">
                    <strong>{{ $authUser->name ?? '' }}</strong>
                    <span>Masuk sebagai pengguna</span>
                </div>
                <div class="avatar" style="background:#4f46e5;">{{ $initials }}</div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm" title="Keluar dari aplikasi">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><path d="M16 17l5-5-5-5"></path><path d="M21 12H9"></path></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <main class="content">
            @if(session('success'))
                <div class="alert alert-success" data-auto-hide>
                    <span>✓</span>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-error" data-auto-hide>
                    <span>!</span>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-error">
                    <span>!</span>
                    <div>
                        <strong>Periksa kembali data yang dimasukkan:</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
