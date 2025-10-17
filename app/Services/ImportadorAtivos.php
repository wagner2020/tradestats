<?php

namespace App\Services;


use App\Models\Ativos;
use Illuminate\Support\Facades\Http;

class ImportadorAtivos
{
    public function importarDeBrapi(): int
    {
        // 1) Buscar lista bruta
        $resp = Http::timeout(30)->get('https://brapi.dev/api/available');
        $todos = $resp->ok() ? ($resp->json()['stocks'] ?? []) : [];

        if (empty($todos)) {
            return 0;
        }

        // 2) Filtrar (remover tickers que terminam com 11, 34 ou F)
        $filtrados = array_filter($todos, fn ($t) => !preg_match('/(11|34|F)$/i', $t));

        // 3) Normalizar (uppercase + trim)
        $normalizados = array_map(function ($t) {
            $t = strtoupper(trim($t));
            // Se quiser forçar somente letras/números:
            // $t = preg_replace('/[^A-Z0-9\.\-]/', '', $t);
            return $t;
        }, $filtrados);

        // 4) Montar rows para upsert
        $now  = now();
        $rows = array_map(fn ($t) => [
            'ticker'     => $t,
            'nome'       => null,         // se tiver como enriquecer, preencha
            'mercado'    => 'B3',
            'fonte'      => 'brapi',
            'habilitado' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $normalizados);

        // 5) Upsert por ticker
        return Ativos::upsert(
            $rows,
            uniqueBy: ['ticker'],
            update: ['nome','mercado','fonte','habilitado','updated_at']
        );
    }
}
