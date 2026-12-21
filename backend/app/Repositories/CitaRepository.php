<?php

namespace App\Repositories;

use App\Models\Cita;
use App\Models\Servicio;
use App\Models\Usuario;
use App\Interfaces\CitaInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class CitaRepository extends BaseRepository implements CitaInterface
{
    /**
     * Inyecta el modelo Cita al BaseRepository.
     */
    public function __construct(Cita $model)
    {
        parent::__construct($model);
    }

    /**
     * Obtener las citas de un cliente específico.
     */
    public function getByCliente(int $clienteId): Collection
    {
        return $this->model->where('cliente_id', $clienteId)->get();
    }

    /**
     * Obtener las citas asignadas a un empleado específico.
     */
    public function getByEmpleado(int $empleadoId): Collection
    {
        return $this->model->where('empleado_id', $empleadoId)->get();
    }

    /**
     * Obtener citas filtradas por estado.
     */
    public function getByEstado(string $estado): Collection
    {
        return $this->model->where('estado', $estado)->get();
    }

    /**
     * Obtener citas dentro de un rango de fechas.
     */
    public function getByRangoFechas(string $fechaInicio, string $fechaFin): Collection
    {
        return $this->model->whereBetween('fecha', [$fechaInicio, $fechaFin])->get();
    }

    /**
     * Cambiar el estado de una cita.
     */
    public function cambiarEstado(int $codigoCita, string $estado): bool
    {
        $cita = $this->model->find($codigoCita);

        if (! $cita) {
            return false;
        }

        $cita->estado = $estado;

        return $cita->save();
    }

    public function visiblesPara(Usuario $usuario): Collection
    {
        return $this->model->newQuery()
            ->visiblePara($usuario)
            ->orderBy('fecha', 'desc')
            ->orderBy('hora')
            ->get();
    }

    public function buscarVisible(int $id, Usuario $usuario): ?Cita
    {
        return $this->model->newQuery()->visiblePara($usuario)->find($id);
    }

    public function existeCitaEnHorario(
        int $empleadoId,
        string $fecha,
        string $hora,
        int $servicioId,
        ?int $exceptoCitasId = null
    ): bool
    {
        $servicioSolicitado = Servicio::withTrashed()->findOrFail($servicioId);
        $inicioSolicitado = Carbon::parse($fecha.' '.$hora);
        $finSolicitado = $inicioSolicitado->copy()->addMinutes($servicioSolicitado->duracion_min);

        return $this->model->newQuery()
            ->with(['servicio' => fn ($query) => $query->withTrashed()])
            ->where('empleado_id', $empleadoId)
            ->whereDate('fecha', $fecha)
            ->whereNotIn('estado', ['cancelada', 'rechazada'])
            ->when($exceptoCitasId !== null, fn ($query) => $query->whereKeyNot($exceptoCitasId))
            ->get(['citas_id', 'fecha', 'hora', 'servicio_id'])
            ->contains(function (Cita $cita) use ($inicioSolicitado, $finSolicitado): bool {
                $duracion = $cita->servicio?->duracion_min;

                if ($duracion === null || $duracion <= 0) {
                    return true;
                }

                $inicioExistente = Carbon::parse($cita->fecha->toDateString().' '.$cita->hora);
                $finExistente = $inicioExistente->copy()->addMinutes($duracion);

                return $inicioExistente->lt($finSolicitado) && $inicioSolicitado->lt($finExistente);
            });
    }

    public function siguienteCodigo(): int
    {
        return ((int) $this->model->newQuery()->withTrashed()->max('codigo_cita')) + 1;
    }
}