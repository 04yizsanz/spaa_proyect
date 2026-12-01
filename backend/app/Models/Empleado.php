<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;



class Empleado extends Model
{
    use HasFactory;
    use SoftDeletes;


    /**
     * Nombre de la tabla asociada.
     */
    protected $table = 'empleados';

    /**
     * Clave primaria personalizada.
     */
    protected $primaryKey = 'empleado_id';

    /**
     * Cargos que no prestan servicios a clientes: gestionan la agenda o el sistema.
     */
    public const ROLES_SIN_ATENCION = ['recepcionista', 'admin', 'administrador'];

    /**
     * Atributos asignables masivamente.
     */
    protected $fillable = [
        'nombre',
        'apellido',
        'documento',
        'correo',
        'telefono',
        'rol',
        'salario',
        'fecha_contratacion',
        'disponibilidad',
    ];

    /**
     * Conversión de tipos.
     */
    protected $casts = [
        'salario' => 'decimal:2',
        'fecha_contratacion' => 'date',
        'disponibilidad' => 'boolean',
    ];

    /**
     * Citas asignadas a este empleado.
     */
    public function citas(): HasMany
    {
        return $this->hasMany(Cita::class, 'empleado_id', 'empleado_id');
    }

    /**
     * Restringe la consulta a los empleados que prestan servicios
     * (estilistas, esteticistas y manicuristas).
     * La comparación se hace en minúsculas para tolerar diferencias
     * de escritura en los valores del enum "rol".
     */
    public function scopeQueAtienden(Builder $query): Builder
    {
        $marcadores = implode(',', array_fill(0, count(self::ROLES_SIN_ATENCION), '?'));

        return $query->whereRaw("LOWER(rol) NOT IN ({$marcadores})", self::ROLES_SIN_ATENCION);
    }
}