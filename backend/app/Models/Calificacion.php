<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Calificacion extends Model
{
    protected $table = 'calificaciones';

    protected $primaryKey = 'calificacion_id';

    protected $fillable = [
        'citas_id',
        'puntaje',
        'comentario',
    ];

    protected $casts = [
        'puntaje' => 'integer',
    ];

    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class, 'citas_id', 'citas_id');
    }
}
