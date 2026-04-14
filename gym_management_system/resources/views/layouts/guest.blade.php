<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>GymFlow Admin</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased">
        <div class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(62,168,255,.15),transparent_28%),radial-gradient(circle_at_80%_0%,rgba(33,208,122,.12),transparent_25%)]"></div>
            <div class="absolute -left-16 top-20 h-52 w-52 rounded-full bg-cyan-500/10 blur-3xl"></div>
            <div class="absolute -right-10 bottom-10 h-60 w-60 rounded-full bg-emerald-500/10 blur-3xl"></div>

            <div class="relative w-full max-w-md">
                <div class="mb-6 text-center">
                    <div class="mx-auto mb-4 grid h-11 w-11 place-content-center rounded-xl bg-slate-100 text-slate-900 font-black">G</div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-100">Gym Flow Admin</h1>
                    <p class="mt-2 text-sm text-slate-400">Sign in to access the admin dashboard</p>
                </div>

                <div class="gf-panel p-6 sm:p-7">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </body>
</html>
