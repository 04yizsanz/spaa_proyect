<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ESTADOS = ['pendiente', 'confirmada', 'en_proceso', 'completada', 'cancelada'];

    public function up(): void
    {
        Schema::table('citas', function (Blueprint $table): void {
            $table->enum('estado', self::ESTADOS)->default('pendiente')->change();
        });
    }

    public function down(): void
    {
        DB::table('citas')->where('estado', 'en_proceso')->update(['estado' => 'confirmada']);

        Schema::table('citas', function (Blueprint $table): void {
            $table->enum('estado', ['pendiente', 'confirmada', 'completada', 'cancelada'])
                ->default('pendiente')
                ->change();
        });
    }
};
