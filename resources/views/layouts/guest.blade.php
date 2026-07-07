<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        <link href="https://fonts.bunny.net/css?family=anton:400&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col justify-center items-center px-4 py-10 bg-brand-beige">
            <div class="w-full sm:max-w-md">
                <div class="flex flex-col items-center mb-6">
                    <a href="/">
                        <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'SGT') }}" class="w-16 h-16">
                    </a>
                    <h1 class="mt-3 font-display text-2xl tracking-wide text-brand-black">SGT</h1>
                </div>

                <div class="bg-white shadow-xl rounded-2xl overflow-hidden">
                    <div class="accent-bar"></div>
                    <div class="px-6 py-8 sm:px-8">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
