<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudCambio extends Model
{
    public const TIPOS = [
        'cambio_turno' => 'Cambio de turno u horario',
        'intercambio_turno' => 'Intercambio de turno',
        'permiso_ausencia' => 'Permiso, vacaciones o ausencia',
        'bloqueo_disponibilidad' => 'Bloqueo de disponibilidad',
        'correccion_cita_servicio' => 'Corrección de cita o servicio',
        'ajuste_informacion' => 'Ajuste de información laboral o personal',
    ];

    protected $table = 'solicitudes_cambio';

    protected $primaryKey = 'solicitud_id';

    protected $fillable = [
        'empleado_id',
        'tipo',
        'fecha_inicio',
        'fecha_fin',
        'empleado_objetivo_id',
        'citas_id',
        'motivo',
        'detalles',
        'estado',
        'revisado_por_usuario_id',
        'revisado_at',
        'respuesta_admin',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'revisado_at' => 'datetime',
    ];

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id', 'empleado_id');
    }

    public function empleadoObjetivo(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_objetivo_id', 'empleado_id');
    }

    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class, 'citas_id', 'citas_id');
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'revisado_por_usuario_id', 'usuario_id');
    }
}
