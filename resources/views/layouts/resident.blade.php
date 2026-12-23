<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ filled($title ?? null) ? $title.' · AirIN' : 'AirIN' }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#f5f7fb] text-[13px] text-[#192438] antialiased" style="font-family: Inter, system-ui, sans-serif;">
        <div class="min-h-screen lg:flex">
            <aside class="flex w-full flex-col bg-[#11182b] text-[#b8c2d6] lg:fixed lg:inset-y-0 lg:left-0 lg:w-[232px]">
                <div class="flex items-center gap-2.5 border-b border-white/10 px-5 pb-5 pt-6">
                    <span class="grid size-[30px] place-items-center rounded-[9px] bg-[#3d75ff] text-sm font-extrabold text-white">A</span>
                    <span class="text-[17px] font-extrabold tracking-tight text-white">AirIN</span>
                </div>

                <div class="px-5 pb-2 pt-6 text-[9px] font-semibold uppercase tracking-[0.12em] text-white/35">
                    Resident
                </div>

                <nav class="flex-1 space-y-1 px-3">
                    <a href="{{ route('reports.create') }}" class="flex items-center gap-2.5 rounded-md px-2.5 py-2.5 text-[12px] {{ request()->routeIs('reports.create') ? 'bg-[#315ef2] font-semibold text-white' : 'text-[#aab4c8] transition hover:bg-white/[0.06] hover:text-white' }}">
                    @php
                        $createReportActive = request()->routeIs('reports.create');
                        $reportHistoryActive = request()->routeIs('reports.index', 'reports.show', 'reports.edit', 'reports.photo');
                        $announcementsActive = request()->routeIs('resident.announcements.*');
                        $notificationsActive = request()->routeIs('resident.notifications.*');
                        $feedbackActive = request()->routeIs('resident.feedback.*');
                        $activeNavClasses = 'bg-[#315ef2] font-semibold text-white';
                        $inactiveNavClasses = 'text-[#aab4c8] hover:bg-white/10 hover:text-white';
                    @endphp

                    <a href="{{ route('reports.create') }}" @if($createReportActive) aria-current="page" @endif class="flex items-center gap-2.5 rounded-md px-2.5 py-2.5 text-[12px] transition {{ $createReportActive ? $activeNavClasses : $inactiveNavClasses }}">
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 8v8M8 12h8"/>
                        </svg>
                        Create Report
                        @if (request()->routeIs('reports.create'))
                            <span class="ml-auto size-1.5 rounded-full bg-white/70"></span>
                        @endif
                    </a>

                    <a href="{{ route('reports.index') }}" class="flex items-center gap-2.5 rounded-md px-2.5 py-2.5 text-[12px] {{ request()->routeIs('reports.index') || request()->routeIs('reports.show') || request()->routeIs('reports.timeline') || request()->routeIs('reports.edit') ? 'bg-[#315ef2] font-semibold text-white' : 'text-[#aab4c8] transition hover:bg-white/[0.06] hover:text-white' }}">
                        @if($createReportActive)<span class="ml-auto size-1.5 rounded-full bg-white/70"></span>@endif
                    </a>

                    <a href="{{ route('reports.index') }}" @if($reportHistoryActive) aria-current="page" @endif class="flex items-center gap-2.5 rounded-md px-2.5 py-2.5 text-[12px] transition {{ $reportHistoryActive ? $activeNavClasses : 'text-[#aab4c8] hover:bg-white/[0.06] hover:text-white' }}">
                        <svg class="size-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M8 4h8a2 2 0 0 1 2 2v14l-3-2-3 2-3-2-3 2V6a2 2 0 0 1 2-2Z"/>
                            <path d="M9 8h6M9 12h5"/>
                        </svg>
                        Report History
                        @if($reportHistoryActive)<span class="ml-auto size-1.5 rounded-full bg-white/70"></span>@endif
                    </a>

                    <a href="{{ route('resident.announcements.index') }}" @if($announcementsActive) aria-current="page" @endif class="flex items-center gap-2.5 rounded-md px-2.5 py-2.5 text-[12px] transition {{ $announcementsActive ? $activeNavClasses : $inactiveNavClasses }}">
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m3 11 18-5v12L3 13v-2Z"/><path d="M11.6 16.8a3 3 0 0 1-5.8-1.6"/><path d="M3 11v2"/>
                        </svg>
                        Announcements
                        @if($announcementsActive)<span class="ml-auto size-1.5 rounded-full bg-white/70"></span>@endif
                    </a>

                    <a href="{{ route('notifications.index') }}" class="{{ request()->routeIs('notifications.*') ? 'flex' : 'flex' }} items-center gap-2.5 rounded-md px-2.5 py-2.5 text-[12px] {{ request()->routeIs('notifications.*') ? 'bg-[#315ef2] text-white' : 'text-[#aab4c8] hover:bg-white/[0.06] hover:text-white' }}">
                    <span @if($notificationsActive) aria-current="page" @endif class="flex cursor-default items-center gap-2.5 rounded-md px-2.5 py-2.5 text-[12px] transition {{ $notificationsActive ? $activeNavClasses : 'text-[#aab4c8]' }}">
                        <svg class="size-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5"/>
                            <path d="M9 17a3 3 0 0 0 6 0"/>
                        </svg>
                        Notifications
                        <livewire:pages::notifications.sidebar-count />
                    </a>
                        @if($notificationsActive)<span class="ml-auto size-1.5 rounded-full bg-white/70"></span>@endif
                    </span>

                    <span @if($feedbackActive) aria-current="page" @endif class="flex cursor-default items-center gap-2.5 rounded-md px-2.5 py-2.5 text-[12px] transition {{ $feedbackActive ? $activeNavClasses : 'text-[#aab4c8]' }}">
                        <svg class="size-4 shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M21 12a8 8 0 0 1-8 8H4l2-3a8 8 0 1 1 15-5Z"/>
                        </svg>
                        Feedback
                        @if($feedbackActive)<span class="ml-auto size-1.5 rounded-full bg-white/70"></span>@endif
                    </span>
                </nav>

                <div class="border-t border-white/10 px-5 py-4">
                    <div class="flex items-center gap-2.5">
                        <span class="grid size-[30px] place-items-center rounded-full bg-[#35415c] text-[10px] font-semibold text-white">
                            {{ auth()->user()->initials() }}
                        </span>
                        <div class="min-w-0">
                            <div class="truncate text-[11px] font-semibold text-white">{{ auth()->user()->name }}</div>
                            <div class="text-[10px] text-white/45">Resident</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="ml-[40px] mt-2">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 rounded-md px-2.5 py-2 text-[11px] font-medium text-[#aab4c8] transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-blue-400">
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/>
                            </svg>
                            <span>Log out</span>
                        </button>
                    </form>
                </div>
            </aside>

            <main class="min-w-0 flex-1 lg:ml-[232px]">
                <header class="flex min-h-[58px] items-center justify-between border-b border-[#e8edf5] bg-white px-6">
                    <div class="text-[11px] text-[#8993a6]">
                        Resident
                        <span class="mx-1">/</span>
                        <span class="font-semibold text-[#28354a]">{{ $title ?? 'Resident' }}</span>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="rounded-full bg-[#eef2ff] px-3 py-1.5 text-[10px] font-medium text-[#4166de]">
                            Resident
                        </span>
                        <span class="grid size-7 place-items-center rounded-full bg-[#e8edf5] text-[10px] font-semibold text-[#5b6b85]">
                            {{ auth()->user()->initials() }}
                        </span>
                    </div>
                </header>

                <div class="mx-auto w-full max-w-[1300px] px-6 py-7">
                    @yield('content', $slot ?? '')
                </div>
            </main>
        </div>

        @fluxScripts
    </body>
</html>
