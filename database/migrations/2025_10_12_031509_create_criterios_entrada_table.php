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
        Schema::create('criterios_entrada', function (Blueprint $table) {
            $table->id();
            $table->decimal('ganho_min_percent', 5, 2)->default(69.00);
            $table->integer('trades_min')->default(10);
            $table->boolean('exigir_resultado_positivo')->default(true);
            $table->decimal('perda_max_percent', 5, 2)->default(2.50);
            $table->decimal('ganho_medio_min_percent', 5, 2)->default(0.20);
            $table->unsignedBigInteger('volume_medio_min')->default(500000);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('criterios_entrada');
    }
};
