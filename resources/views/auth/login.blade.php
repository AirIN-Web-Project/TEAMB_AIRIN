<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - AirIN Clean Water Disruption Reporting & Handling System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#0B1120] min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-[420px] bg-white rounded-2xl shadow-2xl p-8">
        <div class="flex flex-col items-center text-center mb-7">
            <div class="w-12 h-12 rounded-xl bg-[#2563EB] flex items-center justify-center text-white font-bold text-xl shadow-md mb-4">
                A
            </div>
            <h1 class="text-xl font-bold text-slate-900">AirIN</h1>
            <p class="text-xs text-slate-500 mt-1">Clean Water Disruption Reporting &amp; Handling System</p>
        </div>

        @if (session('success'))
            <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 p-3 text-xs text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 p-3 text-xs text-red-600">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                       placeholder="you@example.com"
                       class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                <input type="password" id="password" name="password" required
                       placeholder="••••••••"
                       class="w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            </div>

            <div class="flex items-center justify-between pt-0.5">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#2563EB] focus:ring-[#2563EB]">
                    <span class="text-xs text-slate-600">Remember me</span>
                </label>
                <a href="{{ route('register') }}" class="text-xs font-medium text-[#2563EB] hover:underline">
                    Create resident account
                </a>
            </div>

            <button type="submit"
                    class="w-full bg-[#2563EB] hover:bg-blue-700 text-white font-semibold text-sm py-2.5 rounded-lg shadow-sm transition cursor-pointer mt-2">
                Sign In to Dashboard
            </button>
        </form>

        @if (app()->environment('local'))
            <section class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4" aria-labelledby="quick-login-heading">
                <div class="mb-3">
                    <h2 id="quick-login-heading" class="text-sm font-bold text-slate-800">Quick Login (Development Only)</h2>
                    <p class="mt-1 text-[11px] text-slate-500">Choose an account to fill the form, then press Sign In.</p>
                </div>

                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <button type="button" data-quick-login data-email="admin@airin.id" data-password="password" class="group rounded-lg border border-blue-200 bg-white px-3 py-3 text-left transition hover:border-blue-400 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-blue-500/40">
                        <span class="mb-1 block text-xs font-bold text-blue-700">Admin</span>
                        <span class="block break-all text-[10px] text-slate-500">admin@airin.id</span>
                        <span class="mt-1 block text-[10px] text-slate-400">Password: password</span>
                    </button>
                    <button type="button" data-quick-login data-email="budi@airin.id" data-password="password" class="group rounded-lg border border-violet-200 bg-white px-3 py-3 text-left transition hover:border-violet-400 hover:bg-violet-50 focus:outline-none focus:ring-2 focus:ring-violet-500/40">
                        <span class="mb-1 block text-xs font-bold text-violet-700">Officer</span>
                        <span class="block break-all text-[10px] text-slate-500">budi@airin.id</span>
                        <span class="mt-1 block text-[10px] text-slate-400">Password: password</span>
                    </button>
                    <button type="button" data-quick-login data-email="test@example.com" data-password="password" class="group rounded-lg border border-emerald-200 bg-white px-3 py-3 text-left transition hover:border-emerald-400 hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500/40">
                        <span class="mb-1 block text-xs font-bold text-emerald-700">Resident</span>
                        <span class="block break-all text-[10px] text-slate-500">test@example.com</span>
                        <span class="mt-1 block text-[10px] text-slate-400">Password: password</span>
                    </button>
                </div>
            </section>
        @endif

        @if (app()->environment('local'))
            <div class="mt-6 pt-5 border-t border-slate-100 text-center">
                <p class="text-[11px] text-slate-400">
                    Default credentials: <span class="font-semibold text-[#2563EB]">admin@airin.id</span> / <span class="font-semibold text-[#2563EB]">password</span>
                </p>
            </div>
        @endif
    </div>
    @if (app()->environment('local'))
        <script>
            document.querySelectorAll('[data-quick-login]').forEach((button) => {
                button.addEventListener('click', () => {
                    const email = document.getElementById('email');
                    const password = document.getElementById('password');

                    email.value = button.dataset.email;
                    password.value = button.dataset.password;
                    email.dispatchEvent(new Event('input', { bubbles: true }));
                    password.dispatchEvent(new Event('input', { bubbles: true }));
                });
            });
        </script>
    @endif
</body>
</html>
