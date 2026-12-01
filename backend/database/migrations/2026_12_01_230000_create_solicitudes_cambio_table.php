<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_cambio', function (Blueprint $table) {
            $table->id('solicitud_id');
            $table->foreignId('empleado_id')
                ->constrained('empleados', 'empleado_id')
                ->cascadeOnDelete();
            $table->enum('tipo', [
                'cambio_turno',
                'intercambio_turno',
                'permiso_ausencia',
                'bloqueo_disponibilidad',
                'correccion_cita_servicio',
                'ajuste_informacion',
            ]);
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->foreignId('empleado_objetivo_id')->nullable()
                ->constrained('empleados', 'empleado_id')
                ->nullOnDelete();
            $table->foreignId('citas_id')->nullable()
                ->constrained('citas', 'citas_id')
                ->nullOnDelete();
            $table->string('motivo', 500);
            $table->text('detalles')->nullable();
            $table->enum('estado', ['pendiente', 'aprobada', 'rechazada'])->default('pendiente');
            $table->foreignId('revisado_por_usuario_id')->nullable()
                ->constrained('usuarios', 'usuario_id')
                ->nullOnDelete();
            $table->timestamp('revisado_at')->nullable();
            $table->text('respuesta_admin')->nullable();
            $table->timestamps();

            $table->index(['estado', 'created_at']);
            $table->index(['empleado_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_cambio');
    }
};
