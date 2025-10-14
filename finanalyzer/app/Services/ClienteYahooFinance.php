<?php

namespace App\Services;

use Carbon\Carbon;
use Scheb\YahooFinanceApi\ApiClient;
use Scheb\YahooFinanceApi\ApiClientFactory;

class ClienteYahooFinance
{
    private function normalizarTicker(string $ticker): string
    {
        $ticker = strtoupper(trim($ticker));
        if (str_contains($ticker, '.')) return $ticker;
        return $ticker . (config('financas.exchanges.b3', '.SA'));
    }

    /**
     * @return array<int, array{date:string,open:float,high:float,low:float,close:float,adjClose:float,volume:int}>
     */
    public function obterCandles(string $ticker, Carbon $inicio, Carbon $fim): array
    {
        $symbol  = $this->normalizarTicker($ticker);
        $timeout = (int) config('financas.timeout_http', 10);

        $client = ApiClientFactory::createApiClient(
            clientOptions: ['timeout' => $timeout],
            retries: 2,
            retryDelay: 800
        );

        $from = $inicio->copy()->startOfDay();
        $to   = $fim->copy()->endOfDay();

        // --- Compatibilidade v7+ e v5.x ---
        $data = [];
        if (class_exists(\Scheb\YahooFinanceApi\Interval::class)
            && method_exists($client, 'getHistoricalData')) {
            // v7+
            $data = $client->getHistoricalData(
                $symbol,
                \Scheb\YahooFinanceApi\Interval::DAY,
                $from,
                $to
            );
        } else {
            // v5.x
            $data = $client->getHistoricalQuoteData(
                $symbol,
                ApiClient::INTERVAL_1_DAY,
                $from,
                $to
            );
        }

        $rows = [];
        foreach ($data as $item) {
            $rows[] = [
                'date'     => Carbon::instance($item->getDate())->format('Y-m-d'),
                'open'     => (float) $item->getOpen(),
                'high'     => (float) $item->getHigh(),
                'low'      => (float) $item->getLow(),
                'close'    => (float) $item->getClose(),
                'adjClose' => (float) $item->getAdjClose(),
                'volume'   => (int) $item->getVolume(),
            ];
        }

        usort($rows, fn($a,$b) => strcmp($a['date'],$b['date']));
        $rows = array_values(array_unique($rows, SORT_REGULAR));

        // Apenas dentro do range; a API já retorna só pregão (sem fds/feriados)
        $ini = $from->format('Y-m-d'); $end = $to->format('Y-m-d');
        return array_values(array_filter($rows, fn($r) => $r['date'] >= $ini && $r['date'] <= $end));
    }
}
