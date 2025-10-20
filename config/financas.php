<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Configurações de integração financeira
    |--------------------------------------------------------------------------
    |
    | Aqui você centraliza tudo que for relacionado a integrações financeiras,
    | como sufixos de bolsa, timeouts e chaves de API (se houver).
    |
    */

    // Sufixos de exchanges (ex.: .SA = ações da B3)
    'exchanges' => [
        'b3' => '.SA',
        'nasdaq' => '',
        'crypto' => '-USD',
    ],

    // Timeout das requisições (em segundos)
    'timeout_http' => env('FINANCAS_TIMEOUT_HTTP', 10),
    'cron_time' => env('FINANCAS_CRON_TIME', '02:00'),
];
