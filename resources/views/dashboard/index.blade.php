<x-app-layout>
    <div
        x-data="{
            abrirModal: false,
            lado: '{{ $filtros['lado'] ?? 'COMPRA' }}',
            setLado(v){ this.lado=v; document.getElementById('lado').value=v },
            showAlert: {{ session('alert') ? 'true' : 'false' }}
        }"
        class="py-8 px-6 space-y-6 max-w-7xl mx-auto"
        x-init="if(showAlert){ setTimeout(()=> showAlert=false, 6000) }"
    >
        {{-- Cabeçalho --}}
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-semibold text-gray-900">Painel de Estratégias</h1>
            <div class="space-x-2">
                <a href="{{ route('export.pdf') }}" class="px-4 py-2 bg-gray-900 text-white rounded-lg hover:bg-gray-800 transition">Exportar PDF</a>
                <a href="{{ route('export.csv') }}" class="px-4 py-2 bg-gray-900 text-white rounded-lg hover:bg-gray-800 transition">Exportar CSV</a>
            </div>
        </div>

        {{-- Mensagens --}}
        @if(session('ok'))
            <div class="bg-green-50 border border-green-300 text-green-800 px-4 py-3 rounded-lg flex items-center gap-2">
                ✅ {{ session('ok') }}
            </div>
        @endif

        @if(session('alert'))
            <div
                x-show="showAlert"
                x-transition.duration.500ms
                class="bg-yellow-50 border border-yellow-300 text-yellow-800 px-4 py-3 rounded-lg flex items-center gap-2 shadow"
            >
                {{ session('alert') }}
            </div>
        @endif

        {{-- Filtros --}}
        <div class="bg-white shadow rounded-xl p-6 border border-gray-200 space-y-4">
            <div class="flex justify-between items-center">
                <h2 class="text-lg font-semibold text-gray-800">Filtros</h2>
                <button @click="abrirModal = true" class="text-gray-600 hover:text-gray-900 flex items-center gap-1 text-sm">
                    ⚙️ <span>Critérios de Entrada</span>
                </button>
            </div>

            <form
                method="POST"
                action="{{ route('dashboard.processar') }}"
                class="space-y-4"
                x-on:submit.prevent="$el.submit()"
            >
                @csrf
                <input type="hidden" name="lado" id="lado" value="{{ $filtros['lado'] ?? 'COMPRA' }}">

                {{-- Compra/Venda --}}
                <div class="flex space-x-2">
                    <button
                        type="button"
                        @click="setLado('COMPRA'); $el.form.submit();"
                        :class="lado === 'COMPRA' ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                        class="w-1/2 py-2 rounded-lg font-medium transition">
                        Compra
                    </button>
                    <button
                        type="button"
                        @click="setLado('VENDA'); $el.form.submit();"
                        :class="lado === 'VENDA' ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                        class="w-1/2 py-2 rounded-lg font-medium transition">
                        Venda
                    </button>
                </div>

                {{-- Campos --}}
                <div class="grid grid-cols-4 gap-4">
                    <div>
                        <label class="text-sm text-gray-600">Data Inicial</label>
                        <input type="date" name="data_inicio" value="{{ $filtros['data_inicio'] }}" class="w-full border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Data Final</label>
                        <input type="date" name="data_fim" value="{{ $filtros['data_fim'] }}" class="w-full border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Variação % Mínima</label>
                        <input type="number" name="x_percent" step="0.01" value="{{ $filtros['x_percent'] }}" class="w-full border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Ativos (opcional)</label>
                        <select id="tickers" name="tickers[]" multiple class="w-full border-gray-300 rounded-lg">
                            @php
                                $tickersSelecionados = collect(explode(',', $filtros['tickers'] ?? ''))
                                    ->filter()
                                    ->map('trim')
                                    ->toArray();
                            @endphp
                            @foreach($ativos as $t)
                                <option value="{{ $t }}" {{ in_array($t, $tickersSelecionados) ? 'selected' : '' }}>
                                    {{ $t }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <button type="submit" class="w-full bg-gray-900 text-white py-2 rounded-lg hover:bg-gray-800 transition">
                    Aplicar Filtros
                </button>
            </form>
        </div>

        {{-- KPIs --}}
        @if(!empty($kpis))
            <div class="grid grid-cols-4 gap-4">
                <div class="bg-white border border-gray-200 shadow rounded-xl p-4">
                    <p class="text-sm text-gray-500">Ativos Aprovados</p>
                    <h3 class="text-2xl font-bold text-gray-800">{{ $kpis['aprovados'] ?? 0 }}</h3>
                    <p class="text-green-600 text-xs mt-1">+{{ number_format($kpis['taxa_aprovacao'] ?? 0, 2) }}%</p>
                </div>

                <div class="bg-white border border-gray-200 shadow rounded-xl p-4">
                    <p class="text-sm text-gray-500">Taxa Média de Ganho</p>
                    <h3 class="text-2xl font-bold text-gray-800">{{ number_format($kpis['melhor_ganho'] ?? 0, 2, ',', '.') }}%</h3>
                </div>

                <div class="bg-white border border-gray-200 shadow rounded-xl p-4">
                    <p class="text-sm text-gray-500">Resultado Médio</p>
                    <h3 class="text-2xl font-bold text-gray-800">{{ number_format(($kpis['melhor_ganho'] ?? 0) - abs($kpis['pior_perda'] ?? 0), 2, ',', '.') }}%</h3>
                </div>

                <div class="bg-white border border-gray-200 shadow rounded-xl p-4">
                    <p class="text-sm text-gray-500">Volume Médio</p>
                    <h3 class="text-2xl font-bold text-gray-800">R$ 6.582k</h3>
                </div>
            </div>
        @endif

        {{-- Tabela --}}
        @if(!empty($metricas))
            <div x-data="{ search: '' }" class="bg-white shadow rounded-xl p-6">
                <div class="mb-3">
                    <input x-model="search" type="text" placeholder="Buscar por ticker..." class="border-gray-300 rounded-lg w-1/3">
                </div>
                <table class="w-full text-sm text-left text-gray-700">
                    <thead>
                    <tr class="border-b">
                        <th class="py-2">Ação</th>
                        <th>Ganhos</th>
                        <th>Ganho (%)</th>
                        <th>Perdas</th>
                        <th>Perda (%)</th>
                        <th>Trades</th>
                        <th>Resultado (%)</th>
                        <th>Perda Máx (%)</th>
                        <th>Ganho Máx (%)</th>
                        <th>Ganho Médio (%)</th>
                        <th>Volume Médio</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($metricas as $m)
                        <tr class="hover:bg-gray-50 border-b"
                            x-show="!search || '{{ $m->ticker }}'.toLowerCase().includes(search.toLowerCase())">
                            <td>{{ $m->ticker }}</td>
                            <td>{{ $m->ganhos }}</td>
                            <td class="text-green-600 font-semibold">{{ number_format($m->ganhoPercent, 2, ',', '.') }}%</td>
                            <td>{{ $m->perdas }}</td>
                            <td class="text-red-600 font-semibold">{{ number_format($m->perdaPercent, 2, ',', '.') }}%</td>
                            <td>{{ $m->trades }}</td>
                            <td>{{ number_format($m->resultadoPercent, 2, ',', '.') }}%</td>
                            <td>{{ number_format($m->perdaMax, 2, ',', '.') }}%</td>
                            <td>{{ number_format($m->ganhoMax, 2, ',', '.') }}%</td>
                            <td>{{ number_format($m->ganhoMedio, 2, ',', '.') }}%</td>
                            <td>{{ number_format($m->volumeMedio, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center text-gray-400">Nenhum resultado encontrado.</div>
        @endif
    </div>

    {{-- Modal Critérios --}}
    <div x-show="abrirModal" x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div @click.away="abrirModal=false"
             class="bg-white w-full max-w-lg rounded-xl shadow-xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-800">Critérios de Entrada</h3>
                <button class="text-gray-500 hover:text-gray-700" @click="abrirModal=false">✕</button>
            </div>

            <form
                method="POST"
                action="{{ route('criterios.update') }}"
                class="space-y-4"
                @submit.prevent="
        $el.submit();
        setTimeout(() => { abrirModal = false }, 500);
    "
            >
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm text-gray-600">Ganho mín. (%)</label>
                        <input type="number" step="0.01" name="ganho_min_percent"
                               value="{{ old('ganho_min_percent', \App\Models\CriterioEntrada::global()->ganho_min_percent) }}"
                               class="w-full border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Trades mín.</label>
                        <input type="number" name="trades_min"
                               value="{{ old('trades_min', \App\Models\CriterioEntrada::global()->trades_min) }}"
                               class="w-full border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Exigir resultado positivo?</label>
                        <select name="exigir_resultado_positivo" class="w-full border-gray-300 rounded-lg">
                            @php $on = \App\Models\CriterioEntrada::global()->exigir_resultado_positivo; @endphp
                            <option value="1" {{ $on ? 'selected' : '' }}>Sim</option>
                            <option value="0" {{ !$on ? 'selected' : '' }}>Não</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Perda máx. (%)</label>
                        <input type="number" step="0.01" name="perda_max_percent"
                               value="{{ old('perda_max_percent', \App\Models\CriterioEntrada::global()->perda_max_percent) }}"
                               class="w-full border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Ganho médio mín. (%)</label>
                        <input type="number" step="0.01" name="ganho_medio_min_percent"
                               value="{{ old('ganho_medio_min_percent', \App\Models\CriterioEntrada::global()->ganho_medio_min_percent) }}"
                               class="w-full border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Volume médio mín.</label>
                        <input type="number" name="volume_medio_min"
                               value="{{ old('volume_medio_min', \App\Models\CriterioEntrada::global()->volume_medio_min) }}"
                               class="w-full border-gray-300 rounded-lg">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="abrirModal=false"
                            class="px-4 py-2 rounded-lg border">Cancelar</button>
                    <button class="px-4 py-2 rounded-lg bg-gray-900 text-white hover:bg-gray-800">
                        Salvar
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Tom Select --}}
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
        <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                new TomSelect('#tickers', {
                    plugins: ['remove_button'],
                    persist: false,
                    create: false,
                    placeholder: 'Selecione ativos',
                    maxOptions: 200
                });
            });
        </script>
    @endpush
</x-app-layout>
