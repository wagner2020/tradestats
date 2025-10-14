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

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-50">
    <div class="min-h-screen flex flex-col">
        <!-- 🔹 Barra superior moderna -->
        <header class="bg-white shadow-sm border-b border-gray-200">
            <div class="max-w-7xl mx-auto px-6 py-3 flex justify-between items-center">
                <!-- Logo + título -->
                <div class="flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                         stroke-width="1.5" stroke="currentColor" class="w-6 h-6 text-gray-700">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M3 13.125C3 12.504 3.504 12 4.125 12h15.75c.621 0 1.125.504 1.125 1.125v6.75A2.625 2.625 0 0118.375 22.5H5.625A2.625 2.625 0 013 19.875v-6.75zM8.25 9.375v-1.5a3.75 3.75 0 117.5 0v1.5" />
                    </svg>
                    <h1 class="text-lg font-semibold text-gray-800">FinAnalyzer</h1>
                    <span class="text-xs text-gray-500 bg-gray-100 px-2 py-1 rounded">Painel de Estratégias</span>
                </div>

                <!-- Usuário logado -->
                <div class="flex items-center gap-3">
                    <span class="text-sm text-gray-600">{{ Auth::user()->name ?? 'Usuário' }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-sm text-gray-500 hover:text-gray-900 transition">
                            Sair
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <!-- 🔹 Conteúdo principal -->
        <main class="flex-1">
            @hasSection('content')
                @yield('content')
            @else
                {{ $slot ?? '' }}
            @endif
        </main>

        @stack('modals')
        @stack('scripts')
    </div>
    </body>
</html>
