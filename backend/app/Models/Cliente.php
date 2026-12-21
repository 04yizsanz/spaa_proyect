<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cliente extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'clientes'; // Especificamos el nombre de la tabla en la BD

    protected $primaryKey = 'cliente_id'; // Definimos la clave primaria

    protected $fillable = [ // Definimos los campos
        'usuario_id',
        'fecha_nacimiento',
        'preferencias',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id', 'usuario_id'); // Un cliente pertenece a un usuario
    }

    public function citas(): HasMany
    {
        return $this->hasMany(Cita::class, 'cliente_id', 'cliente_id');
    }

    public function serviciosFavoritos(): HasMany
    {
        return $this->hasMany(ServicioFavorito::class, 'cliente_id', 'cliente_id');
    }

    public function empleadosFavoritos(): HasMany
    {
        return $this->hasMany(EmpleadoFavorito::class, 'cliente_id', 'cliente_id');
    }

    public function reserva()
    {
        return $this->hasMany(Reserva::class, 'cliente_id', 'cliente_id'); // Un cliente tiene muchas reservas
    }

    public function venta()
    {
        return $this->hasMany(Venta::class, 'cliente_id', 'cliente_id'); // Un cliente tiene muchas ventas
    }

    /**
     * Clientes que el usuario puede consultar: todos con 'clientes.ver';
     * solo su propio perfil con 'clientes.propio'; ninguno en otro caso.
     */
    public function scopeVisiblePara(Builder $query, Usuario $usuario): Builder
    {
        if ($usuario->tienePermiso('clientes.ver')) {
            return $query;
        }

        if ($usuario->tienePermiso('clientes.propio')) {
            return $query->where($this->qualifyColumn('usuario_id'), $usuario->usuario_id);
        }

        if ($usuario->tienePermiso('clientes.ver_asignados')) {
            $empleadoId = $usuario->empleado?->empleado_id;

            return $empleadoId === null
                ? $query->whereRaw('1 = 0')
                : $query->whereHas('citas', fn (Builder $citas) => $citas
                    ->where('empleado_id', $empleadoId)
                    ->whereIn('estado', Cita::ESTADOS_VISIBLES_EMPLEADO));
        }

        return $query->whereRaw('1 = 0');
    }
}
