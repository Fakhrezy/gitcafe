<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>
        @include('partials.head-brand')

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 dark:text-gray-100 antialiased">
        <div relative class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100 dark:bg-gray-900">
            <x-theme-toggle class="absolute top-4 right-4" />
            <a href="/" class="flex flex-col items-center gap-2">
                <x-application-logo class="w-20 h-20" />
                <x-wordmark class="text-3xl" />
            </a>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white dark:bg-gray-800 shadow-md overflow-hidden sm:rounded-card">
                {{ $slot }}
            </div>
        </div>
        <div id="flash" hidden data-success="{{ session('success') }}" data-error="{{ session('error') }}"></div>
    </body>
</html>
