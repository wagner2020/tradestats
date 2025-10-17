<?php

namespace App\Services;

use App\Models\HistoricoPreco;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ImportadorHistorico
{
    public function __construct(
        private readonly ClienteYahooFinance $cliente
    ) {}

    /**
     * Importa candles do Yahoo e faz upsert em historico_precos.
     *
     * @return int Quantidade de linhas afetadas (inseridas/atualizadas).
     */
    public function importar(string $ticker, Carbon $inicio, Carbon $fim): int
    {
        // 1) Buscar candles padronizados pelo cliente
        $candles = $this->cliente->obterCandles($ticker, $inicio, $fim);

        if (empty($candles)) {
            return 0;
        }

        $now = now();

        // 2) Preparar payload para a tabela historico_precos
        //    Respeitando nomes de colunas e a chave única (ticker,data)
        $rows = [];
        foreach ($candles as $c) {
            $rows[] = [
                'ticker'               => $this->normalizarTicker($ticker),
                'data'                 => $c['date'],          // 'YYYY-MM-DD'
                'abertura'             => $c['open'],
                'maxima'               => $c['high'],
                'minima'               => $c['low'],
                'fechamento'           => $c['close'],
                'fechamento_ajustado'  => $c['adjClose'],
                'volume'               => $c['volume'],
                'created_at'           => $now,
                'updated_at'           => $now,
            ];
        }

        // 3) Upsert por (ticker, data)
        //    Obs.: HistoricoPreco::upsert retorna int (linhas afetadas) em MySQL.
        return HistoricoPreco::upsert(
            $rows,
            uniqueBy: ['ticker', 'data'],
            update: [
                'abertura',
                'maxima',
                'minima',
                'fechamento',
                'fechamento_ajustado',
                'volume',
                'updated_at',
            ]
        );
    }

    /**
     * Mantém consistente com o cliente: aplica sufixo .SA se faltar.
     */
    private function normalizarTicker(string $ticker): string
    {
        $ticker = strtoupper(trim($ticker));
        if (str_contains($ticker, '.')) return $ticker;
        return $ticker . (config('financas.exchanges.b3', '.SA'));
    }

    public function listarTickers(): array
    {
        $res = Http::get('https://brapi.dev/api/available');
        $tickers = $res->json()['stocks'] ?? [];

        // Remove tickers que terminam com 11, 34 ou F
        $filtrados = array_filter($tickers, function ($t) {
            return !preg_match('/(11|34|F)$/', $t);
        });

        // Reindexa o array para evitar buracos nas chaves
        return array_values($filtrados);
    }
}
