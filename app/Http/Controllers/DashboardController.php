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

        // --- tickers: aceita array ou string "PETR4.SA,VALE3.SA"
      //  $tickersReq = $r->input('tickers');
        if (empty($tickersReq)) {
            $tickers = $this->resolverTickers($r);
        } else {
            $tickers = is_array($tickersReq)
                ? $tickersReq
                : array_filter(array_map('trim', explode(',', $tickersReq)));
        }

        // --- importar histórico
        $semDados = [];
      //  foreach ($tickers as $t) {
          //  $qtde = $this->importador->importar($t, $ini, $fim);
        //    if ($qtde === 0) { $semDados[] = $t; }
      //  }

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
            'trades_min'              => ['required', 'integer', 'min:1'],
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
