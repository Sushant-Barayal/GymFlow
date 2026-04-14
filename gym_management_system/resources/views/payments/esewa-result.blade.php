<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Payment Status | GymFlow</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased">
        <div class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_15%_15%,rgba(62,168,255,.16),transparent_28%),radial-gradient(circle_at_85%_0%,rgba(33,208,122,.11),transparent_25%)]"></div>

            <div class="relative w-full max-w-xl">
                <div class="gf-panel p-6 sm:p-8">
                    <div class="mb-4 inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $status === 'success' ? 'bg-emerald-500/20 text-emerald-200' : ($status === 'pending' ? 'bg-amber-500/20 text-amber-200' : 'bg-rose-500/20 text-rose-200') }}">
                        {{ strtoupper($status) }}
                    </div>

                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-100">eSewa Payment {{ ucfirst($status) }}</h1>
                    <p class="mt-2 text-sm text-slate-300">{{ $message }}</p>

                    <div class="mt-5 space-y-2 rounded-xl border border-slate-700 bg-slate-900/70 p-4 text-sm text-slate-300">
                        <p><span class="text-slate-500">Reference:</span> {{ $reference !== '' ? $reference : '-' }}</p>
                        <p><span class="text-slate-500">Gateway Status:</span> {{ $gatewayStatus !== '' ? $gatewayStatus : '-' }}</p>
                    </div>

                    <div class="mt-6 flex flex-wrap gap-2">
                        <a href="http://localhost:3000/" class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800">Go Home</a>
                        @auth
                            <a href="http://localhost:3000/member-dashboard" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">Open Profile</a>
                        @else
                            <a href="http://localhost:3000/member-dashboard" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">Login</a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
