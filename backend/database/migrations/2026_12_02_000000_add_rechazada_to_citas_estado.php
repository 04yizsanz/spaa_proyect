<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ESTADOS = ['pendiente', 'confirmada', 'en_proceso', 'completada', 'cancelada', 'rechazada'];

    public function up(): void
    {
        Schema::table('citas', function (Blueprint $table): void {
            $table->enum('estado', self::ESTADOS)->default('pendiente')->change();
        });
    }

    public function down(): void
    {
        DB::table('citas')->where('estado', 'rechazada')->update(['estado' => 'cancelada']);

        Schema::table('citas', function (Blueprint $table): void {
            $table->enum('estado', ['pendiente', 'confirmada', 'en_proceso', 'completada', 'cancelada'])
                ->default('pendiente')
                ->change();
        });
    }
};
