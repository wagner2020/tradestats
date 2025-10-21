{{-- resources/views/layouts/guest.blade.php --}}
    <!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <link rel="icon" type="image/png" href="{{ asset('storage/logo.jpeg') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('storage/logo.jpeg') }}">
    <meta name="theme-color" content="#3b82f6">
    <title>{{ config('app.name', 'FinAnalyzer') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-50">
<div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0">
    <div>
        {{-- Logo opcional --}}
        {{-- <img src="{{ asset('images/logo.png') }}" alt="Logo" class="w-16 h-16 mx-auto"> --}}
    </div>

    <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
        {{ $slot }}
    </div>
</div>
</body>
</html>
