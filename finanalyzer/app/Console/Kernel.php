<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        \App\Console\Commands\AtualizarAtivosCommand::class,
    ];

    protected function schedule(Schedule $schedule): void
    {
        // Executa todos os dias às 8h da manhã
        $schedule->command('app:atualizar-ativos')->dailyAt('08:00');
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');
    }
}
