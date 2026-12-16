<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** O nº da call do cliente, ao lado do nº da OS (a hotline preenche ao abrir o pedido; opcional). */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('technical_requests', 'call_cliente')) {
            Schema::table('technical_requests', function (Blueprint $table) {
                $table->string('call_cliente', 60)->nullable()->after('os_cliente');
            });
        }
    }

    public function down(): void
    {
        Schema::table('technical_requests', function (Blueprint $table) {
            $table->dropColumn('call_cliente');
        });
    }
};
