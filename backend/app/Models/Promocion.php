<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promocion extends Model
{
    protected $table = 'promociones';

    protected $primaryKey = 'promocion_id';

    protected $fillable = [
        'titulo',
        'descripcion',
        'servicio_id',
        'porcentaje_descuento',
        'fecha_inicio',
        'fecha_fin',
        'activo',
    ];

    protected $casts = [
        'porcentaje_descuento' => 'integer',
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'activo' => 'boolean',
    ];

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id', 'servicio_id');
    }

    public function lineasFactura(): HasMany
    {
        return $this->hasMany(FacturaServicio::class, 'promocion_id', 'promocion_id');
    }

    public function scopeVigentes(Builder $query): Builder
    {
        $hoy = now()->toDateString();

        return $query->where('activo', true)
            ->whereDate('fecha_inicio', '<=', $hoy)
            ->whereDate('fecha_fin', '>=', $hoy);
    }

    public static function mejorVigenteParaServicio(int $servicioId, ?string $fecha = null): ?self
    {
        $fecha ??= now()->toDateString();

        return static::query()
            ->where('activo', true)
            ->whereDate('fecha_inicio', '<=', $fecha)
            ->whereDate('fecha_fin', '>=', $fecha)
            ->where(fn (Builder $query) => $query
                ->whereNull('servicio_id')
                ->orWhere('servicio_id', $servicioId))
            ->orderByDesc('porcentaje_descuento')
            ->orderBy('promocion_id')
            ->first();
    }
}
