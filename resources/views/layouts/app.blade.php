<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <link rel="icon" type="image/png" href="{{ asset('storage/logo.jpeg') }}">
        <link rel="shortcut icon" type="image/png" href="{{ asset('storage/logo.jpeg') }}">
        <meta name="theme-color" content="#3b82f6">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        <script src="//unpkg.com/alpinejs" defer></script>
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.tailwindcss.min.css">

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
                    {{-- Logo --}}
                    <img src="{{ asset('storage/logo.jpeg') }}"
                         alt="Logo FinAnalyzer"
                         class="w-10 h-10 rounded-full object-cover shadow-sm border border-gray-200">

                    {{-- Título e subtítulo --}}
                    <div class="flex flex-col">
                        <div class="flex items-center gap-2">
                            <h1 class="text-lg font-semibold text-gray-800">TraderStats</h1>
                            <span class="text-xs text-gray-500 bg-gray-100 px-2 py-0.5 rounded">Painel de Estratégias</span>


                        </div>
                    </div>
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
