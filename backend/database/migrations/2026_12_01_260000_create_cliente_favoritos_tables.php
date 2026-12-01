<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cliente_servicio_favorito', function (Blueprint $table) {
            $table->id('favorito_id');
            $table->foreignId('cliente_id')->constrained('clientes', 'cliente_id')->cascadeOnDelete();
            $table->foreignId('servicio_id')->constrained('servicios', 'servicio_id')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['cliente_id', 'servicio_id']);
        });

        Schema::create('cliente_empleado_favorito', function (Blueprint $table) {
            $table->id('favorito_id');
            $table->foreignId('cliente_id')->constrained('clientes', 'cliente_id')->cascadeOnDelete();
            $table->foreignId('empleado_id')->constrained('empleados', 'empleado_id')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['cliente_id', 'empleado_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cliente_empleado_favorito');
        Schema::dropIfExists('cliente_servicio_favorito');
    }
};
