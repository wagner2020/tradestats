<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */

    public function up(): void
    {
        Schema::create('historico_precos', function (Blueprint $table) {
            $table->id();

            $table->string('ticker', 20);
            $table->date('data');

            $table->decimal('abertura', 14, 6)->nullable();
            $table->decimal('maxima', 14, 6)->nullable();
            $table->decimal('minima', 14, 6)->nullable();
            $table->decimal('fechamento', 14, 6)->nullable();
            $table->decimal('fechamento_ajustado', 14, 6)->nullable();
            $table->unsignedBigInteger('volume')->nullable();

            $table->timestamps();

            // Índice único (ticker + data)
            $table->unique(['ticker', 'data']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historico_precos');
    }
};
