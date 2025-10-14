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
use Barryvdh\DomPDF\Facade\Pdf;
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
     * Retorna lista de ativos disponíveis no banco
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

    /**
     * Página inicial do dashboard
     */
    public function index(Request $r)
    {
        return view('dashboard.index', [
            'ativos'  => $this->listarAtivos(),
            'filtros' => [
                'lado'        => 'COMPRA',
                'x_percent'   => 5.0,
                'data_inicio' => now()->subMonth()->toDateString(),
                'data_fim'    => now()->toDateString(),
                'tickers'     => '',
            ],
            'kpis'      => [],
            'metricas'  => [],
            'aprovados' => [],
        ]);
    }

    /**
     * Processa filtros, importa dados e calcula métricas
     */
    public function processar(AplicarFiltroRequest $r)
    {
        $data    = $r->validated();
        $tickers = $data['tickers'];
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

        // 2) Calcular métricas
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

        // 3) Aplicar critérios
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

        // ⚠️ Aviso caso algum ativo não tenha dados
        if (!empty($semDados)) {
            session()->flash(
                'alert',
                '⚠️ Sem dados disponíveis para: ' . implode(', ', $semDados) . '. Verifique o período ou o ticker.'
            );
        }

        // 🔹 Salva métricas e KPIs para exportação posterior
        session([
            'metricas' => $linhas,
            'kpis'     => $kpis,
        ]);

        return view('dashboard.index', [
            'ativos' => $this->listarAtivos(),
            'filtros' => [
                'lado'        => $data['lado'],
                'x_percent'   => $x,
                'data_inicio' => $ini->toDateString(),
                'data_fim'    => $fim->toDateString(),
                'tickers'     => implode(',', $tickers),
            ],
            'kpis'      => $kpis,
            'metricas'  => $linhas,
            'aprovados' => $aprovadosDTO,
        ]);
    }

    /**
     * Atualiza critérios globais
     */
    public function update(AtualizarCriteriosRequest $r)
    {
        $dados    = $r->validated();
        $criterio = CriterioEntrada::global();
        $criterio->update($dados);

        return redirect()->back()->with('ok', 'Critérios atualizados com sucesso!');
    }

    /**
     * Exporta o relatório em PDF
     */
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

    /**
     * Normaliza o ticker (adiciona .SA se faltar)
     */
    private function normalizarTicker(string $t): string
    {
        $t = strtoupper(trim($t));
        return str_contains($t, '.') ? $t : ($t . (config('financas.exchanges.b3', '.SA')));
    }
}
