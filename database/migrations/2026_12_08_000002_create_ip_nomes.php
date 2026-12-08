<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nomes dados a endereços IP na página de acessos ("Escritório", "Casa do Bruno"...). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ip_nomes', function (Blueprint $table) {
            $table->id();
            $table->string('ip_address', 45)->unique();
            $table->string('nome', 60);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ip_nomes');
    }
};
