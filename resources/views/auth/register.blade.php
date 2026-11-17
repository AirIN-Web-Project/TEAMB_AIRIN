<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - AirIN Clean Water Disruption Reporting & Handling System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#0B1120] min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-[440px] bg-white rounded-2xl shadow-2xl p-8">
        <div class="flex flex-col items-center text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-[#2563EB] flex items-center justify-center text-white font-bold text-xl shadow-md mb-4">
                A
            </div>
            <h1 class="text-xl font-bold text-slate-900">AirIN</h1>
            <p class="text-xs text-slate-500 mt-1">Create a Resident Account</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 p-3 text-xs text-red-600">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('register.store') }}" method="POST" class="space-y-3.5">
            @csrf
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">Full Name</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required
                       placeholder="e.g. Rina Sari"
                       class="w-full rounded-lg border border-slate-200 px-3.5 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            </div>

            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required
                       placeholder="resident@airin.id"
                       class="w-full rounded-lg border border-slate-200 px-3.5 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1">Phone Number</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                           placeholder="08123456789"
                           class="w-full rounded-lg border border-slate-200 px-3.5 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>

                <div>
                    <label for="region_id" class="block text-xs font-semibold text-slate-700 mb-1">Home Region</label>
                    <select id="region_id" name="region_id" required
                            class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 bg-white focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                        <option value="">Select region</option>
                        @foreach ($regions as $region)
                            <option value="{{ $region->id }}" @selected(old('region_id') == $region->id)>
                                {{ $region->code }} - {{ $region->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1">Password</label>
                    <input type="password" id="password" name="password" required
                           placeholder="Min. 8 characters"
                           class="w-full rounded-lg border border-slate-200 px-3.5 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">Confirm Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required
                           placeholder="Repeat password"
                           class="w-full rounded-lg border border-slate-200 px-3.5 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
            </div>

            <button type="submit"
                    class="w-full bg-[#2563EB] hover:bg-blue-700 text-white font-semibold text-sm py-2.5 rounded-lg shadow-sm transition cursor-pointer mt-2">
                Register Account
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-slate-100 text-center">
            <p class="text-xs text-slate-500">
                Already have an account?
                <a href="{{ route('login') }}" class="font-semibold text-[#2563EB] hover:underline">Sign in here</a>
            </p>
        </div>
    </div>
</body>
</html>
