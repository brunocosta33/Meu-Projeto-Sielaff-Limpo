<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fotografia de cada artigo do stock (e a miniatura para a lista). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('imagem_path')->nullable();
            $table->string('imagem_thumb_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['imagem_path', 'imagem_thumb_path']);
        });
    }
};
