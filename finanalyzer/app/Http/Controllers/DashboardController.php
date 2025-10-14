<?php

namespace App\Http\Controllers;

use App\DTOs\MetricaTickerDTO;
use App\Http\Requests\AplicarFiltroRequest;
use App\Http\Requests\AtualizarCriteriosRequest;
use App\Models\CriterioEntrada;
use App\Models\HistoricoPreco;
use App\Services\AvaliadorCriterios;
use App\Services\CalculadoraMetricas;
use App\Services\ImportadorHistorico;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ImportadorHistorico $importador,
        private readonly CalculadoraMetricas $calc,
        private readonly AvaliadorCriterios $avaliador,
    ) {}

    /**
     * Lista os tickers disponíveis no banco (ou um fallback quando vazio).
     */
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
            : ['PETR4', 'VALE3', 'ELET3', 'ITUB4', 'BBAS3'];
    }

    public function index(Request $r)
    {
        return view('dashboard.index', [
            'ativos'  => $this->listarAtivos(),
            'filtros' => [
                'lado'        => 'COMPRA',
                'x_percent'   => 5.0,
                'data_inicio' => now()->subMonth()->toDateString(),
                'data_fim'    => now()->toDateString(),
                'tickers'     => '', // sem seleção inicial
            ],
            'kpis'      => [],
            'metricas'  => [],
            'aprovados' => [],
        ]);
    }

    /**
     * Processa filtros (validados pelo AplicarFiltroRequest), importa candles,
     * calcula métricas e aplica critérios.
     */
    public function processar(AplicarFiltroRequest $r)
    {
        $data    = $r->validated();
        $tickers = $data['tickers']; // array upper + únicos (preparado no FormRequest)
        $ini     = Carbon::parse($data['data_inicio']);
        $fim     = Carbon::parse($data['data_fim']);
        $x       = (float) $data['x_percent'];

        $semDados = [];

        // 1) Importar histórico
        foreach ($tickers as $t) {
            $qtde = $this->importador->importar($t, $ini, $fim);
            if ($qtde === 0) {
                $semDados[] = $t;
            }
        }

        // 2) Calcular métricas por ticker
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

        // 3) Aplicar critérios globais
        $criterios    = CriterioEntrada::global();
        $aprovadosArr = $this->avaliador->apply(
            $criterios,
            array_map(fn (MetricaTickerDTO $d) => $d->toArray(), $linhas)
        );

        // 4) KPIs
        $total = count($linhas);
        $aprov = count($aprovadosArr);
        $kpis  = [
            'tickers_processados' => $total,
            'aprovados'           => $aprov,
            'taxa_aprovacao'      => $total ? round($aprov / $total * 100, 2) : 0.0,
            'melhor_ganho'        => $total ? round(max(array_map(fn ($d) => $d->ganhoPercent, $linhas)), 4) : 0.0,
            'pior_perda'          => $total ? round(min(array_map(fn ($d) => $d->perdaPercent, $linhas)), 4) : 0.0,
        ];

        $aprovadosDTO = array_map(fn ($arr) => new MetricaTickerDTO($arr), $aprovadosArr);

        if (!empty($semDados)) {
            session()->flash(
                'alert',
                '⚠️ Sem dados disponíveis para: ' . implode(', ', $semDados) . '. Verifique o período ou o ticker.'
            );
        }

        return view('dashboard.index', [
            'ativos' => $this->listarAtivos(), // <-- MANDAR SEMPRE!
            'filtros' => [
                'lado'        => $data['lado'],
                'x_percent'   => $x,
                'data_inicio' => $ini->toDateString(),
                'data_fim'    => $fim->toDateString(),
                'tickers'     => implode(',', $tickers), // volta preenchido no multi-select
            ],
            'kpis'      => $kpis,
            'metricas'  => $linhas,
            'aprovados' => $aprovadosDTO,
        ]);
    }

    /**
     * Atualiza os critérios globais com validação via AtualizarCriteriosRequest.
     */
    public function update(AtualizarCriteriosRequest $r)
    {
        $dados    = $r->validated();
        $criterio = CriterioEntrada::global();
        $criterio->update($dados);

        return redirect()->back()->with('ok', 'Critérios atualizados com sucesso!');
    }

    private function normalizarTicker(string $t): string
    {
        $t = strtoupper(trim($t));
        return str_contains($t, '.') ? $t : ($t . (config('financas.exchanges.b3', '.SA')));
    }
}
