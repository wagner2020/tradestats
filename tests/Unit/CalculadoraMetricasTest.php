<?php

namespace Tests\Unit;

use App\Services\CalculadoraMetricas;
use PHPUnit\Framework\TestCase;

class CalculadoraMetricasTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\Test]
    public function calcula_metricas_para_serie_curta()
    {
        // candles mínimos (datas omitidas aqui, sua service provavelmente aceita arrays com close/volume etc.)
        $serie = [
            ['date'=>'2025-01-01','close'=>10.00,'adjClose'=>10.00,'volume'=>1000],
            ['date'=>'2025-01-02','close'=>10.50,'adjClose'=>10.50,'volume'=>1200],
            ['date'=>'2025-01-03','close'=>10.30,'adjClose'=>10.30,'volume'=>900],
            ['date'=>'2025-01-06','close'=>10.80,'adjClose'=>10.80,'volume'=>1500],
        ];

        $calc = new CalculadoraMetricas();

        $metricas = $calc->calcularParaTicker($serie, 2.0); // variação X%=2.0 p/ heurística de trade

        // checks básicos (ajuste conforme sua implementação)
        $this->assertArrayHasKey('trades', $metricas);
        $this->assertArrayHasKey('ganhoPercent', $metricas);
        $this->assertArrayHasKey('perdaMax', $metricas);
        $this->assertGreaterThanOrEqual(0, $metricas['trades']);
        $this->assertIsFloat($metricas['ganhoPercent']);
        $this->assertIsFloat($metricas['resultadoPercent']);
        $this->assertIsFloat($metricas['ganhoMedio']);
    }

    /** @test */
    public function trata_bordas_sem_explodir()
    {
        $calc = new CalculadoraMetricas();

        // série vazia
        $this->assertIsArray($calc->calcularParaTicker([], 2.0));

        // série com 1 candle
        $serie1 = [['date'=>'2025-01-01','close'=>10,'adjClose'=>10,'volume'=>0]];
        $m1 = $calc->calcularParaTicker($serie1, 2.0);
        $this->assertEquals(0, $m1['trades']);
    }
}

