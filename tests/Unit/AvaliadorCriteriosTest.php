<?php

namespace Tests\Unit;

use App\Models\CriterioEntrada;
use App\Services\AvaliadorCriterios;
use PHPUnit\Framework\TestCase;

class AvaliadorCriteriosTest extends TestCase
{
    /** @test */
    public function aplica_cortes_corretamente()
    {
        $c = new CriterioEntrada([
            'ganho_min_percent' => 70.00,
            'trades_min' => 10,
            'exigir_resultado_positivo' => true,
            'perda_max_percent' => 2.50,
            'ganho_medio_min_percent' => 0.20,
            'volume_medio_min' => 500000,
        ]);

        $avaliador = new AvaliadorCriterios();

        $metricas = [
            [
                'ticker' => 'TEST3',
                'ganhoPercent' => 75.0,
                'trades' => 12,
                'resultadoPercent' => 15.0,
                'perdaMax' => -1.9,
                'ganhoMedio' => 0.9,
                'volumeMedio' => 800000,
            ],
            [
                'ticker' => 'REPROV3',
                'ganhoPercent' => 60.0, // abaixo do corte
                'trades' => 12,
                'resultadoPercent' => 10.0,
                'perdaMax' => -1.5,
                'ganhoMedio' => 0.5,
                'volumeMedio' => 900000,
            ],
        ];

        $aprovados = $avaliador->apply($c, $metricas);

        $this->assertCount(1, $aprovados);
        $this->assertEquals('TEST3', $aprovados[0]['ticker']);
    }
}

