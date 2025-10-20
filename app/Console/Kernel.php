<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        \App\Console\Commands\AtualizarAtivosCommand::class,
        \App\Console\Commands\AtualizarDiarioCommand::class,
    ];

    protected function schedule(Schedule $schedule): void
    {
        $time = config('financas.cron_time', '02:00'); // HH:MM
        $schedule->command('financas:atualizar-diario')->dailyAt($time)
            ->appendOutputTo(storage_path('logs/schedule.log'));
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');
    }
}
