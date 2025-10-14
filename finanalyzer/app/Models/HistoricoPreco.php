<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistoricoPreco extends Model
{
    protected $table = 'historico_precos';

    protected $fillable = [
        'ticker',
        'data',
        'abertura',
        'maxima',
        'minima',
        'fechamento',
        'fechamento_ajustado',
        'volume',
    ];

    protected $casts = [
        'data' => 'date',              // ✅ conforme pedido
        'abertura' => 'decimal:6',
        'maxima' => 'decimal:6',
        'minima' => 'decimal:6',
        'fechamento' => 'decimal:6',
        'fechamento_ajustado' => 'decimal:6',
        'volume' => 'integer',
    ];
}
