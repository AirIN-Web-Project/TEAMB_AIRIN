<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ filled($title ?? null) ? $title.' - '.config('app.name', 'AirIN') : config('app.name', 'AirIN') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* ── Admin layout design tokens ── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
            color: #1e293b;
            min-height: 100vh;
        }

        /* ── Sidebar ── */
        .admin-sidebar {
            position: fixed;
            top: 0; left: 0;
            width: 220px;
            height: 100vh;
            background-color: #0d1b2e;
            display: flex;
            flex-direction: column;
            z-index: 50;
            overflow-y: auto;
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 22px 20px 18px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }

        .sidebar-logo-icon {
            width: 34px; height: 34px;
            border-radius: 8px;
            background: #2563eb;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }

        .sidebar-logo-icon svg { width: 18px; height: 18px; fill: #fff; }

        .sidebar-logo-text {
            font-size: 1.1rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: 0.02em;
        }

        .sidebar-section-label {
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            color: rgba(255,255,255,0.35);
            text-transform: uppercase;
            padding: 20px 20px 8px;
        }

        .sidebar-nav { flex: 1; padding-bottom: 16px; }

        .sidebar-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 20px;
            font-size: 0.86rem;
            color: rgba(255,255,255,0.65);
            text-decoration: none;
            border-radius: 0;
            transition: background 0.15s, color 0.15s;
            position: relative;
        }

        .sidebar-item:hover {
            background: rgba(255,255,255,0.06);
            color: #fff;
        }

        .sidebar-item.active {
            background: #2563eb;
            color: #fff;
        }

        .sidebar-item.active::after {
            content: '';
            position: absolute;
            right: 12px; top: 50%; transform: translateY(-50%);
            width: 6px; height: 6px;
            border-radius: 50%;
            background: rgba(255,255,255,0.7);
        }

        .sidebar-item svg {
            width: 16px; height: 16px;
            flex-shrink: 0;
            opacity: 0.8;
        }

        .sidebar-item.active svg { opacity: 1; }

        /* User profile at bottom */
        .sidebar-user {
            padding: 14px 20px;
            border-top: 1px solid rgba(255,255,255,0.08);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-avatar {
            width: 34px; height: 34px;
            border-radius: 50%;
            background: #374151;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.75rem;
            font-weight: 600;
            color: #fff;
            flex-shrink: 0;
        }

        .sidebar-user-info { flex: 1; min-width: 0; }
        .sidebar-user-name { font-size: 0.82rem; font-weight: 600; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-user-role { font-size: 0.72rem; color: rgba(255,255,255,0.45); }

        /* ── Main wrapper ── */
        .admin-main {
            margin-left: 220px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ── Top bar ── */
        .admin-topbar {
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
            padding: 0 28px;
            height: 62px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky; top: 0; z-index: 40;
        }

        .topbar-left { flex: 1; }

        .topbar-title {
            font-size: 1rem;
            font-weight: 700;
            color: #0d1b2e;
            line-height: 1.2;
        }

        .topbar-breadcrumb {
            font-size: 0.75rem;
            color: #6b7280;
            margin-top: 1px;
        }

        .topbar-breadcrumb a { color: #6b7280; text-decoration: none; }
        .topbar-breadcrumb a:hover { color: #374151; text-decoration: underline; }
        .topbar-breadcrumb span { margin: 0 4px; }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 16px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #fff;
            color: #374151;
            font-size: 0.83rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.15s, border-color 0.15s;
            white-space: nowrap;
        }

        .btn-back:hover { background: #f9fafb; border-color: #9ca3af; }
        .btn-back svg { width: 14px; height: 14px; }

        /* ── Page body ── */
        .admin-body { padding: 28px; flex: 1; }

        /* ── Feature badge ── */
        .feature-badge {
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            color: #2563eb;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .page-heading { font-size: 1.45rem; font-weight: 700; color: #0d1b2e; line-height: 1.25; }
        .page-subtitle { font-size: 0.84rem; color: #6b7280; margin-top: 4px; }

        /* ── Card grid ── */
        .card-grid {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 20px;
            margin-top: 22px;
        }

        .card {
            background: #fff;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.07), 0 1px 2px rgba(0,0,0,0.04);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 20px;
        }

        .card-title { font-size: 1rem; font-weight: 700; color: #0d1b2e; }
        .card-required { font-size: 0.78rem; color: #6b7280; }

        /* ── Form elements ── */
        .form-group { margin-bottom: 18px; }

        .form-label {
            display: block;
            font-size: 0.83rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
        }

        .form-control {
            display: block;
            width: 100%;
            padding: 9px 13px;
            border: 1.5px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.88rem;
            color: #111827;
            background: #fff;
            transition: border-color 0.15s, box-shadow 0.15s;
            appearance: none;
            -webkit-appearance: none;
        }

        .form-control:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
        }

        .form-control.is-invalid {
            border-color: #ef4444;
            box-shadow: none;
        }

        .form-control.is-invalid:focus {
            box-shadow: 0 0 0 3px rgba(239,68,68,0.12);
        }

        textarea.form-control { resize: vertical; min-height: 100px; }

        .select-wrapper { position: relative; }
        .select-wrapper::after {
            content: '';
            position: absolute;
            right: 13px; top: 50%; transform: translateY(-50%);
            width: 0; height: 0;
            border-left: 4px solid transparent;
            border-right: 4px solid transparent;
            border-top: 6px solid #6b7280;
            pointer-events: none;
        }

        .form-error {
            font-size: 0.78rem;
            color: #ef4444;
            margin-top: 5px;
        }

        /* ── Alert banner ── */
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 11px 16px;
            font-size: 0.83rem;
            color: #dc2626;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            padding: 11px 16px;
            font-size: 0.83rem;
            color: #15803d;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alert-icon { flex-shrink: 0; width: 16px; height: 16px; }

        /* ── Form actions ── */
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 24px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 20px;
            border-radius: 8px;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: opacity 0.15s, background 0.15s;
        }

        .btn-secondary {
            background: #f3f4f6;
            color: #374151;
            border: 1.5px solid #d1d5db;
        }

        .btn-secondary:hover { background: #e5e7eb; }

        .btn-primary {
            background: #2563eb;
            color: #fff;
        }

        .btn-primary:hover { background: #1d4ed8; }

        /* ── Info card right ── */
        .info-section { margin-bottom: 18px; }
        .info-title { font-size: 0.78rem; font-weight: 700; color: #374151; margin-bottom: 8px; }
        .info-text { font-size: 0.8rem; color: #6b7280; line-height: 1.5; }

        /* Priority pills */
        .pill-row { display: flex; flex-wrap: wrap; gap: 6px; margin: 8px 0; }

        .pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 11px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .pill-dot {
            width: 7px; height: 7px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .pill-low    { background: #f3f4f6; color: #374151; border: 1px solid #e5e7eb; }
        .pill-low .pill-dot    { background: #9ca3af; }

        .pill-medium { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .pill-medium .pill-dot { background: #3b82f6; }

        .pill-high   { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
        .pill-high .pill-dot   { background: #f97316; }

        .pill-urgent { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        .pill-urgent .pill-dot { background: #ef4444; }

        .pill-active { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
        .pill-active .pill-dot { background: #22c55e; }

        .info-divider { border: none; border-top: 1px solid #f3f4f6; margin: 14px 0; }

        /* Footer note */
        .page-footer-note {
            margin-top: 16px;
            font-size: 0.75rem;
            color: #9ca3af;
        }
    </style>
</head>
<body>

    {{-- Dark navy sidebar --}}
    <aside class="admin-sidebar">
        {{-- Logo --}}
        <div class="sidebar-logo">
            <div class="sidebar-logo-icon">
                <svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10 2C7 6 4 9 4 12a6 6 0 0012 0c0-3-3-6-6-10z"/>
                </svg>
            </div>
            <span class="sidebar-logo-text">AirIN</span>
        </div>

        {{-- Navigation --}}
        <nav class="sidebar-nav">
            <div class="sidebar-section-label">Operations Menu</div>

            <a href="{{ Route::has('dashboard') ? route('dashboard') : '#' }}"
               class="sidebar-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                    <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                </svg>
                Dashboard
            </a>

            <a href="#" class="sidebar-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                </svg>
                Manage Reports
            </a>

            <a href="#" class="sidebar-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
                </svg>
                Manage Users
            </a>

            <a href="{{ route('admin.regions.index') }}"
               class="sidebar-item {{ request()->routeIs('admin.regions.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="2"/><path d="M12 2v4m0 12v4M4.93 4.93l2.83 2.83m8.48 8.48l2.83 2.83M2 12h4m12 0h4M4.93 19.07l2.83-2.83m8.48-8.48l2.83-2.83"/>
                </svg>
                Manage Regions
            </a>

            <a href="#" class="sidebar-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>
                </svg>
                Manage Technicians
            </a>

            <a href="{{ route('admin.issue-categories.index') }}"
               class="sidebar-item {{ request()->routeIs('admin.issue-categories.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/>
                    <line x1="7" y1="7" x2="7.01" y2="7"/>
                </svg>
                Issue Categories
            </a>
        </nav>

        {{-- User profile --}}
        @auth
        <div class="sidebar-user">
            <div class="sidebar-avatar">{{ auth()->user()->initials() }}</div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name">{{ auth()->user()->name }}</div>
                <div class="sidebar-user-role">{{ ucfirst(auth()->user()->role) }}</div>
            </div>
        </div>
        @endauth
    </aside>

    {{-- Main content area --}}
    <div class="admin-main">

        {{-- Top bar --}}
        <header class="admin-topbar">
            <div class="topbar-left">
                <div class="topbar-title">{{ $topbarTitle ?? ($title ?? ($__env->hasSection('header_title') ? trim($__env->yieldContent('header_title')) : 'Admin')) }}</div>
                @isset($breadcrumb)
                <div class="topbar-breadcrumb">{{ $breadcrumb }}</div>
                @endisset
            </div>
            @isset($topbarAction)
                {{ $topbarAction }}
            @endisset
        </header>

        {{-- Page body --}}
        <main class="admin-body">
            @if (session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="alert-error">{{ session('error') }}</div>
            @endif

            @if (isset($slot) && ! $slot->isEmpty())
                {{ $slot }}
            @else
                @yield('content')
            @endif
        </main>
    </div>

    @stack('scripts')
</body>
</html>