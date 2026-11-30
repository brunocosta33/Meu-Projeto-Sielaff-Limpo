<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Manutenções anuais passadas aos técnicos como pedidos. Só acrescenta colunas (todas vazias
 * nos registos que já existem), por isso nada do que está feito muda; o down() tira-as outra vez.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('technical_requests', function (Blueprint $table) {
            // De que manutenção anual (e de que ano) é este pedido. Sem FK: technical_requests é INT com sinal.
            $table->unsignedBigInteger('store_maintenance_id')->nullable()->index();
            $table->unsignedSmallInteger('manutencao_ano')->nullable();
        });

        Schema::table('store_maintenance_records', function (Blueprint $table) {
            // O pedido que fechou esta manutenção (vazio quando foi marcada à mão)
            $table->integer('technical_request_id')->nullable()->index();
        });

        Schema::table('store_maintenance_files', function (Blueprint $table) {
            // O anexo do pedido de onde veio esta cópia, para não se copiar duas vezes
            $table->unsignedBigInteger('technical_request_file_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('store_maintenance_files', function (Blueprint $table) {
            $table->dropIndex(['technical_request_file_id']);
            $table->dropColumn('technical_request_file_id');
        });

        Schema::table('store_maintenance_records', function (Blueprint $table) {
            $table->dropIndex(['technical_request_id']);
            $table->dropColumn('technical_request_id');
        });

        Schema::table('technical_requests', function (Blueprint $table) {
            $table->dropIndex(['store_maintenance_id']);
            $table->dropColumn(['store_maintenance_id', 'manutencao_ano']);
        });
    }
};
