<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Que ficheiros da instalação são o documento da pré-visita (tipo = 'pre_visita'); os outros ficam null. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installation_pdfs', function (Blueprint $table) {
            $table->string('tipo', 20)->nullable()->after('file_name');
        });
    }

    public function down(): void
    {
        Schema::table('installation_pdfs', function (Blueprint $table) {
            $table->dropColumn('tipo');
        });
    }
};
