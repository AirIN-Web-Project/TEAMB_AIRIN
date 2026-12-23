@props([
    'title'          => null,
    'topbarTitle'    => null,
    'topbarSubtitle' => null,
])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ filled($title) ? $title.' - '.config('app.name', 'AirIN') : config('app.name', 'AirIN') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* ── Reset ── */
        @layer base {
            *, *::before, *::after { box-sizing: border-box; }
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
            color: #1e293b;
            min-height: 100vh;
        }

        /* ─────────────────────────────────────────
           Sidebar
        ───────────────────────────────────────── */
        .ai-sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: 220px;
            background: #0d1b2e;
            display: flex;
            flex-direction: column;
            z-index: 50;
            overflow-y: auto;
        }

        /* Logo row */
        .ai-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 22px 20px 18px;
            border-bottom: 1px solid rgba(255,255,255,.08);
            flex-shrink: 0;
        }
        .ai-logo-icon {
            width: 34px; height: 34px;
            border-radius: 8px;
            background: #2563eb;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .ai-logo-icon svg { width: 18px; height: 18px; fill: #fff; }
        .ai-logo-text { font-size: 1.05rem; font-weight: 700; color: #fff; letter-spacing: .02em; }

        /* Section label */
        .ai-section-label {
            font-size: .65rem;
            font-weight: 600;
            letter-spacing: .12em;
            color: rgba(255,255,255,.35);
            text-transform: uppercase;
            padding: 20px 20px 8px;
        }

        /* Nav */
        .ai-nav { flex: 1; padding-bottom: 12px; }

        .ai-nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 20px;
            font-size: .855rem;
            color: rgba(255,255,255,.65);
            text-decoration: none;
            transition: background .14s, color .14s;
            position: relative;
        }
        .ai-nav-item:hover { background: rgba(255,255,255,.06); color: #fff; }
        .ai-nav-item.active { background: #2563eb; color: #fff; }
        .ai-nav-item.active::after {
            content: '';
            position: absolute;
            right: 14px; top: 50%; transform: translateY(-50%);
            width: 6px; height: 6px;
            border-radius: 50%;
            background: rgba(255,255,255,.7);
        }
        .ai-nav-item svg { width: 15px; height: 15px; flex-shrink: 0; opacity: .8; }
        .ai-nav-item.active svg { opacity: 1; }

        /* User footer */
        .ai-user {
            padding: 14px 20px;
            border-top: 1px solid rgba(255,255,255,.08);
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }
        .ai-avatar {
            width: 34px; height: 34px;
            border-radius: 50%;
            background: #1e3a5f;
            display: flex; align-items: center; justify-content: center;
            font-size: .74rem; font-weight: 700; color: #fff;
            flex-shrink: 0;
        }
        .ai-user-name { font-size: .82rem; font-weight: 600; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ai-user-role { font-size: .72rem; color: rgba(255,255,255,.45); }
        .ai-logout-btn {
            background: transparent;
            border: none;
            color: rgba(255,255,255,.45);
            padding: 6px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
            transition: background .14s, color .14s;
        }
        .ai-logout-btn:hover { background: rgba(255,255,255,.08); color: #fff; }
        .ai-logout-btn svg { width: 16px; height: 16px; }

        /* ─────────────────────────────────────────
           Main wrapper
        ───────────────────────────────────────── */
        .ai-main {
            margin-left: 220px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ─────────────────────────────────────────
           Top bar
        ───────────────────────────────────────── */
        .ai-topbar {
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
            padding: 0 28px;
            height: 62px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky; top: 0; z-index: 40;
        }
        .ai-topbar-left { flex: 1; min-width: 0; }
        .ai-topbar-title {
            font-size: 1rem;
            font-weight: 700;
            color: #0d1b2e;
            line-height: 1.2;
        }
        .ai-breadcrumb {
            font-size: .75rem;
            color: #6b7280;
            margin-top: 2px;
        }
        .ai-breadcrumb a { color: #6b7280; text-decoration: none; }
        .ai-breadcrumb a:hover { color: #374151; text-decoration: underline; }
        .ai-breadcrumb span { margin: 0 4px; }

        /* Back / action button used by child views */
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 16px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #fff;
            color: #374151;
            font-size: .83rem;
            font-weight: 500;
            text-decoration: none;
            white-space: nowrap;
            transition: background .14s, border-color .14s;
        }
        .btn-back:hover { background: #f9fafb; border-color: #9ca3af; }
        .btn-back svg { width: 14px; height: 14px; }

        /* Primary button (used in index placeholder) */
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 9px 20px; border-radius: 8px; font-size: .88rem; font-weight: 600; cursor: pointer; border: none; text-decoration: none; transition: opacity .14s, background .14s; }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-primary:hover { background: #1d4ed8; }

        /* ─────────────────────────────────────────
           Page body
        ───────────────────────────────────────── */
        .ai-body { padding: 28px; flex: 1; }

        /* ─────────────────────────────────────────
           Cards, form elements, pills — shared
           (needed by create.blade.php)
        ───────────────────────────────────────── */
        .feature-badge { font-size: .68rem; font-weight: 700; letter-spacing: .1em; color: #2563eb; text-transform: uppercase; margin-bottom: 6px; }
        .page-heading  { font-size: 1.45rem; font-weight: 700; color: #0d1b2e; line-height: 1.25; }
        .page-subtitle { font-size: .84rem; color: #6b7280; margin-top: 4px; }

        .card-grid { display: grid; grid-template-columns: 1fr 320px; gap: 20px; margin-top: 22px; }
        .card { background: #fff; border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,.07), 0 1px 2px rgba(0,0,0,.04); }
        .card-header { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 20px; }
        .card-title   { font-size: 1rem; font-weight: 700; color: #0d1b2e; }
        .card-required { font-size: .78rem; color: #6b7280; }

        .form-group { margin-bottom: 18px; }
        .form-label { display: block; font-size: .83rem; font-weight: 600; color: #374151; margin-bottom: 6px; }
        .form-control { display: block; width: 100%; padding: 9px 13px; border: 1.5px solid #d1d5db; border-radius: 8px; font-size: .88rem; color: #111827; background: #fff; appearance: none; -webkit-appearance: none; transition: border-color .14s, box-shadow .14s; }
        .form-control:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
        .form-control.is-invalid { border-color: #ef4444; }
        .form-control.is-invalid:focus { box-shadow: 0 0 0 3px rgba(239,68,68,.12); }
        textarea.form-control { resize: vertical; min-height: 100px; }

        .select-wrapper { position: relative; }
        .select-wrapper::after { content: ''; position: absolute; right: 13px; top: 50%; transform: translateY(-50%); width: 0; height: 0; border-left: 4px solid transparent; border-right: 4px solid transparent; border-top: 6px solid #6b7280; pointer-events: none; }

        .form-error { font-size: .78rem; color: #ef4444; margin-top: 5px; }
        .form-hint  { font-size: .78rem; color: #6b7280; margin-top: 5px; }
        .form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        @media (max-width: 640px) { .form-row-2 { grid-template-columns: 1fr; } }

        .alert-error   { background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 11px 16px; font-size: .83rem; color: #dc2626; margin-bottom: 18px; display: flex; align-items: center; gap: 8px; }
        .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 11px 16px; font-size: .83rem; color: #15803d; margin-bottom: 18px; display: flex; align-items: center; gap: 8px; }
        .alert-icon { flex-shrink: 0; width: 16px; height: 16px; }

        .form-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px; }
        .btn-secondary { background: #f3f4f6; color: #374151; border: 1.5px solid #d1d5db; }
        .btn-secondary:hover { background: #e5e7eb; }

        .info-section { margin-bottom: 18px; }
        .info-title   { font-size: .78rem; font-weight: 700; color: #374151; margin-bottom: 8px; }
        .info-text    { font-size: .8rem; color: #6b7280; line-height: 1.5; }

        .pill-row { display: flex; flex-wrap: wrap; gap: 6px; margin: 8px 0; }
        .pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 11px; border-radius: 20px; font-size: .75rem; font-weight: 500; }
        .pill-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
        .pill-low    { background: #f3f4f6; color: #374151; border: 1px solid #e5e7eb; } .pill-low    .pill-dot { background: #9ca3af; }
        .pill-medium { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; } .pill-medium .pill-dot { background: #3b82f6; }
        .pill-high   { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; } .pill-high   .pill-dot { background: #f97316; }
        .pill-urgent { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; } .pill-urgent .pill-dot { background: #ef4444; }
        .pill-active { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; } .pill-active .pill-dot { background: #22c55e; }
        .pill-inactive { background: #f3f4f6; color: #6b7280; border: 1px solid #e5e7eb; } .pill-inactive .pill-dot { background: #9ca3af; }

        .info-divider { border: none; border-top: 1px solid #f3f4f6; margin: 14px 0; }
    </style>
</head>
<body>

    {{-- ═══════════════ Sidebar ═══════════════ --}}
    <aside class="ai-sidebar">

        {{-- Logo --}}
        <div class="ai-logo">
            <div class="ai-logo-icon">
                <svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                    <path d="M10 2C7 6 4 9 4 12a6 6 0 0012 0c0-3-3-6-6-10z"/>
                </svg>
            </div>
            <span class="ai-logo-text">AirIN</span>
        </div>

        {{-- Navigation --}}
        <nav class="ai-nav">
            <div class="ai-section-label">Operations Menu</div>

            <a href="{{ Route::has('dashboard') ? route('dashboard') : '#' }}"
               class="ai-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                    <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                </svg>
                Dashboard
            </a>

            @if (Route::has('reports.index') && auth()->user()?->role === 'resident')
            <a href="{{ route('reports.index') }}"
               class="ai-nav-item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                </svg>
                Manage Reports
            </a>
            @endif

            @if (Route::has('admin.regions.index'))
            <a href="{{ route('admin.regions.index') }}"
               class="ai-nav-item {{ request()->routeIs('admin.regions.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="2"/>
                    <path d="M12 2v4m0 12v4M4.93 4.93l2.83 2.83m8.48 8.48 2.83 2.83M2 12h4m12 0h4M4.93 19.07l2.83-2.83m8.48-8.48 2.83-2.83"/>
                </svg>
                Manage Regions
            </a>
            @endif

            @if (Route::has('technicians.index'))
            <a href="{{ route('technicians.index') }}"
               class="ai-nav-item {{ request()->routeIs('technicians.*', 'admin.technicians.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>
                </svg>
                Manage Technicians
            </a>
            @endif

            <a href="{{ route('admin.issue-categories.index') }}"
               class="ai-nav-item {{ request()->routeIs('admin.issue-categories.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/>
                    <line x1="7" y1="7" x2="7.01" y2="7"/>
                </svg>
                Issue Categories
            </a>
        </nav>

        {{-- Signed-in user info & Logout --}}
        @auth
            <div class="ai-user">
                <div class="ai-avatar">{{ auth()->user()->initials() }}</div>
                <div style="flex:1; min-width:0;">
                    <div class="ai-user-name">{{ auth()->user()->name }}</div>
                    <div class="ai-user-role">{{ ucfirst(auth()->user()->role) }}</div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="ai-logout-btn" title="Logout" aria-label="Logout">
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

    {{-- ═══════════════ Main area ═══════════════ --}}
    <div class="ai-main">

        {{-- Top bar --}}
        <header class="ai-topbar">
            <div class="ai-topbar-left">
                <div class="ai-topbar-title">{{ $topbarTitle ?? $title ?? 'Admin' }}</div>
                @isset($topbarSubtitle)
                    <div class="ai-breadcrumb">{{ $topbarSubtitle }}</div>
                @elseif(isset($breadcrumb))
                    <div class="ai-breadcrumb">{{ $breadcrumb }}</div>
                @endisset
            </div>
            @isset($topbarAction)
                {{ $topbarAction }}
            @endisset
        </header>

        {{-- Page content --}}
        <main class="ai-body">
            {{ $slot }}
        </main>
    </div>

</body>
</html>
