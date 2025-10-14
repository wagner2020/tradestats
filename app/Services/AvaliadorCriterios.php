<?php

namespace App\Services;

use App\Models\CriterioEntrada;

class AvaliadorCriterios
{
    /**
     * Aplica os cortes definidos em criterios_entrada.
     *
     * @param  CriterioEntrada $c   Registro único com os limites
     * @param  array<int, array<string, mixed>> $metricas
     *         Cada item deve conter: ganhoPercent, trades, resultadoPercent,
     *         perdaMax, ganhoMedio, volumeMedio  (em % quando aplicável)
     *
     * @return array<int, array<string, mixed>>  Apenas os aprovados
     */
    public function apply(CriterioEntrada $c, array $metricas): array
    {
        $aprovados = [];

        foreach ($metricas as $row) {
            // valores com defaults defensivos
            $ganhoPercent     = (float)($row['ganhoPercent']     ?? 0.0);
            $trades           = (int)  ($row['trades']           ?? 0);
            $resultadoPercent = (float)($row['resultadoPercent'] ?? 0.0);
            $perdaMax         = (float)($row['perdaMax']         ?? 0.0); // geralmente negativo
            $ganhoMedio       = (float)($row['ganhoMedio']       ?? 0.0);
            $volumeMedio      = (int)  ($row['volumeMedio']      ?? 0);

            // cortes
            $passa =
                $ganhoPercent >= (float)$c->ganho_min_percent &&
                $trades       >= (int)$c->trades_min &&
                (!$c->exigir_resultado_positivo || $resultadoPercent > 0.0) &&
                abs($perdaMax) <= (float)$c->perda_max_percent &&   // perdaMax é valor negativo; compara por módulo
                $ganhoMedio   >= (float)$c->ganho_medio_min_percent &&
                $volumeMedio  >= (int)$c->volume_medio_min;

            if ($passa) {
                $aprovados[] = $row;
            }
        }

        return $aprovados;
    }
}
