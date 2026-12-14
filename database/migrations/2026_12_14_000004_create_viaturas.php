<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * As viaturas dos técnicos e o registo mensal de cada uma: os quilómetros totais e uma pequena checklist
 * (pneus, danos exteriores, luzes, avisos no painel), com fotografias e alguma anomalia a reportar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('viaturas', function (Blueprint $table) {
            $table->id();
            $table->string('matricula', 20)->unique();
            $table->string('modelo', 100)->nullable();
            $table->unsignedBigInteger('user_id')->nullable()->index(); // o técnico a quem está atribuída
            $table->boolean('ativa')->default(true);
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('viatura_registos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viatura_id')->constrained('viaturas')->cascadeOnDelete();
            $table->date('mes');                                   // o dia 1 do mês a que se refere
            $table->unsignedInteger('km');                         // os quilómetros totais
            $table->json('checklist');                             // {ponto: {ok, nota}}
            $table->text('anomalia')->nullable();
            $table->string('foto_km_path')->nullable();            // a fotografia do conta-quilómetros
            $table->string('foto_km_thumb')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();     // quem registou (o técnico)
            $table->timestamps();
            $table->unique(['viatura_id', 'mes']);
        });

        Schema::create('viatura_fotos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registo_id')->constrained('viatura_registos')->cascadeOnDelete();
            $table->string('ponto', 20);                           // o ponto da checklist (ou "anomalia")
            $table->string('path');
            $table->string('thumb_path')->nullable();
            $table->string('nome');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('viatura_fotos');
        Schema::dropIfExists('viatura_registos');
        Schema::dropIfExists('viaturas');
    }
};
