<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ExportController; // 👈 Importa o controlador de exportação

// Página inicial → vai para login (ou você pode redirecionar para dashboard se já autenticado)
Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/test/manual', [DashboardController::class, 'testarDeltastats']);

// --- DASHBOARD ---
Route::middleware(['auth', 'verified'])->group(function () {

    // Rota principal do dashboard


    // Alias exigido pelo fluxo de login: Route('dashboard')
    Route::get('/dash', fn () => redirect()->route('dashboard.index'))
        ->name('dashboard');

    // Processamento dos filtros (POST)
    Route::post('/dashboard/processar', [DashboardController::class, 'processar'])
        ->name('dashboard.processar');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard.index');

    // Atualização dos critérios globais
    Route::post('/criterios', [DashboardController::class, 'update'])
        ->name('criterios.update');

    // 👇 Nova rota para exportar CSV
    Route::get('/export/csv', [ExportController::class, 'export'])
        ->name('export.csv');

    Route::get('/export/pdf', [\App\Http\Controllers\DashboardController::class, 'exportarPDF'])
        ->name('export.pdf');



    Route::post('/ativos', [DashboardController::class, 'storeAtivo'])->name('ativos.store');

    Route::post('/importar/manual', [DashboardController::class, 'forcarImportacao'])
        ->name('importar.manual');



});

// --- PERFIL ---
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// --- AUTH (Breeze/Jetstream) ---
require __DIR__ . '/auth.php';
