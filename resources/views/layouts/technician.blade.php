<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ filled($title ?? null) ? $title.' · AirIN' : 'AirIN' }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-[#f5f7fb] text-[13px] text-[#192438] antialiased" style="font-family: Inter, system-ui, sans-serif;">
        <header class="border-b border-[#e8edf5] bg-white">
            <div class="flex h-[70px] items-center justify-between gap-4 px-6">
                <a href="{{ route('technician.tasks.index') }}" class="flex items-center gap-3" wire:navigate>
                    <span class="grid size-9 place-items-center rounded-[10px] bg-gradient-to-br from-[#3d8bff] to-[#2563eb] text-lg font-extrabold text-white">A</span>
                    <span class="text-[17px] font-bold tracking-tight text-[#192438]">AirIN</span>
                </a>

                <div class="flex items-center gap-5">
                    <div class="text-right">
                        <div class="text-[13px] font-semibold">{{ auth()->user()->name }}</div>
                        <div class="text-[11px] text-[#8791a4]">Technician</div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-md px-2 py-1.5 text-[11px] font-medium text-[#5b6b85] transition hover:bg-[#f5f7fb] hover:text-[#192438]" data-test="logout">
                            Log out
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-[1240px] flex-1 px-6 py-8">
            {{ $slot }}
        </main>

        <footer class="border-t border-[#e8edf5] py-4 text-center text-[11px] text-[#5b6b85]">
            AirIN • Community clean water service
        </footer>

        @fluxScripts
    </body>
</html>
