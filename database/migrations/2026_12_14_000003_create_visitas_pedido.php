<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** As visitas em que o pedido não ficou concluído: o técnico esteve lá, o que fez e porque é que tem de voltar. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitas_pedido', function (Blueprint $table) {
            $table->id();
            // technical_requests.id é INT com sinal: sem chave estrangeira
            $table->integer('technical_request_id')->index();
            $table->unsignedBigInteger('user_id')->nullable();   // o técnico que lá esteve
            $table->dateTime('data');                            // quando lá esteve
            $table->text('trabalho');                            // o que fez
            $table->string('motivo', 30);                        // porque tem de voltar
            $table->dateTime('voltar_em')->nullable();           // o dia para voltar, se já se sabe
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitas_pedido');
    }
};
