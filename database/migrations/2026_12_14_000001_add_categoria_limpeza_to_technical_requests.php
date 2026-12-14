<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A categoria do problema (escolhida ao abrir o pedido e confirmada pelo técnico ao fechar, para se poder analisar)
 * e o estado de limpeza da máquina, de 1 (muito mau) a 5 (muito bom). As duas são opcionais.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('technical_requests', function (Blueprint $table) {
            $table->string('tipo_avaria', 40)->nullable()->after('observacoes');
            $table->unsignedTinyInteger('estado_limpeza')->nullable()->after('tipo_avaria');
        });
    }

    public function down(): void
    {
        Schema::table('technical_requests', function (Blueprint $table) {
            $table->dropColumn(['tipo_avaria', 'estado_limpeza']);
        });
    }
};
