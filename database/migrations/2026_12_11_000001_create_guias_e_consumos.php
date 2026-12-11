<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Guias e consumos: as guias de cada técnico (com o PDF e o Excel "Saída de stock") e as peças
 * gastas, registadas nos pedidos (ou à mão na guia). Só registo: não mexe no stock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guias', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index(); // o técnico
            $table->string('codigo', 60);                    // vai para o Excel (Doc. AT e nome da folha)
            $table->string('viatura', 30)->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamp('fechada_em')->nullable();     // quando se criou a guia seguinte do técnico
            $table->string('excel_path')->nullable();        // o Excel como ficou ao fechar
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('guia_ficheiros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guia_id')->constrained('guias')->cascadeOnDelete();
            $table->string('path');
            $table->string('nome');
            $table->unsignedBigInteger('tamanho')->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('consumos_pecas', function (Blueprint $table) {
            $table->id();
            // technical_requests.id é INT com sinal: sem chave estrangeira
            $table->integer('technical_request_id')->nullable()->index();
            $table->foreignId('guia_id')->nullable()->constrained('guias')->nullOnDelete();
            $table->unsignedBigInteger('item_id')->nullable()->index();
            $table->string('referencia', 80);
            $table->string('descricao');
            $table->decimal('quantidade', 10, 2);
            // Só nas linhas postas à mão na guia (as dos pedidos vêm do pedido)
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->dateTime('data')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consumos_pecas');
        Schema::dropIfExists('guia_ficheiros');
        Schema::dropIfExists('guias');
    }
};
