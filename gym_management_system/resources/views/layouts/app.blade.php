<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ ($title ?? 'Dashboard') . ' | GymFlow Admin' }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased">
        <livewire:layout.navigation />

        <main class="lg:pl-64">
            <div class="mx-auto max-w-[1440px] px-4 pt-24 sm:px-6 sm:pt-24 lg:px-8 lg:pt-24">
                {{ $slot }}
            </div>
        </main>
    </body>
</html>
