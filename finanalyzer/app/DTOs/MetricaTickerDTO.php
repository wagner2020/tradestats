<?php

namespace App\DTOs;

/**
 * Representa as métricas consolidadas de um ticker.
 *
 * Campos:
 * - ticker
 * - ganhos / perdas / trades
 * - ganhoPercent / perdaPercent / resultadoPercent
 * - ganhoMax / perdaMax / ganhoMedio / volumeMedio
 */
class MetricaTickerDTO
{
    public string $ticker;
    public int $ganhos;
    public float $ganhoPercent;
    public int $perdas;
    public float $perdaPercent;
    public int $trades;
    public float $resultadoPercent;
    public float $perdaMax;
    public float $ganhoMax;
    public float $ganhoMedio;
    public float $volumeMedio;

    public function __construct(array $data)
    {
        $this->ticker           = (string)($data['ticker'] ?? '');
        $this->ganhos           = (int)   ($data['ganhos'] ?? 0);
        $this->ganhoPercent     = (float) ($data['ganhoPercent'] ?? 0.0);
        $this->perdas           = (int)   ($data['perdas'] ?? 0);
        $this->perdaPercent     = (float) ($data['perdaPercent'] ?? 0.0);
        $this->trades           = (int)   ($data['trades'] ?? 0);
        $this->resultadoPercent = (float) ($data['resultadoPercent'] ?? 0.0);
        $this->perdaMax         = (float) ($data['perdaMax'] ?? 0.0);
        $this->ganhoMax         = (float) ($data['ganhoMax'] ?? 0.0);
        $this->ganhoMedio       = (float) ($data['ganhoMedio'] ?? 0.0);
        $this->volumeMedio      = (float) ($data['volumeMedio'] ?? 0.0);
    }

    /**
     * Retorna em formato de array (útil para controllers e responses JSON)
     */
    public function toArray(): array
    {
        return [
            'ticker'           => $this->ticker,
            'ganhos'           => $this->ganhos,
            'ganhoPercent'     => $this->ganhoPercent,
            'perdas'           => $this->perdas,
            'perdaPercent'     => $this->perdaPercent,
            'trades'           => $this->trades,
            'resultadoPercent' => $this->resultadoPercent,
            'perdaMax'         => $this->perdaMax,
            'ganhoMax'         => $this->ganhoMax,
            'ganhoMedio'       => $this->ganhoMedio,
            'volumeMedio'      => $this->volumeMedio,
        ];
    }

    /**
     * Cria a partir de qualquer array de métricas (como o retorno da CalculadoraMetricas)
     */
    public static function fromArray(array $metricas): self
    {
        return new self($metricas);
    }
}
