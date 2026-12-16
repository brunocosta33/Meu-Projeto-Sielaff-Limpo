<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stock ligado à Alemanha e às peças gastas:
 * - users.lagerort: o número do armazém do técnico nos ficheiros "Lagerbestand" que vêm da Alemanha;
 * - consumos_pecas.conta_stock e stock_movement_id: as peças gastas registadas daqui para a frente saem do stock do técnico;
 * - stock_movements.quantity passa a aceitar números negativos (o "Ajuste manual" para tirar stock dava erro).
 */
return new class extends Migration
{
    /** Os técnicos de hoje (16/12/2026), pelo nome. Quem não existir fica para escolher na importação. */
    private const LAGERORTS = [
        '51760002' => 'Júlio Batista',
        '51760006' => 'Gonçalo Correia',
        '51760007' => 'Carlos Costa',
    ];

    public function up(): void
    {
        if (!Schema::hasColumn('users', 'lagerort')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('lagerort', 20)->nullable()->unique();
            });
        }

        Schema::table('consumos_pecas', function (Blueprint $table) {
            if (!Schema::hasColumn('consumos_pecas', 'conta_stock')) {
                $table->boolean('conta_stock')->default(false)->after('quantidade');
            }
            if (!Schema::hasColumn('consumos_pecas', 'stock_movement_id')) {
                $table->unsignedBigInteger('stock_movement_id')->nullable()->after('conta_stock');
            }
        });

        // Com sinal: os ajustes para tirar stock são negativos
        $coluna = collect(DB::select("SHOW COLUMNS FROM stock_movements WHERE Field = 'quantity'"))->first();
        if ($coluna && str_contains(strtolower($coluna->Type), 'unsigned')) {
            DB::statement('ALTER TABLE stock_movements MODIFY quantity INT'
                . ($coluna->Null === 'YES' ? ' NULL' : ' NOT NULL')
                . ($coluna->Default !== null ? ' DEFAULT ' . (int) $coluna->Default : ''));
        }

        foreach (self::LAGERORTS as $lagerort => $nome) {
            if (DB::table('users')->where('lagerort', $lagerort)->exists()) {
                continue;
            }
            $ids = DB::table('users')->whereNull('deleted_at')->where('name', $nome)->pluck('id');
            if ($ids->count() === 1) {
                DB::table('users')->where('id', $ids->first())->whereNull('lagerort')->update(['lagerort' => $lagerort]);
            }
        }
    }

    public function down(): void
    {
        // A quantidade dos movimentos fica com sinal: pode já haver ajustes negativos gravados
        Schema::table('consumos_pecas', function (Blueprint $table) {
            $table->dropColumn(['conta_stock', 'stock_movement_id']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['lagerort']);
            $table->dropColumn('lagerort');
        });
    }
};
