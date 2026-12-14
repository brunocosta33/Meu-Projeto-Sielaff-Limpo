<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** O nº da ordem de serviço do cliente (Lidl/Sonae) e o contacto na loja (nome e telefone de quem pediu). Opcionais. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('technical_requests', function (Blueprint $table) {
            $table->string('os_cliente', 60)->nullable()->after('origem');
            $table->string('contacto_nome', 100)->nullable()->after('os_cliente');
            $table->string('contacto_telefone', 40)->nullable()->after('contacto_nome');
        });
    }

    public function down(): void
    {
        Schema::table('technical_requests', function (Blueprint $table) {
            $table->dropColumn(['os_cliente', 'contacto_nome', 'contacto_telefone']);
        });
    }
};
