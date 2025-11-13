<?php

namespace App\Http\Controllers;

use App\DTOs\MetricaTickerDTO;
use App\Http\Requests\AplicarFiltroRequest;
use App\Http\Requests\AtualizarCriteriosRequest;
use App\Models\Ativo;
use App\Models\Ativos;
use App\Models\CriterioEntrada;
use App\Models\HistoricoPreco;
use App\Services\AvaliadorCriterios;
use App\Services\CalculadoraMetricas;
use App\Services\ImportadorHistorico;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ImportadorHistorico $importador,
        private readonly CalculadoraMetricas $calc,
        private readonly AvaliadorCriterios $avaliador,
    ) {}

    private function listarAtivos(): array
    {
        $ativos = HistoricoPreco::query()
            ->select('ticker')
            ->distinct()
            ->orderBy('ticker')
            ->pluck('ticker')
            ->toArray();

        return !empty($ativos)
            ? $ativos
            : Ativos::tickersHabilitadosCached();
    }

    public function testarDeltastats()
    {
        $tickers = ['FLRY3', 'ELET6'];
        $dataIni = '2025-07-01';
        $dataFim = '2025-10-17';
        $xPct    = 1.5; // %
        $token   = 'vcSsb1SF6CHPFQeDd2tK51';

        // ---------- 1) Busca dados do Brapi (intraday 1m) ----------
        $fetchData = function(array $tickers) use ($token) {
            $url = 'https://brapi.dev/api/quote/' . implode(',', $tickers);
            $resp = Http::withToken($token)->get($url, [
                // se faltar cobertura para julho/outubro em 1m, tente '1y' ou janelas menores por dia
                'range'    => '6mo',
                'interval' => '1m',
            ])->throw()->json();
            return $resp;
        };

        $resp = $fetchData($tickers);

        // ---------- 2) Normaliza minuto->dia e calcula prev_close + primeiro hit ----------
        $toBars = function(array $historical, string $dataIni, string $dataFim) use ($xPct) {
            if (!$historical) return [];

            // 2.1) normaliza todos os minutos (NÃO filtrar por período aqui!)
            $byDateAll = [];
            foreach ($historical as $h) {
                $tsRaw = $h['date'] ?? ($h['time'] ?? null);
                if (!$tsRaw) continue;

                // epoch em segundos (se vier em ms, converte)
                $ts = (strlen((string)$tsRaw) > 10) ? (int) round($tsRaw/1000) : (int) $tsRaw;

                $dt = Carbon::createFromTimestamp($ts, 'UTC')->setTimezone('America/Sao_Paulo');

                $open  = (float)($h['open']  ?? 0);
                $high  = (float)($h['high']  ?? 0);
                $low   = (float)($h['low']   ?? 0);
                $close = (float)($h['close'] ?? 0);
                if ($open <= 0 || $close <= 0) continue;

                $dateKey = $dt->toDateString(); // YYYY-MM-DD
                $byDateAll[$dateKey][] = [
                    'ts'    => $dt,
                    'open'  => $open,
                    'high'  => $high,
                    'low'   => $low,
                    'close' => $close,
                ];
            }

            // 2.1.b) ordena cada dia e os próprios dias
            foreach ($byDateAll as &$rows) {
                usort($rows, fn($a,$b) => $a['ts']->getTimestamp() <=> $b['ts']->getTimestamp());
            }
            unset($rows);
            ksort($byDateAll);

            // 2.2) calcula prev_close de CADA dia (close do último minuto do dia anterior disponível)
            $dates = array_keys($byDateAll);
            $prevClose = []; // [date => prev_close]
            for ($i = 1; $i < count($dates); $i++) {
                $dPrev = $dates[$i-1];
                $dCurr = $dates[$i];
                $lastPrev = end($byDateAll[$dPrev]);
                $prevClose[$dCurr] = (float) $lastPrev['close'];
            }

            // 2.3) monta os "candles diários sintéticos" APENAS para o período pedido
            $rowsOut = [];
            foreach ($byDateAll as $date => $rows) {
                if ($date < $dataIni || $date > $dataFim) continue;

                // open do dia = primeiro minuto; close do dia = último minuto; low do dia = menor mínima
                $openDay  = $rows[0]['open'];
                $closeDay = end($rows)['close'];
                $lowDay   = min(array_column($rows, 'low'));

                // prev_close do dia (pode não existir no 1º dia do payload)
                $p0 = $prevClose[$date] ?? null;

                // 2.4) detecta o PRIMEIRO HIT intraday (se houver p0)
                $entry = null;
                if ($p0 && $p0 > 0) {
                    $gatilho = $p0 * (1 - $xPct/100.0);
                    foreach ($rows as $m) {
                        if ($m['low'] <= $gatilho) {
                            $entry = round(min($gatilho, $m['low']), 2);
                            break; // primeiro minuto que bate
                        }
                    }
                }

                $rowsOut[] = [
                    'date'       => $date,
                    'open'       => $openDay,
                    'low'        => $lowDay,
                    'close'      => $closeDay,
                    'prev_close' => $p0,
                    // campo interno para a simulate() saber se devemos computar retorno
                    '_entry'     => $entry, // null = não bateu alvo no dia
                ];
            }

            // garante ordenação por data
            usort($rowsOut, fn($a,$b) => strcmp($a['date'], $b['date']));
            return $rowsOut;
        };

        // ---------- 3) Métricas mantendo o mesmo formato de retorno ----------
        $simulate = function(array $bars, float $xPct) {
            $trades = [];

            foreach ($bars as $c) {
                $prev  = $c['prev_close'] ?? null;
                $entry = $c['_entry'] ?? null; // definido no toBars()

                // precisa ter prev_close válido e ter ocorrido "hit" no dia
                if (!$prev || $prev <= 0 || !$entry) continue;

                // Saída = fechamento do dia
                $exit = round($c['close'], 2);
                if ($exit <= 0) continue;

                $ret = ($exit / $entry - 1.0) * 100.0;
                $trades[] = $ret;
            }

            $total = count($trades);
            $wins  = array_filter($trades, fn($r)=>$r>0);
            $loss  = array_filter($trades, fn($r)=>$r<0);

            $winRate  = $total ? count($wins)/$total*100.0 : 0.0;
            $lossRate = $total ? count($loss)/$total*100.0 : 0.0;
            $ganhoMax = $wins ? max($wins) : 0.0;
            $perdaMax = $loss ? min($loss) : 0.0;
            $ganhoMed = $wins ? array_sum($wins)/count($wins) : 0.0;

            return [
                'trades'       => $total,
                'ganhos'       => count($wins),
                'perdas'       => count($loss),
                'ganhoPercent' => round($winRate, 2),
                'perdaPercent' => round($lossRate, 2),
                'ganhoMax'     => round($ganhoMax, 2),
                'perdaMax'     => round($perdaMax, 2),
                'ganhoMedio'   => round($ganhoMed, 2),
            ];
        };

        // ---------- 4) Monta pacote de debug (mesmo formato que você já usava) ----------
        $debug = [
            'api_meta' => [
                'usedRange'    => $resp['results'][0]['usedRange']    ?? null,
                'usedInterval' => $resp['results'][0]['usedInterval'] ?? null,
                'requestedAt'  => $resp['requestedAt'] ?? null,
            ],
            'resultados' => [],
        ];

        foreach ($resp['results'] as $it) {
            $ticker    = $it['symbol'] ?? 'N/A';
            $historico = $it['historicalDataPrice'] ?? [];

            $bars = $toBars($historico, $dataIni, $dataFim);

            $debug['resultados'][$ticker] = [
                'info' => [
                    'rows_api'   => count($historico), // minutos brutos recebidos
                    'rows_valid' => count($bars),      // número de DIAS no período
                ],
                'metricas_prevclose' => $simulate($bars, $xPct),
            ];
        }

        return $debug;
    }




//    public function testarDeltastats()
//    {
//        $tickers = ['FLRY3', 'ELET6'];
//        $dataIni = Carbon::parse('2025-07-01')->startOfDay();
//        $dataFim = Carbon::parse('2025-10-17')->endOfDay();
//        $xPct    = 1.5; // %
//        $token   = 'vcSsb1SF6CHPFQeDd2tK51';
//
//        // 1) Busca BATCH (múltiplos tickers de uma só vez)
//        $resp = Http::get('https://brapi.dev/api/quote/' . implode(',', $tickers), [
//            'token'    => $token,     // pode usar withToken() também
//            'range'    => '1y',   // cobre nosso período
//            'interval' => '1d',       // precisamos de OHLC diário
//        ])->throw()->json();
//
//        // Função util para converter epoch -> data (BRT) e tratar linhas
//        $mapBars = function(array $historical) use ($dataIni, $dataFim) {
//            $rows = [];
//            $skipped = 0;
//
//            foreach ($historical as $h) {
//                // alguns retornos trazem um "registro fantasma" com open/low/high=0
//                $open  = (float)($h['open']  ?? 0);
//                $low   = (float)($h['low']   ?? 0);
//                $close = (float)($h['close'] ?? 0);
//
//                // data da Brapi vem em epoch (UTC). Convertemos para BRT.
//                // obs: usar ->setTimezone('America/Sao_Paulo') evita dia trocado.
//                $dt = isset($h['date'])
//                    ? Carbon::createFromTimestamp($h['date'], 'UTC')->setTimezone('America/Sao_Paulo')
//                    : null;
//
//                // Filtros básicos de sanidade
//                if (!$dt || $open <= 0 || $close <= 0) { $skipped++; continue; }
//                if ($dt->lt($dataIni) || $dt->gt($dataFim)) { continue; }
//
//                $rows[] = [
//                    'date'  => $dt->toDateString(),
//                    'open'  => $open,
//                    'low'   => $low,
//                    'close' => $close,
//                ];
//            }
//
//            // garante ordenação crescente
//            usort($rows, fn($a,$b) => strcmp($a['date'], $b['date']));
//
//            return [$rows, $skipped];
//        };
//
//        // 2) Simulação Deltastats: entra se low <= open*(1-x), sai no close do MESMO dia
//        $simular = function(array $bars, float $xPct) {
//            $x = $xPct / 100.0;
//            $trades = [];
//
//            foreach ($bars as $c) {
//                $gatilho = $c['open'] * (1.0 - $x);
//                if ($c['low'] <= $gatilho) {
//                    $entry = $gatilho;
//                    $exit  = $c['close'];
//                    $ret   = ($exit / $entry - 1.0) * 100.0;
//
//                    $trades[] = [
//                        'entradaData'  => $c['date'],
//                        'entradaPreco' => $entry,
//                        'saidaData'    => $c['date'],
//                        'saidaPreco'   => $exit,
//                        'retorno'      => $ret,
//                    ];
//                }
//            }
//
//            $total = count($trades);
//            if ($total === 0) {
//                return [
//                    'trades'            => 0,
//                    'ganhos'            => 0,
//                    'perdas'            => 0,
//                    'ganhoPercent'      => 0.0,
//                    'perdaPercent'      => 0.0,
//                    'ganhoMax'          => 0.0,
//                    'perdaMax'          => 0.0,
//                    'ganhoMedio'        => 0.0,
//                    'resultadoComposto' => 0.0,
//                    'lista'             => [],
//                ];
//            }
//
//            $wins = array_filter($trades, fn($t) => $t['retorno'] > 0);
//            $loss = array_filter($trades, fn($t) => $t['retorno'] < 0);
//
//            $ganhoPercent = array_sum(array_column($wins, 'retorno'));
//            $perdaPercent = array_sum(array_column($loss, 'retorno'));
//            $ganhoMax     = max(array_column($trades, 'retorno'));
//            $perdaMax     = min(array_column($trades, 'retorno'));
//            $ganhoMedio   = count($wins) ? ($ganhoPercent / count($wins)) : 0.0;
//
//            $resultadoComposto = (array_reduce(
//                        $trades,
//                        fn($acc, $t) => $acc * (1.0 + $t['retorno'] / 100.0),
//                        1.0
//                    ) - 1.0) * 100.0;
//
//            return [
//                'trades'            => $total,
//                'ganhos'            => count($wins),
//                'perdas'            => count($loss),
//                'ganhoPercent'      => round($ganhoPercent, 2),
//                'perdaPercent'      => round($perdaPercent, 2),
//                'ganhoMax'          => round($ganhoMax, 2),
//                'perdaMax'          => round($perdaMax, 2),
//                'ganhoMedio'        => round($ganhoMedio, 2),
//                'resultadoComposto' => round($resultadoComposto, 2),
//                'lista'             => $trades, // útil no breakpoint
//            ];
//        };
//
//        // 3) Monta o pacote de diagnóstico para debug
//        $debug = [
//            'params' => [
//                'tickers'  => $tickers,
//                'de'       => $dataIni->toDateString(),
//                'ate'      => $dataFim->toDateString(),
//                'variacao' => $xPct,
//            ],
//            'api_meta' => [
//                'requestedAt'   => $resp['requestedAt'] ?? null,
//                'usedRange'     => $resp['results'][0]['usedRange']    ?? null,
//                'usedInterval'  => $resp['results'][0]['usedInterval'] ?? null,
//            ],
//            'resultados' => [],
//        ];
//
//        foreach ($resp['results'] as $item) {
//            $ticker    = $item['symbol'] ?? 'N/A';
//            $historico = $item['historicalDataPrice'] ?? [];
//            [$bars, $skipped] = $mapBars($historico);
//
//            $debug['resultados'][$ticker] = [
//                'info' => [
//                    'rows_total_api' => count($historico),
//                    'rows_validas'   => count($bars),
//                    'rows_skip'      => $skipped,
//                    'primeira_data'  => $bars[0]['date']  ?? null,
//                    'ultima_data'    => $bars ? end($bars)['date'] : null,
//                ],
//                'metricas' => $simular($bars, $xPct),
//            ];
//        }
//
//        // → Coloque um breakpoint aqui, ou use dd($debug);
//        return $debug;
//    }

    public function index()
    {
        $filtros = session('ultimo_filtro', [
            'lado'        => 'COMPRA',
            'x_percent'   => 2.0,
            'data_inicio' => now()->subMonths(6)->toDateString(),
            'data_fim'    => now()->toDateString(),
            'tickers'     => '',
        ]);

        return view('dashboard.index', [
            'ativos'              => $this->listarAtivos(),
            'filtros'             => $filtros,
            'kpis'                => session('kpis', []),
            'metricas'            => session('metricas', []),
            'aprovados'           => session('aprovados', []),
            'criterio'            => CriterioEntrada::global(),
            'semDados'            => session('sem_dados', []),
            'tickersSelecionados' => session('tickersSelecionados', []),
        ]);
    }

    /**
     * Processa filtros, importa dados e calcula métricas
     */
    public function processar(Request $r)
    {
        $ini = Carbon::parse($r->input('data_inicio'));
        $fim = Carbon::parse($r->input('data_fim'));
        $x   = (float) $r->input('x_percent');

        $tickersReq = $r->input('tickers');
        if (empty($tickersReq)) {
            $tickers = $this->resolverTickers($r);
        } else {
            $tickers = is_array($tickersReq)
                ? $tickersReq
                : array_filter(array_map('trim', explode(',', $tickersReq)));
        }


        $semDados = [];

        // --- calcular métricas por ticker
        $linhas = [];
        foreach ($tickers as $t) {
            $volMedio = $this->calc->volumeMedio($t, $ini, $fim);
            $resPct   = $this->calc->resultadoPercent($t, $ini, $fim);
            $sim      = $this->calc->simularTrades($t, $ini, $fim, $x);

            $linhas[] = new MetricaTickerDTO([
                'ticker'           => $this->normalizarTicker($t),
                'ganhos'           => $sim['ganhos'],
                'ganhoPercent'     => $sim['ganhoPercent'],
                'perdas'           => $sim['perdas'],
                'perdaPercent'     => $sim['perdaPercent'],
                'trades'           => $sim['trades'],
                'resultadoPercent' => $resPct,
                'perdaMax'         => $sim['perdaMax'],
                'ganhoMax'         => $sim['ganhoMax'],
                'ganhoMedio'       => $sim['ganhoMedio'],
                'volumeMedio'      => $volMedio,

            ]);
        }

        // --- aplicar critérios
        $criterios    = CriterioEntrada::global();
        $aprovadosArr = $this->avaliador->apply(
            $criterios,
            array_map(fn (MetricaTickerDTO $d) => $d->toArray(), $linhas)
        );
        $aprovadosDTO = array_map(fn ($arr) => new MetricaTickerDTO($arr), $aprovadosArr);

        // --- helpers
        $avg = function (array $values): float {
            $values = array_values(array_filter($values, static fn($v) => $v !== null));
            $n = count($values);
            return $n ? array_sum($values) / $n : 0.0;
        };
        $round = fn($v, $p = 2) => round((float)$v, $p);

        // --- KPIs corretos p/ os cards do topo
        $total = count($linhas);
        $kpis = [
            'tickers_processados' => $total,
            'aprovados'           => count($aprovadosArr),
            'taxa_aprovacao'      => $total ? $round(count($aprovadosArr) / $total * 100, 2) : 0.0,

            // Cards solicitados:
            'ganho_medio'         => $round($avg(array_map(fn($d) => $d->ganhoMedio, $linhas)), 2),
            'resultado_medio'     => $round($avg(array_map(fn($d) => $d->resultadoPercent, $linhas)), 2),
            'volume_medio'        => (int) round($avg(array_map(fn($d) => $d->volumeMedio, $linhas))),

            // Mantidos caso use em outros lugares (extremos):
            'melhor_ganho'        => $total ? $round(max(array_map(fn($d) => $d->ganhoPercent, $linhas)), 4) : 0.0,
            'pior_perda'          => $total ? $round(min(array_map(fn($d) => $d->perdaPercent, $linhas)), 4) : 0.0,
        ];

        // --- persistência p/ export/voltar filtros
        session([
            'metricas'       => $linhas,
            'kpis'           => $kpis,
            'aprovados'      => $aprovadosDTO,
            'sem_dados'      => $semDados,
            'ultimo_filtro'  => [
                'lado'        => $r->input('lado'),
                'x_percent'   => (float) $r->input('x_percent'),
                'data_inicio' => $ini->toDateString(),
                'data_fim'    => $fim->toDateString(),
                'tickers'     => implode(',', $tickers),
            ],
            'tickersSelecionados' => $tickers, // manter seleção no multiselect
        ]);

        return redirect()->route('dashboard.index');
    }


    /**
     * Atualiza critérios globais
     */
    public function update(Request $r)
    {
        $dados = $r->validate([
            'ganho_min_percent'       => ['required', 'numeric', 'between:0,100'],
            'perda_max_percent'       => ['required', 'numeric', 'between:0,100'],
            'ganho_medio_min_percent' => ['required', 'numeric', 'between:0,100'],
            'trades_min'              => ['required', 'integer', 'min:0'],
            'volume_medio_min'        => ['required', 'integer', 'min:0'],
        ]);

        $criterio = CriterioEntrada::global();
        $criterio->update($dados);

        return redirect()->back()->with('ok', 'Critérios atualizados com sucesso!');
    }

    private function resolverTickers(Request $r): array
    {
        // Se seu form usa 'tickers' múltiplos:
        $selecionados = collect($r->input('tickers', []))->filter()->map(fn($t) => strtoupper(trim($t)))->all();

        if (!empty($selecionados)) {
            return Ativos::habilitados()
                ->whereIn('ticker', $selecionados)
                ->orderBy('ticker')
                ->pluck('ticker')
                ->all();
        }
        return Ativos::tickersHabilitadosCached();
    }

    private function toSa(string $t): string
    {
        $t = strtoupper(trim($t));
        if (str_contains($t, '.')) {
            return $t;
        }
        return $t . (config('financas.exchanges.b3', '.SA'));
    }


    public function exportarPDF(Request $request)
    {
        $metricas = session('metricas') ?? [];
        $kpis     = session('kpis') ?? [];

        if (empty($metricas)) {
            $metricas = HistoricoPreco::take(10)->get();
        }

        $pdf = Pdf::loadView('dashboard.pdf', compact('metricas', 'kpis'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('analise-financeira.pdf');
    }


    private function normalizarTicker(string $t): string
    {
        $t = strtoupper(trim($t));
        return str_contains($t, '.') ? $t : ($t . (config('financas.exchanges.b3', '.SA')));
    }

   public function storeAtivo(Request $r){
       $dados = $r->validate([
           'ticker'     => ['required','string','max:20'],
           'nome'       => ['nullable','string','max:255'],
           'mercado'    => ['nullable','string','max:50'],
           'fonte'      => ['nullable','string','max:50'],
           'habilitado' => ['nullable'],
       ]);

       // normaliza ticker para usar sufixo se não vier
       $t = strtoupper(trim($dados['ticker']));
       if (!str_contains($t, '.')) {
           $t .= config('financas.exchanges.b3', '.SA');
       }
       $dados['ticker']     = $t;
       $dados['habilitado'] = isset($dados['habilitado']);

       Ativos::updateOrCreate(['ticker' => $dados['ticker']], $dados);

       return back()->with('ok', 'Ativo salvo com sucesso!');

   }

    public function forcarImportacao(Request $r)
    {
        $dados = $r->validate([
            'ticker' => ['required', 'string', 'max:20'],
            'inicio' => ['required', 'date'],
            'fim'    => ['required', 'date','after_or_equal:inicio'],
        ]);

        try {
            $ini = Carbon::parse($dados['inicio'])->startOfDay();
            $fim = Carbon::parse($dados['fim'])->endOfDay();
            $qt  = $this->importador->importar($this->normalizarTicker($dados['ticker']), $ini, $fim);

            return back()->with('ok', "Importação manual concluída ({$qt} registros).");
        } catch (\Throwable $e) {
            return back()->with('alert', 'Falha ao importar: '.$e->getMessage());
        }
    }
}
