<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@isset($pageTitle){{ $pageTitle }}@else @yield('title', 'AirIN Admin') @endisset</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
        <div class="min-h-screen lg:flex">
            <aside class="flex w-full flex-col bg-slate-900 text-white lg:fixed lg:inset-y-0 lg:w-56">
                <a href="{{ route('dashboard') }}" class="flex h-[67px] items-center gap-2 border-b border-slate-800 px-5">
                    <span class="flex size-7 items-center justify-center rounded-lg bg-blue-500 font-bold">A</span>
                    <span class="text-sm font-semibold">AirIN</span>
                </a>

                <nav class="px-3 py-5">
                    <p class="mb-4 px-2 text-[10px] font-medium tracking-wide text-slate-400">OPERATIONS MENU</p>
                    <div class="space-y-1 text-xs">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-md px-3 py-2.5 text-slate-300 hover:bg-slate-800">
                            <span aria-hidden="true">⌂</span> Dashboard
                        </a>
                        <a href="#" class="flex items-center gap-3 rounded-md px-3 py-2.5 text-slate-300 hover:bg-slate-800">
                            <span aria-hidden="true">▣</span> Manage Reports
                        </a>
                        <a href="#" class="flex items-center gap-3 rounded-md px-3 py-2.5 text-slate-300 hover:bg-slate-800">
                            <span aria-hidden="true">◦</span> Manage Users
                        </a>
                        <a href="#" class="flex items-center gap-3 rounded-md px-3 py-2.5 text-slate-300 hover:bg-slate-800">
                            <span aria-hidden="true">♧</span> Manage Regions
                        </a>
                        <a href="{{ route('technicians.index') }}" @class([
                            'flex items-center gap-3 rounded-md px-3 py-2.5',
                            'bg-blue-600 text-white' => request()->routeIs('technicians.*', 'admin.technicians.*'),
                            'text-slate-300 hover:bg-slate-800' => ! request()->routeIs('technicians.*', 'admin.technicians.*'),
                        ])>
                            <span aria-hidden="true">⚒</span> Manage Technicians
                            <span class="ml-auto size-1.5 rounded-full bg-blue-300"></span>
                        </a>
                    </div>
                </nav>

                <div class="mt-auto flex items-center gap-2 border-t border-slate-800 px-3 py-3">
                    <span class="flex size-8 items-center justify-center rounded-full bg-slate-700 text-[10px]">{{ auth()->user()?->initials() ?? 'AD' }}</span>
                    <div class="min-w-0 text-[10px] leading-4">
                        <div class="truncate font-medium">{{ auth()->user()->name }}</div>
                        <div class="text-slate-400">Admin</div>
                    </div>
                </div>
            </aside>

            <main class="min-w-0 flex-1 lg:ml-56">
                <header class="flex min-h-[62px] items-center justify-between border-b border-slate-200 bg-white px-5 py-3 sm:px-7">
                    <div>
                        <h1 class="text-sm font-semibold">@isset($topTitle){{ $topTitle }}@else @yield('top-title', 'Add Technician') @endisset</h1>
                        <p class="mt-0.5 text-[10px] text-slate-500">@isset($breadcrumb){{ $breadcrumb }}@else @yield('breadcrumb', 'Manage Technicians / Add Technician') @endisset</p>
                    </div>
                    @if (isset($headerActionUrl))
                        <a href="{{ $headerActionUrl }}" @class([
                            'inline-flex items-center gap-2 rounded-md px-3 py-2 text-[10px] font-medium',
                            'bg-blue-600 text-white hover:bg-blue-700' => ($headerActionLabel ?? '') === 'Add Technician',
                            'border border-slate-300 hover:bg-slate-50' => ($headerActionLabel ?? '') !== 'Add Technician',
                        ])>
                            @if (($headerActionLabel ?? '') === 'Add Technician')
                                <span aria-hidden="true">+</span>
                            @else
                                <svg aria-hidden="true" class="size-3" viewBox="0 0 16 16" fill="none"><path d="M10 3 5 8l5 5M5 8h8" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            @endif
                            {{ $headerActionLabel }}
                        </a>
                    @else
                        <a href="{{ route('technicians.index') }}" class="inline-flex items-center gap-2 rounded-md border border-slate-300 px-3 py-2 text-[10px] font-medium hover:bg-slate-50">
                            <svg aria-hidden="true" class="size-3" viewBox="0 0 16 16" fill="none"><path d="M10 3 5 8l5 5M5 8h8" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Back to Technicians
                        </a>
                    @endif
                </header>

                <div class="mx-auto max-w-6xl px-5 py-7 sm:px-7">
                    @yield('content')
                    {{ $slot ?? '' }}
                </div>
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
