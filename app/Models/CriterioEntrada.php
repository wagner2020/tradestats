<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CriterioEntrada extends Model
{
    protected $table = 'criterios_entrada';

    // Como é uma única linha “global”, geralmente não precisa de fillable,
    // mas deixo aqui para facilitar updates via create/update.
    protected $fillable = [
        'ganho_min_percent',
        'trades_min',
        'exigir_resultado_positivo',
        'perda_max_percent',
        'ganho_medio_min_percent',
        'volume_medio_min',
    ];



    protected $casts = [
        'exigir_resultado_positivo' => 'boolean',
        'ganho_min_percent' => 'decimal:2',
        'perda_max_percent' => 'decimal:2',
        'ganho_medio_min_percent' => 'decimal:2',
        'volume_medio_min' => 'integer',
    ];

    // Helper para acessar a linha única
    public static function global(): self
    {
        return static::query()->firstOrFail();
    }
}
