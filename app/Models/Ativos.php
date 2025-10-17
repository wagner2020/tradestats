<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;


class Ativos extends Model
{
    protected $fillable = ['ticker', 'nome', 'mercado', 'fonte', 'habilitado'];
    protected $casts = ['habilitado' => 'boolean'];

    public function scopeHabilitados($q)
    {
        return $q->where('habilitado', true);
    }

    /** Retorna apenas os tickers (sem sufixo) habilitados, ordenados */
    public static function tickersHabilitados(): array
    {
        return static::habilitados()
            ->orderBy('ticker')
            ->pluck('ticker')
            ->all();
    }

    public static function tickersHabilitadosCached(int $minutes = 120): array
    {
        return Cache::remember('ativos_habilitados', $minutes, fn() => static::tickersHabilitados());
    }
}
