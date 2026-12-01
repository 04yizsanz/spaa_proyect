<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promociones', function (Blueprint $table) {
            $table->id('promocion_id');
            $table->string('titulo', 100);
            $table->text('descripcion')->nullable();
            $table->foreignId('servicio_id')->nullable()
                ->constrained('servicios', 'servicio_id')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->unsignedTinyInteger('porcentaje_descuento');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['activo', 'fecha_inicio', 'fecha_fin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promociones');
    }
};
