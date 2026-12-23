<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'My Tasks' }} - AirIN</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F5F7FB] text-slate-800 antialiased font-sans" style="background-color: #F5F7FB;">
    <div class="min-h-screen flex">

        <aside class="w-60 bg-[#0B1528] text-white flex flex-col justify-between shrink-0" style="width: 240px; background-color: #0B1528;">
            <div>

                <div class="flex items-center gap-3 border-b border-slate-700/40" style="padding: 20px 20px; border-bottom: 1px solid rgba(255,255,255,0.08);">
                    <div class="w-8 h-8 rounded-full bg-[#2563EB] flex items-center justify-center font-bold text-white text-sm shadow-xs" style="width: 32px; height: 32px; background-color: #2563EB;">
                        A
                    </div>
                    <span class="font-bold text-base tracking-tight text-white">AirIN</span>
                </div>


                <div style="padding: 24px 16px;">
                    <p class="px-3 text-[10px] font-semibold uppercase tracking-widest text-slate-400/70 mb-3" style="padding: 0 12px; margin-bottom: 12px;">
                        TECHNICIAN MENU
                    </p>
                    <nav class="space-y-1">
                        <a href="{{ route('technician.tasks.index') }}"
                           class="flex items-center justify-between rounded-xl text-sm font-medium transition {{ request()->routeIs('technician.tasks.*') ? 'bg-[#2563EB] text-white shadow-xs' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
                           style="padding: 10px 14px; border-radius: 12px; {{ request()->routeIs('technician.tasks.*') ? 'background-color: #2563EB;' : '' }}">
                            <span class="flex items-center gap-2.5">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                </svg>
                                My tasks
                            </span>
                            @if(request()->routeIs('technician.tasks.*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-white/90" style="width: 6px; height: 6px;"></span>
                            @endif
                        </a>
                    </nav>
                </div>
            </div>


            @php
                $techRegion = Auth::user()->technician?->region;
                $techAreaLabel = $techRegion?->parent?->parent?->name
                    ?? $techRegion?->parent?->name
                    ?? $techRegion?->name
                    ?? 'Unassigned';
            @endphp
            <div class="border-t border-slate-700/40" style="padding: 16px; border-top: 1px solid rgba(255,255,255,0.08);">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-[#1E293B] border border-white/10 flex items-center justify-center text-[11px] font-semibold text-white shrink-0" style="width: 32px; height: 32px;">
                            {{ Auth::user()->initials() }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-white truncate">{{ Auth::user()->name }}</p>
                            <p class="text-[11px] text-slate-400 truncate">
                                Technician &bull; {{ $techAreaLabel }}
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Sign out" aria-label="Sign out"
                                class="p-1.5 text-slate-400 hover:text-white rounded-lg hover:bg-white/10 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0" style="background-color: #F5F7FB;">
            <header class="bg-white border-b border-slate-200/80 flex items-center justify-between gap-4 sticky top-0 z-30" style="padding: 16px 32px; border-bottom: 1px solid #E2E8F0;">
                <div class="min-w-0">
                    <h1 class="text-lg font-bold text-slate-900 leading-tight">@yield('top-title', 'My tasks')</h1>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">@yield('top-subtitle', 'Repair tasks assigned to you.')</p>
                </div>
                <div class="shrink-0">
                    @yield('header-actions')
                </div>
            </header>

            <main class="flex-1" style="padding: 28px 32px;">
                @if ($notice = session('task-notice'))
                    <p role="status" data-test="task-notice" class="mb-4 rounded-lg border bg-white p-4 text-sm">{{ $notice['text'] }}</p>
                @endif

                @if(session('success'))
                    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        {{ session('error') }}
                    </div>
                @endif

                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
