<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('ativos', function (Blueprint $t) {
            $t->id();
            $t->string('ticker', 20)->unique();     // ex: PETR4, VALE3
            $t->string('nome')->nullable();         // opcional, se conseguir da API
            $t->string('mercado')->nullable();      // ex: B3, NASDAQ...
            $t->string('fonte')->nullable();        // ex: brapi, yfinance, etc.
            $t->boolean('habilitado')->default(true);
            $t->timestamps();
            $t->index(['habilitado']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('ativos');
    }
};
