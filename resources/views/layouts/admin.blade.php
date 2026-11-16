<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Region Management') - AirIN Clean Water System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#F8FAFC] text-slate-800 antialiased">
    <div class="min-h-screen flex">
        <aside class="w-64 bg-[#0B1120] text-white flex flex-col justify-between shrink-0">
            <div>
                <div class="px-6 py-6 flex items-center gap-3">
                    <div class="w-9 h-9 rounded-lg bg-[#2563EB] flex items-center justify-center font-bold text-lg text-white shadow-sm">
                        A
                    </div>
                    <span class="font-bold text-lg tracking-tight text-white">AirIN</span>
                </div>

                <div class="px-4 mt-4">
                    <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-3">
                        ADMIN MENU
                    </p>
                    <nav class="space-y-1">
                        <a href="{{ route('admin.regions.index') }}"
                           class="flex items-center justify-between px-3.5 py-2.5 rounded-lg text-sm font-medium bg-[#2563EB] text-white shadow-sm">
                            <span class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                Manage Regions
                            </span>
                            <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                        </a>
                    </nav>
                </div>
            </div>

            <div class="p-4 border-t border-slate-800/80">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-3 min-w-0">
                        @php
                            $userName = Auth::user()->name ?? 'Admin';
                            $initials = collect(explode(' ', $userName))->map(fn($w) => strtoupper(substr($w, 0, 1)))->take(2)->join('');
                        @endphp
                        <div class="w-9 h-9 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center text-xs font-semibold text-slate-200 shrink-0">
                            {{ $initials }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-white truncate">{{ $userName }}</p>
                            <p class="text-[11px] text-slate-400 truncate">Admin &bull; Demo account</p>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" title="Sign Out" class="p-2 text-slate-400 hover:text-white rounded-lg hover:bg-slate-800 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b border-slate-200/80 px-8 py-4 flex items-center justify-between">
                <div>
                    <h1 class="text-base font-bold text-slate-900">@yield('header_title')</h1>
                    <p class="text-xs text-slate-500 mt-0.5">@yield('header_subtitle')</p>
                </div>
                <div class="flex items-center gap-3">
                    @yield('header_actions')
                </div>
            </header>

            <main class="flex-1 px-8 py-6">
                @if (session('success'))
                    <div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between">
                        <span>{{ session('success') }}</span>
                        <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold">&times;</button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800 flex items-center justify-between">
                        <span>{{ session('error') }}</span>
                        <button onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-900 font-bold">&times;</button>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="px-8 py-4 border-t border-slate-200/60 text-[11px] text-slate-400">
                Sample data &bull; Regions used in reports cannot be deleted. Report count includes sub-regions.
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
