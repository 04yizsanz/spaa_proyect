<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('factura_servicio', function (Blueprint $table) {
            $table->unsignedTinyInteger('descuento_porcentaje')->default(0);
            $table->foreignId('promocion_id')->nullable()
                ->constrained('promociones', 'promocion_id')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('factura_servicio', function (Blueprint $table) {
            $table->dropForeign(['promocion_id']);
            $table->dropColumn(['promocion_id', 'descuento_porcentaje']);
        });
    }
};
