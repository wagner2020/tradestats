{{-- resources/views/auth/login.blade.php --}}
<x-guest-layout>
    <div class="flex items-center justify-center w-full h-full">
        <div class="bg-white shadow-lg rounded-2xl p-8 w-full max-w-md border border-gray-200">

            {{-- Cabeçalho --}}
            <div class="flex flex-col items-center mb-6">
                {{-- Logo --}}
                <div class="mb-3">
                    <img src="{{ asset('storage/logo.jpeg') }}"
                         alt="Logo FinAnalyzer"
                         class="w-16 h-16 rounded-full object-cover shadow-md border border-gray-200">
                </div>

                {{-- Título --}}
                <h1 class="text-2xl font-semibold text-gray-900">
                    Trader<span class="text-gray-700">Stats</span>
                </h1>

                {{-- Subtítulo --}}
                <p class="text-gray-500 text-sm mt-1 text-center">
                    Entre com suas credenciais para acessar o painel
                </p>
            </div>

            {{-- Formulário de Login --}}
            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                {{-- Email --}}
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                    <input id="email" name="email" type="email" placeholder="seu@email.com"
                           class="mt-1 w-full border-gray-300 rounded-lg shadow-sm focus:ring-gray-800 focus:border-gray-800" required autofocus>
                    @error('email')
                    <p class="text-sm text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Senha --}}
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">Senha</label>
                    <input id="password" name="password" type="password" placeholder="••••••••"
                           class="mt-1 w-full border-gray-300 rounded-lg shadow-sm focus:ring-gray-800 focus:border-gray-800" required>
                    @error('password')
                    <p class="text-sm text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Lembrar e Esqueci Senha --}}
                <div class="flex items-center justify-between">
                    <label class="flex items-center text-sm text-gray-600">
                        <input type="checkbox" name="remember" class="rounded border-gray-300 focus:ring-gray-800">
                        <span class="ml-2">Lembrar de mim</span>
                    </label>

{{--                    @if (Route::has('password.request'))--}}
{{--                        <a href="{{ route('password.request') }}" class="text-sm text-gray-700 hover:text-gray-900 font-medium">--}}
{{--                            Esqueci minha senha--}}
{{--                        </a>--}}
{{--                    @endif--}}
                </div>

                {{-- Botão Entrar --}}
                <button type="submit"
                        class="w-full bg-gray-900 text-white py-2 rounded-lg font-medium hover:bg-gray-800 transition">
                    Entrar
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
