<?php

namespace App\Console;

use App\Console\Commands\AtualizarDiarioCommand;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        AtualizarDiarioCommand::class,
    ];

    protected function schedule(Schedule $schedule): void
    {
        try {
            $time = config('financas.cron_time', '02:00');

            $schedule->command('financas:atualizar-diario')
                ->name('Atualizar Diário') // 👈 aparece no schedule:list
                ->description('Importa e atualiza os candles do dia anterior')
                ->dailyAt($time)
                ->withoutOverlapping()
                ->appendOutputTo(storage_path('logs/schedule.log'));

            Log::info("[Scheduler] Comando 'financas:atualizar-diario' registrado para {$time}.");
        } catch (\Throwable $e) {
            Log::error('[Scheduler] Erro ao registrar agendamento: ' . $e->getMessage());
        }
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');
        require base_path('routes/console.php');
    }
}
