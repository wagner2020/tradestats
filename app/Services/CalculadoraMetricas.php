<?php

namespace App\Services;

use App\Models\HistoricoPreco;
use Carbon\Carbon;

class CalculadoraMetricas
{
    /**
     * Média de volume no período (somente dias com volume válido).
     */
    public function volumeMedio(string $ticker, Carbon $inicio, Carbon $fim): float
    {
        $ticker = $this->normalizarTicker($ticker);

        $vol = HistoricoPreco::query()
            ->where('ticker', $ticker)
            ->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])
            ->whereNotNull('volume')
            ->avg('volume');

        return (float) ($vol ?? 0.0);
    }

    /**
     * Resultado percentual entre o 1º e o último candle do período:
     * (adjClose_fim / adjClose_inicio - 1) * 100
     */
    public function resultadoPercent(string $ticker, Carbon $inicio, Carbon $fim): float
    {
        $ticker = $this->normalizarTicker($ticker);

        $primeiro = HistoricoPreco::query()
            ->where('ticker', $ticker)
            ->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])
            ->orderBy('data', 'asc')
            ->first();

        $ultimo = HistoricoPreco::query()
            ->where('ticker', $ticker)
            ->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])
            ->orderBy('data', 'desc')
            ->first();

        if (!$primeiro || !$ultimo) {
            return 0.0;
        }

        $ini = (float)$primeiro->fechamento_ajustado;
        $fimv = (float)$ultimo->fechamento_ajustado;

        if ($ini <= 0) return 0.0;

        return (($fimv / $ini) - 1.0) * 100.0;
    }

    /**
     * Heurística (lado COMPRA) com limiar X%:
     * - acompanha mínimo; entra quando close >= min * (1 + X)
     * - após entrada, acompanha máximo; sai quando retração >= X% do máximo pós-entrada
     * - retorno trade = (preco_saida/preco_entrada - 1) * 100
     *
     * @param float $xPercent Ex.: 5.0 = 5%
     * @return array{
     *     trades: int, ganhos: int, perdas: int,
     *     ganhoPercent: float, perdaPercent: float,
     *     ganhoMax: float, perdaMax: float, ganhoMedio: float,
     *     lista: array<int, array{entradaData:string,entradaPreco:float,saidaData:string,saidaPreco:float,retorno:float}>
     * }
     */
    public function simularTrades(string $ticker, Carbon $inicio, Carbon $fim, float $xPercent): array
    {
        $ticker = $this->normalizarTicker($ticker);

        $candles = HistoricoPreco::query()
            ->where('ticker', $ticker)
            ->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])
            ->orderBy('data')
            ->get(['data', 'fechamento_ajustado'])
            ->map(fn ($r) => [
                'date' => $r->data->format('Y-m-d'),
                'price' => (float)$r->fechamento_ajustado,
            ])
            ->all();

        $x = $xPercent / 100.0;
        $trades = [];
        $state = 'flat';
        $minSinceFlat = INF;
        $entryPrice = null;
        $entryDate  = null;
        $maxSinceEntry = null;

        foreach ($candles as $c) {
            $p = $c['price'];

            if ($state === 'flat') {
                // atualiza mínimo observado
                $minSinceFlat = min($minSinceFlat, $p);
                // condição de entrada: rompe X% acima do mínimo
                if ($minSinceFlat < INF && $p >= $minSinceFlat * (1.0 + $x)) {
                    $state = 'long';
                    $entryPrice = $p;
                    $entryDate  = $c['date'];
                    $maxSinceEntry = $p;
                }
            } else { // long
                $maxSinceEntry = max($maxSinceEntry, $p);
                $drawdown = ($maxSinceEntry - $p) / $maxSinceEntry; // retração desde o topo
                if ($drawdown >= $x) {
                    // sai
                    $ret = (($p / $entryPrice) - 1.0) * 100.0;
                    $trades[] = [
                        'entradaData'  => $entryDate,
                        'entradaPreco' => $entryPrice,
                        'saidaData'    => $c['date'],
                        'saidaPreco'   => $p,
                        'retorno'      => $ret,
                    ];
                    // reseta pro modo flat usando preço atual como novo baseline
                    $state = 'flat';
                    $minSinceFlat = $p;
                    $entryPrice = $entryDate = $maxSinceEntry = null;
                }
            }
        }

        // NÃO conta trade aberto no fim do período;
        // (se quiser considerar, feche no último candle e inclua aqui).

        // métricas
        $total = count($trades);
        $ganhos = 0; $perdas = 0;
        $sumG = 0.0; $sumP = 0.0;
        $gMax = 0.0; $pMax = 0.0;

        foreach ($trades as $t) {
            $r = $t['retorno'];
            if ($r > 0) {
                $ganhos++; $sumG += $r; $gMax = max($gMax, $r);
            } elseif ($r < 0) {
                $perdas++; $sumP += $r; $pMax = min($pMax, $r); // mais negativo
            }
        }

        return [
            'trades'       => $total,
            'ganhos'       => $ganhos,
            'perdas'       => $perdas,
            'ganhoPercent' => round($sumG, 6),
            'perdaPercent' => round($sumP, 6),     // negativo
            'ganhoMax'     => round($gMax, 6),
            'perdaMax'     => round($pMax, 6),     // negativo
            'ganhoMedio'   => $ganhos > 0 ? round($sumG / $ganhos, 6) : 0.0,
            'lista'        => $trades,
        ];
    }

    private function normalizarTicker(string $ticker): string
    {
        $ticker = strtoupper(trim($ticker));
        if (str_contains($ticker, '.')) return $ticker;
        return $ticker . (config('financas.exchanges.b3', '.SA'));
    }

    public function calcularParaTicker(array $serie, float $variacao): array
    {
        // se série vazia ou pequena demais
        if (count($serie) < 2) {
            return [
                'trades' => 0,
                'ganhoPercent' => 0.0,
                'perdaMax' => 0.0,
                'resultadoPercent' => 0.0,
                'ganhoMedio' => 0.0,
            ];
        }

        // exemplo simples: cálculo de variação percentual total
        $inicio = $serie[0]['adjClose'];
        $fim = $serie[count($serie) - 1]['adjClose'];
        $resultadoPercent = ($fim / $inicio - 1) * 100;

        $ganhoPercent = max(0, $resultadoPercent);
        $perdaMax = min(0, $resultadoPercent);
        $ganhoMedio = $resultadoPercent / max(1, count($serie) - 1);

        return [
            'trades' => count($serie) - 1,
            'ganhoPercent' => $ganhoPercent,
            'perdaMax' => $perdaMax,
            'resultadoPercent' => $resultadoPercent,
            'ganhoMedio' => $ganhoMedio,
        ];
    }

}

