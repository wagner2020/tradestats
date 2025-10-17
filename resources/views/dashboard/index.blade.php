<x-app-layout>
    <div
        x-data="{
            lado: '{{ $filtros['lado'] ?? 'COMPRA' }}',
            busca: '',
            setLado(v){ this.lado=v; document.getElementById('lado').value=v; $refs.form.submit(); },
            showAlert: {{ session('alert') ? 'true' : 'false' }}
        }"
        class="py-8 px-6 space-y-6 max-w-7xl mx-auto"
        x-init="if(showAlert){ setTimeout(()=> showAlert=false, 6000) }"
    >

        {{-- Cabeçalho --}}
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-semibold text-gray-900 flex items-center gap-2">
                Painel de Estratégias

            </h1>

            <div class="flex items-center gap-2">
{{--                <a href="{{ route('export.pdf') }}"--}}
{{--                   class="px-4 py-2 bg-white text-gray-700 border border-gray-300 rounded-full hover:bg-gray-100 transition flex items-center gap-2">--}}
{{--                    <span>📄</span> Exportar PDF--}}
{{--                </a>--}}
{{--                <a href="{{ route('export.csv') }}"--}}
{{--                   class="px-4 py-2 bg-white text-gray-700 border border-gray-300 rounded-full hover:bg-gray-100 transition flex items-center gap-2">--}}
{{--                    <span>📑</span> Exportar CSV--}}
{{--                </a>--}}
            </div>
        </div>

        {{-- Alertas --}}
        @if(session('ok'))
            <div class="bg-green-50 border border-green-300 text-green-800 px-4 py-3 rounded-lg flex items-center gap-2">
                ✅ {{ session('ok') }}
            </div>
        @endif
        @if(session('alert'))
            <div x-show="showAlert" x-transition.duration.300ms
                 class="bg-yellow-50 border border-yellow-300 text-yellow-800 px-4 py-3 rounded-lg flex items-center gap-2">
                ⚠️ {{ session('alert') }}
            </div>
        @endif

        {{-- Card de Filtros (igual ao print) --}}
        <div class="bg-white shadow rounded-2xl p-6 border border-gray-200 space-y-5">
            <div class="flex justify-between items-center">
                <h2 class="text-lg font-semibold text-gray-800">Filtros</h2>

                <div class="flex items-center gap-3">

                    {{-- Abre modal de critérios (evento oficial do Jetstream/Breeze) --}}
                    <button type="button" x-data @click="$dispatch('open-modal', 'criterios-modal')"
                            class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 text-gray-700 bg-white hover:bg-gray-100 transition flex items-center gap-2">
                        ⚙️ Critérios de Entrada
                    </button>
                </div>
            </div>

            <form method="POST" x-ref="form" action="{{ route('dashboard.processar') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="lado" id="lado" value="{{ $filtros['lado'] ?? 'COMPRA' }}">
                {{-- Botões Compra / Venda --}}
                <div class="flex gap-3">
                    <button type="button"
                            @click="setLado('COMPRA')"
                            class="w-1/2 py-2 rounded-full font-medium transition"
                            :class="lado==='COMPRA' ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'">
                        Compra
                    </button>
                    <button type="button"
                            @click="setLado('VENDA')"
                            class="w-1/2 py-2 rounded-full font-medium transition"
                            :class="lado==='VENDA' ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'">
                        Venda
                    </button>
                </div>

                {{-- Linha de campos (datas, variação, ativos) --}}
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="text-sm text-gray-600">Data Inicial</label>
                        <input type="date" name="data_inicio" value="{{ $filtros['data_inicio'] }}"
                               class="w-full border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Data Final</label>
                        <input type="date" name="data_fim" value="{{ $filtros['data_fim'] }}"
                               class="w-full border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="text-sm text-gray-600">Variação % Mínima</label>
                        <input type="number" name="x_percent" step="0.01" value="{{ $filtros['x_percent'] }}"
                               class="w-full border-gray-300 rounded-lg" placeholder="2">
                    </div>
                    @php
                        // Normaliza a seleção (prioridade: var explícita -> old() -> filtros string)
                        $selTickers = $tickersSelecionados
                            ?? old('tickers', [])
                            ?? (isset($filtros['tickers']) ? array_filter(array_map('trim', explode(',', $filtros['tickers']))) : []);
                    @endphp
                    <div>
                        <label class="text-sm text-gray-600">Ativos (opcional)</label>
                        <select id="tickers" name="tickers[]" multiple class="w-full border-gray-300 rounded-lg">
                            @foreach($ativos as $t)
                                <option value="{{ $t }}" @selected(in_array($t, $selTickers, true))>
                                    {{ $t }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Aplicar --}}
                <button type="submit"
                        class="w-full bg-gray-900 text-white py-2 rounded-full hover:bg-gray-800 transition">
                    Aplicar Filtros
                </button>
            </form>
        </div>

        {{-- KPIs (cards iguais ao print) --}}
        @if(!empty($kpis))
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <x-kpi label="Ativos Aprovados" :valor="$kpis['aprovados'] ?? 0" :delta="+2" />
                <x-kpi label="Taxa Média de Ganho" :valor="$kpis['melhor_ganho'] ?? 0" sufixo="%" :delta="+1.2" />
                <x-kpi label="Resultado Médio" :valor="$kpis['resultado_medio'] ?? 0" sufixo="%" :delta="+12.79" />
            </div>
        @endif


        {{-- Busca + Tabela (com filtro por ticker no front) --}}
        @if(!empty($metricas))
            <div class="bg-white border border-gray-200 rounded-2xl shadow p-4">
                <div class="relative mb-3">
                    <input type="text" x-model="busca"
                           class="pl-9 pr-3 py-2 border rounded-full w-full"
                           placeholder="Buscar por ticker...">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">🔎</span>
                </div>

                {{-- container com scroll --}}
                <div class="overflow-x-auto">
                    <div class="max-h-[550px] overflow-y-auto"> {{-- ajusta altura conforme sua página --}}
                        <table class="w-full text-sm text-left border-collapse">
                            <thead class="text-gray-500 border-b sticky top-0 bg-white z-10">
                            <tr>
                                <th class="py-2">Ação ⬍</th>
                                <th class="py-2">Ganhos ⬍</th>
                                <th class="py-2">Ganho (%) ⬍</th>
                                <th class="py-2">Perdas ⬍</th>
                                <th class="py-2">Perda (%) ⬍</th>
                                <th class="py-2">Trades ⬍</th>
                                <th class="py-2">Resultado (%) ⬍</th>
                                <th class="py-2">Perda Máx (%) ⬍</th>
                                <th class="py-2">Ganho Máx (%) ⬍</th>
                                <th class="py-2">Ganho Médio (%) ⬍</th>
                                <th class="py-2">Volume Médio ⬍</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($metricas as $m)
                                <tr class="border-t hover:bg-gray-50"
                                    x-show="!busca || '{{ $m->ticker }}'.toLowerCase().includes(busca.toLowerCase())">
                                    <td class="py-2 font-semibold">{{ $m->ticker }}</td>
                                    <td class="py-2">{{ $m->ganhos }}</td>
                                    <td class="py-2 text-green-600">{{ number_format($m->ganhoPercent, 2) }}%</td>
                                    <td class="py-2">{{ $m->perdas }}</td>
                                    <td class="py-2 text-red-600">{{ number_format($m->perdaPercent, 2) }}%</td>
                                    <td class="py-2">{{ $m->trades }}</td>
                                    <td class="py-2">{{ number_format($m->resultadoPercent, 2) }}%</td>
                                    <td class="py-2 text-red-600">{{ number_format($m->perdaMax, 2) }}%</td>
                                    <td class="py-2 text-green-600">{{ number_format($m->ganhoMax, 2) }}%</td>
                                    <td class="py-2">{{ number_format($m->ganhoMedio, 2) }}%</td>
                                    <td class="py-2">{{ number_format($m->volumeMedio, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                @if(empty($metricas))
                    <div class="text-center text-gray-500 py-6">Sem resultados para os filtros informados.</div>
                @endif
            </div>

        @endif

        {{-- Modal de Critérios (evento open/close-modal) --}}
        <x-modal name="criterios-modal">
            <div class="p-6 bg-white rounded-2xl shadow-2xl w-full max-w-2xl mx-auto space-y-6 border border-gray-200">
                <div class="flex justify-between items-center border-b pb-3">
                    <h2 class="text-xl font-semibold text-gray-800 flex items-center gap-2">
                        ⚙️ <span>Critérios de Entrada</span>
                    </h2>
                    <button type="button"
                            @click="$dispatch('close-modal', 'criterios-modal')"
                            class="text-gray-400 hover:text-gray-700 transition text-2xl font-bold leading-none"
                            title="Fechar">
                        &times;
                    </button>
                </div>

                <form method="POST" action="{{ route('criterios.update') }}" class="space-y-5">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="text-sm text-gray-600 font-medium">Ganho Mínimo (%)</label>
                            <input type="number" name="ganho_min_percent" step="0.01" required
                                   value="{{ old('ganho_min_percent', optional($criterio)->ganho_min_percent) }}"
                                   class="w-full border-gray-300 rounded-lg shadow-sm focus:border-gray-900 focus:ring-gray-900">
                        </div>

                        <div>
                            <label class="text-sm text-gray-600 font-medium">Perda Máxima (%)</label>
                            <input type="number" name="perda_max_percent" step="0.01" required
                                   value="{{ old('perda_max_percent', optional($criterio)->perda_max_percent) }}"
                                   class="w-full border-gray-300 rounded-lg shadow-sm focus:border-gray-900 focus:ring-gray-900">
                        </div>

                        <div>
                            <label class="text-sm text-gray-600 font-medium">Ganho Médio Mínimo (%)</label>
                            <input type="number" name="ganho_medio_min_percent" step="0.01" required
                                   value="{{ old('ganho_medio_min_percent', optional($criterio)->ganho_medio_min_percent) }}"
                                   class="w-full border-gray-300 rounded-lg shadow-sm focus:border-gray-900 focus:ring-gray-900">
                        </div>

                        <div>
                            <label class="text-sm text-gray-600 font-medium">Trades Mínimos</label>
                            <input type="number" name="trades_min" required
                                   value="{{ old('trades_min', optional($criterio)->trades_min) }}"
                                   class="w-full border-gray-300 rounded-lg shadow-sm focus:border-gray-900 focus:ring-gray-900">
                        </div>

                        <div class="md:col-span-2">
                            <label class="text-sm text-gray-600 font-medium">Volume Médio Mínimo</label>
                            <input type="number" name="volume_medio_min" required
                                   value="{{ old('volume_medio_min', optional($criterio)->volume_medio_min) }}"
                                   class="w-full border-gray-300 rounded-lg shadow-sm focus:border-gray-900 focus:ring-gray-900">
                        </div>
                    </div>

                    <div class="pt-4 border-t flex justify-end gap-3">
                        <button type="button"
                                @click="$dispatch('close-modal', 'criterios-modal')"
                                class="px-5 py-2 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-100 transition">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-6 py-2 bg-gray-900 text-white rounded-lg hover:bg-gray-800 transition">
                            💾 Salvar Critérios
                        </button>
                    </div>
                </form>
            </div>
        </x-modal>
    </div>


    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css">

        <script>
            new TomSelect('#tickers', {
                plugins: ['remove_button'],
                create: false,
                placeholder: 'Digite para filtrar ativos...',
                maxOptions: 5000, // opcional se você tiver muitos
                persist: false,
            });
        </script>
    @endpush
</x-app-layout>
