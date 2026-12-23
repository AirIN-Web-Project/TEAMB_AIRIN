<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ filled($title ?? null) ? $title.' - '.config('app.name', 'AirIN') : ($pageTitle ?? config('app.name', 'AirIN')) }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* ── Admin layout design tokens ── */
        @layer base {
            *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        }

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
        }

        /* ── User at bottom of sidebar ── */
        .sidebar-user {
            padding: 16px 20px;
            border-top: 1px solid rgba(255,255,255,0.08);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-avatar {
            width: 32px; height: 32px;
            border-radius: 50%;
            background: #1e3a5f;
            color: #93c5fd;
            font-weight: 700;
            font-size: 0.75rem;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }

        .sidebar-user-info { min-width: 0; flex: 1; }
        .sidebar-user-name {
            font-size: 0.8rem;
            font-weight: 600;
            color: #fff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sidebar-user-role { font-size: 0.7rem; color: rgba(255,255,255,0.4); text-transform: capitalize; }
        .sidebar-logout-form { width: calc(100% - 42px); margin: 8px 0 0 42px; }
        .sidebar-logout-button {
            display: inline-flex; align-items: center; justify-content: center; gap: 7px;
            width: 100%; padding: 7px 10px; border: 1px solid rgba(255,255,255,0.16);
            border-radius: 7px; background: rgba(255,255,255,0.04); color: rgba(255,255,255,0.72);
            font: inherit; font-size: 0.75rem; font-weight: 500; cursor: pointer;
            transition: background 0.15s, border-color 0.15s, color 0.15s;
        }
        .sidebar-logout-button:hover { border-color: rgba(255,255,255,0.3); background: rgba(255,255,255,0.1); color: #fff; }
        .sidebar-logout-button:focus-visible { outline: 2px solid #60a5fa; outline-offset: 2px; }
        .sidebar-logout-button svg { width: 15px; height: 15px; flex-shrink: 0; }

        .sidebar-logout-btn {
            background: transparent;
            border: none;
            color: rgba(255,255,255,0.45);
            padding: 6px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            transition: background 0.15s, color 0.15s;
        }

        .sidebar-logout-btn:hover {
            background: rgba(255,255,255,0.08);
            color: #fff;
        }

        .sidebar-logout-btn svg {
            width: 16px;
            height: 16px;
        }

        /* ── Main content area ── */
        .admin-main {
            margin-left: 220px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .admin-topbar {
            height: 60px;
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 32px;
            position: sticky;
            top: 0;
            z-index: 40;
        }

        .topbar-left { display: flex; flex-direction: column; gap: 2px; }
        .topbar-title { font-size: 0.95rem; font-weight: 700; color: #0d1b2e; }
        .topbar-breadcrumb { font-size: 0.72rem; color: #94a3b8; }

        .admin-body {
            flex: 1;
            padding: 28px 32px 48px;
            max-width: 1200px;
            width: 100%;
        }

        /* Alert banner */
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 11px 16px;
            font-size: 0.83rem;
            color: #dc2626;
            margin-bottom: 18px;
        }

        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            padding: 11px 16px;
            font-size: 0.83rem;
            color: #15803d;
            margin-bottom: 18px;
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

            @php
                $sidebarRole = auth()->user()?->role;
                $dashboardRoute = match ($sidebarRole) {
                    'admin' => 'admin.dashboard',
                    'officer' => 'officer.dashboard',
                    default => 'dashboard',
                };
            @endphp

            @if (Route::has($dashboardRoute))
            <a href="{{ route($dashboardRoute) }}"
               class="sidebar-item {{ request()->routeIs('dashboard', 'admin.dashboard', 'officer.dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                    <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                </svg>
                Dashboard
            </a>
            @endif

            @if (Route::has('reports.index') && auth()->user()?->role === 'resident')
            <a href="{{ route('reports.index') }}"
               class="sidebar-item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                </svg>
                Manage Reports
            </a>
            @endif

            @if ($sidebarRole === 'admin' && Route::has('admin.regions.index'))
            <a href="{{ route('admin.regions.index') }}"
               class="sidebar-item {{ request()->routeIs('admin.regions.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="2"/><path d="M12 2v4m0 12v4M4.93 4.93l2.83 2.83m8.48 8.48l2.83 2.83M2 12h4m12 0h4M4.93 19.07l2.83-2.83m8.48-8.48l2.83-2.83"/>
                </svg>
                Manage Regions
            </a>
            @endif

            @if ($sidebarRole === 'admin' && Route::has('technicians.index'))
            <a href="{{ route('technicians.index') }}"
               class="sidebar-item {{ request()->routeIs('technicians.*', 'admin.technicians.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>
                </svg>
                Manage Technicians
            </a>
            @endif

            @if ($sidebarRole === 'admin' && Route::has('admin.issue-categories.index'))
            <a href="{{ route('admin.issue-categories.index') }}"
               class="sidebar-item {{ request()->routeIs('admin.issue-categories.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/>
                    <line x1="7" y1="7" x2="7.01" y2="7"/>
                </svg>
                Issue Categories
            </a>
            @endif
            @if ($sidebarRole === 'admin' && Route::has('admin.recap.index'))
            <a href="{{ route('admin.recap.index') }}"
               class="sidebar-item {{ request()->routeIs('admin.recap.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 3v18h18"/><path d="M8 17v-4"/><path d="M13 17V7"/><path d="M18 17v-8"/>
                </svg>
                Report Recap
            </a>
            <a href="{{ route('admin.announcements.index') }}"
               class="sidebar-item {{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m3 11 18-5v12L3 13v-2Z"/><path d="M11.6 16.8a3 3 0 0 1-5.8-1.6"/><path d="M3 11v2"/>
                </svg>
                Announcements
            </a>
            @endif
            @if ($sidebarRole === 'officer')
                <a href="{{ route('officer.assignments.index') }}" class="sidebar-item">Technician Assignments</a>
                <a href="{{ route('officer.feedback.index') }}" class="sidebar-item">Feedback</a>
            @endif
        </nav>

        {{-- User profile & Logout --}}
        @auth
        <div class="sidebar-user">
            <div class="sidebar-avatar">{{ auth()->user()?->initials() ?? 'AD' }}</div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name">{{ auth()->user()->name }}</div>
                <div class="sidebar-user-role">{{ ucfirst(auth()->user()->role) }}</div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="sidebar-logout-btn" title="Logout" aria-label="Logout">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                </button>
            </form>
        </div>
        @endauth
    </aside>

    {{-- Main content area --}}
    <div class="admin-main">
        {{-- Top bar --}}
        <header class="admin-topbar">
            <div class="topbar-left">
                <div class="topbar-title">
                    {{ $topbarTitle ?? ($title ?? ($topTitle ?? (View::hasSection('header_title') ? trim($__env->yieldContent('header_title')) : (View::hasSection('top-title') ? trim($__env->yieldContent('top-title')) : 'Admin')))) }}
                </div>
                @if (isset($breadcrumb) || View::hasSection('breadcrumb') || View::hasSection('header_subtitle'))
                    <div class="topbar-breadcrumb">
                        {{ $breadcrumb ?? (View::hasSection('breadcrumb') ? trim($__env->yieldContent('breadcrumb')) : trim($__env->yieldContent('header_subtitle'))) }}
                    </div>
                @endif
            </div>
            @if (isset($topbarAction))
                {{ $topbarAction }}
            @elseif (View::hasSection('header_actions'))
                @yield('header_actions')
            @elseif (isset($headerActionUrl))
                <a href="{{ $headerActionUrl }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#2563EB] hover:bg-blue-700 text-xs font-semibold text-white shadow-sm transition">
                    <span>+</span> {{ $headerActionLabel ?? 'Add' }}
                </a>
            @endif
        </header>

        {{-- Page body --}}
        <main class="admin-body">
            @if (session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="alert-error">{{ session('error') }}</div>
            @endif

            @if (isset($slot) && (!is_string($slot) || trim($slot) !== ''))
                {{ $slot }}
            @else
                @yield('content')
            @endif
        </main>
    </div>

    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    @stack('scripts')
    @fluxScripts
</body>
</html>
