<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alertas de stock: um técnico registou peças gastas que não tinha no stock da carrinha (no site).
 * Pode gastar na mesma; o coordenador vê o alerta e marca-o como visto.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('alertas_stock')) {
            return;
        }
        Schema::create('alertas_stock', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('technician_id')->index();
            $table->unsignedBigInteger('item_id')->index();
            $table->unsignedBigInteger('consumo_id')->nullable()->index();   // a linha da peça gasta
            $table->unsignedBigInteger('technical_request_id')->nullable();
            $table->string('origem', 120)->nullable();                       // "Pedido #202" ou "Guia GGT 31.32"
            $table->integer('quantidade');                                   // quantas registou
            $table->integer('tinha');                                        // quantas tinha no site
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('visto_em')->nullable();
            $table->unsignedBigInteger('visto_por')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alertas_stock');
    }
};
