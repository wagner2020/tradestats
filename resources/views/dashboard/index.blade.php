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

            <!-- Botões de ações -->
            <div x-data="{ showImp:false, showAtivo:false }" class="flex flex-wrap items-center gap-3 mb-6">


                <button
                    @click="showImp = true"
                    style="
                            background-color: #3b82f6;
                            color: #ffffff;
                            font-weight: 600;
                            border: none;
                            border-radius: 8px;
                            padding: 8px 16px;
                            display: inline-flex;
                            align-items: center;
                            gap: 8px;
                            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
                            cursor: pointer;
                            transition: background-color 0.2s ease-in-out;
                        "
                    onmouseover="this.style.backgroundColor='#2563eb'"
                    onmouseout="this.style.backgroundColor='#3b82f6'"
                >
                    <svg xmlns="http://www.w3.org/2000/svg"
                         width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9H9m10.418 2H15m-6 9v-5h-.582m-3.946-2a8.001 8.001 0 0115.356 2H15"/>
                    </svg>
                    <span>Forçar Importação</span>
                </button>

                <!-- Botão Cadastrar Ativo -->
                <button
                    @click="showAtivo = true"
                    style="
                        background-color: #10b981;
                        color: #ffffff;
                        font-size: 14px;
                        font-weight: 600;
                        border: none;
                        border-radius: 8px;
                        padding: 8px 16px;
                        display: inline-flex;
                        align-items: center;
                        gap: 8px;
                        cursor: pointer;
                        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
                        transition: background-color 0.2s ease-in-out;
    "
                    onmouseover="this.style.backgroundColor='#059669'"
                    onmouseout="this.style.backgroundColor='#10b981'"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 4v16m8-8H4"/>
                    </svg>
                    Cadastrar Ativo
                </button>

                <!-- Modal Forçar Importação -->
                <div
                    x-show="showImp"
                    x-cloak
                    class="fixed inset-0 z-40 bg-black/40 backdrop-blur-sm flex items-center justify-center p-4"
                >
                    <div
                        @click.away="showImp=false"
                        class="bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-200 rounded-2xl shadow-xl w-full max-w-md p-6 space-y-5 transition-all"
                    >
                        <h3 class="text-lg font-semibold">Forçar Importação Manual</h3>
                        <form method="POST" action="{{ route('importar.manual') }}" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-sm font-medium">Ticker</label>
                                <input name="ticker" required placeholder="Ex: PETR4.SA"
                                       class="w-full mt-1 border border-slate-300 dark:border-slate-600 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium">Início</label>
                                    <input type="date" name="inicio" required
                                           class="w-full mt-1 border border-slate-300 dark:border-slate-600 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium">Fim</label>
                                    <input type="date" name="fim" required
                                           class="w-full mt-1 border border-slate-300 dark:border-slate-600 rounded-lg px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                </div>
                            </div>

                            <div class="flex justify-end gap-2 pt-3">
                                <button type="button" @click="showImp=false"
                                        class="px-4 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                    Cancelar
                                </button>
                                <button
                                    style="
                                            background-color: #3b82f6;
                                            color: #ffffff;
                                            font-size: 14px;
                                            font-weight: 500;
                                            border: none;
                                            border-radius: 8px;
                                            padding: 8px 16px;
                                            cursor: pointer;
                                            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
                                            transition: background-color 0.2s ease-in-out;
    "
                                    onmouseover="this.style.backgroundColor='#2563eb'"
                                    onmouseout="this.style.backgroundColor='#3b82f6'"
                                >
                                    Importar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Modal Cadastrar Ativo -->
                <div
                    x-show="showAtivo"
                    x-cloak
                    class="fixed inset-0 z-40 bg-black/40 backdrop-blur-sm flex items-center justify-center p-4"
                >
                    <div
                        @click.away="showAtivo=false"
                        class="bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-200 rounded-2xl shadow-xl w-full max-w-md p-6 space-y-5 transition-all"
                    >
                        <h3 class="text-lg font-semibold">Cadastrar Novo Ativo</h3>
                        <form method="POST" action="{{ route('ativos.store') }}" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium">Ticker</label>
                                    <input name="ticker" required placeholder="PETR4.SA"
                                           class="w-full mt-1 border border-slate-300 dark:border-slate-600 rounded-lg px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium">Mercado</label>
                                    <input name="mercado" placeholder="B3"
                                           class="w-full mt-1 border border-slate-300 dark:border-slate-600 rounded-lg px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium">Nome</label>
                                <input name="nome" placeholder="Petrobras PN"
                                       class="w-full mt-1 border border-slate-300 dark:border-slate-600 rounded-lg px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium">Fonte</label>
                                    <input name="fonte" value="manual"
                                           class="w-full mt-1 border border-slate-300 dark:border-slate-600 rounded-lg px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                </div>
                                <label class="inline-flex items-center gap-2 mt-7">
                                    <input type="checkbox" name="habilitado" value="1" checked
                                           class="h-4 w-4 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500">
                                    <span>Habilitado</span>
                                </label>
                            </div>

                            <div class="flex justify-end gap-2 pt-3">
                                <button type="button" @click="showAtivo=false"
                                        class="px-4 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                    Cancelar
                                </button>
                                <button
                                    class="px-4 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg shadow-sm transition">
                                    Salvar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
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

                <div
                    x-data="{
                                    dataInicio: '{{ old('data_inicio', now()->subDays(7)->toDateString()) }}',
                                    dataFim: '{{ old('data_fim', now()->toDateString()) }}',
                                    periodoSelecionado: null,
                                    selecionarPeriodo(label) {
                                        this.periodoSelecionado = label;
                                        const fim = new Date(this.dataFim || new Date());
                                        const inicio = new Date(fim);

                                        switch(label) {
                                            case '1D': inicio.setDate(fim.getDate() - 1); break;
                                            case '5D': inicio.setDate(fim.getDate() - 5); break;
                                            case '1M': inicio.setMonth(fim.getMonth() - 1); break;
                                            case '6M': inicio.setMonth(fim.getMonth() - 6); break;
                                            case 'YTD': inicio.setFullYear(fim.getFullYear(), 0, 1); break;
                                            case '1Y': inicio.setFullYear(fim.getFullYear() - 1); break;

                                        }

                                        const yyyy = inicio.getFullYear();
                                        const mm = String(inicio.getMonth() + 1).padStart(2, '0');
                                        const dd = String(inicio.getDate()).padStart(2, '0');
                                        this.dataInicio = `${yyyy}-${mm}-${dd}`;
                                    }
                                }"
                    class="p-6 bg-white rounded-lg shadow"
                >


                <input type="hidden" name="lado" id="lado" value="{{ $filtros['lado'] ?? 'COMPRA' }}">
                {{-- Botões Compra / Venda --}}
                    <div class="flex gap-3 mb-4">
                        {{-- Botão COMPRA --}}
                        <button
                            type="button"
                            @click="setLado('COMPRA')"
                            class="w-1/2 py-2 rounded-full font-semibold border transition duration-200"
                            :class="lado === 'COMPRA'
                            ? 'bg-emerald-600 text-white border-emerald-600 shadow-md'
                            : 'bg-white text-emerald-700 border border-emerald-300 hover:bg-emerald-50'">
                            Compra
                        </button>

                        {{-- Botão VENDA --}}
                        <button
                            type="button"
                            @click="setLado('VENDA')"
                            class="w-1/2 py-2 rounded-full font-semibold border transition duration-200"
                                    :class="lado === 'VENDA'
                                ? 'bg-red-600 text-white border-red-600 shadow-md'
                                : 'bg-white text-red-700 border border-red-300 hover:bg-red-50'">
                            Venda
                        </button>
                    </div>

                {{-- Linha de campos (datas, variação, ativos) --}}
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="flex flex-col">

                        <label class="text-sm font-medium text-gray-700 mb-1">Data Inicial</label>
                        <input
                            type="date"
                            x-model="dataInicio"
                            name="data_inicio"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30"
                        >

                        {{-- Chips de período rápido --}}
                        <div class="flex flex-wrap gap-2 mt-2">
                            <template x-for="(label, idx) in ['1D','5D','1M','6M','YTD','1Y']" :key="idx">
                                <button
                                    type="button"
                                    class="px-3 py-1 text-xs rounded-full border border-gray-300 text-gray-700
                   hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-300 transition"
                                    :class="periodoSelecionado === label
                ? 'bg-emerald-600 text-white border-emerald-600'
                : ''"
                                    @click="selecionarPeriodo(label)"
                                    x-text="label"
                                ></button>
                            </template>
                        </div>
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
                    <button
                        type="submit"
                        style="
        width: 100%;
        background-color: #3b82f6;
        color: #ffffff;
        padding: 10px 0;
        border: none;
        border-radius: 9999px;
        font-weight: 600;
        cursor: pointer;
        font-size: 14px;
        transition: background-color 0.2s ease-in-out;
    "
                        onmouseover="this.style.backgroundColor='#2563eb'"
                        onmouseout="this.style.backgroundColor='#3b82f6'"
                    >
                        Aplicar Filtros
                    </button>

            </form>
        </div>

        {{-- KPIs (cards iguais ao print) --}}
        @if(!empty($kpis))
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <x-kpi label="Ativos Aprovados" :valor="$kpis['aprovados'] ?? 0"  />
                <x-kpi label="Taxa Média de Ganho" :valor="$kpis['melhor_ganho'] ?? 0" sufixo="%"  />
                <x-kpi label="Resultado Médio" :valor="$kpis['resultado_medio'] ?? 0" sufixo="%"  />
            </div>
        @endif


        {{-- Busca + Tabela (com filtro por ticker no front) --}}
        @if(!empty($metricas))
            <div class="bg-white border border-gray-200 rounded-2xl shadow p-4">
{{--                <div class="relative mb-3">--}}
{{--                    <input type="text" x-model="busca"--}}
{{--                           class="pl-9 pr-3 py-2 border rounded-full w-full"--}}
{{--                           placeholder="Buscar por ticker...">--}}
{{--                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">🔎</span>--}}
{{--                </div>--}}

                <div class="overflow-x-auto">
                    <table id="metricasTable" class="w-full text-sm text-left border-collapse">
                        <thead class="text-gray-500 border-b sticky top-0 bg-white z-10 select-none">
                        <tr>
                            <th>Ação</th>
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
                            <tr>
                                <td class="font-semibold">{{ $m->ticker }}</td>
                                <td>{{ $m->ganhos }}</td>
                                <td class="text-green-600">{{ number_format($m->ganhoPercent, 2, ',', '.') }}%</td>
                                <td>{{ $m->perdas }}</td>
                                <td class="text-red-600">{{ number_format($m->perdaPercent, 2, ',', '.') }}%</td>
                                <td>{{ $m->trades }}</td>
                                <td>{{ number_format($m->resultadoPercent, 2, ',', '.') }}%</td>
                                <td class="text-red-600">{{ number_format($m->perdaMax, 2, ',', '.') }}%</td>
                                <td class="text-green-600">{{ number_format($m->ganhoMax, 2, ',', '.') }}%</td>
                                <td>{{ number_format($m->ganhoMedio, 2, ',', '.') }}%</td>
                                <td>{{ number_format($m->volumeMedio, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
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
        <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.8/js/dataTables.tailwindcss.min.js"></script>

        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css">

        <script>
            new TomSelect('#tickers', {
                plugins: ['remove_button'],
                create: false,
                placeholder: 'Digite para filtrar ativos...',
                maxOptions: 5000, // opcional se você tiver muitos
                persist: false,
            });

            $(document).ready(function () {
                $('#metricasTable').DataTable({
                    language: {
                        url: '//cdn.datatables.net/plug-ins/1.13.8/i18n/pt-BR.json',
                        paginate: {
                            previous: '←',
                            next: '→'
                        }
                    },
                    order: [],
                    pageLength: 25,
                    lengthChange: false, // remove dropdown de "mostrar X por página"
                    responsive: true,
                    dom:
                        "<'flex justify-between items-center mb-4'<'text-sm text-gray-600'i><'text-sm'f>>" +
                        "t" +
                        "<'flex justify-between items-center mt-4'<'text-sm text-gray-600'l><'pagination-container'p>>",
                    columnDefs: [
                        {
                            targets: [2, 4, 6, 7, 8, 9, 10],
                            render: function (data, type) {
                                if (type === 'sort' || type === 'type') {
                                    return parseFloat(
                                        data.toString()
                                            .replace(/[^\d,.-]/g, '')
                                            .replace(/\./g, '')
                                            .replace(',', '.')
                                    ) || 0;
                                }
                                return data;
                            }
                        }
                    ],
                    drawCallback: function () {
                        // estiliza paginação
                        const pagination = $('.dataTables_paginate');
                        pagination.addClass('flex gap-2 justify-center mt-4 select-none');
                        pagination.find('a').addClass('px-3 py-1 border border-gray-300 rounded-md text-sm hover:bg-gray-100 transition');
                        pagination.find('.current')
                            .addClass('bg-emerald-600 text-white border-emerald-600')
                            .removeClass('border-gray-300');
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
