<?php

namespace App\Services;

use App\Interfaces\CitaInterface;
use App\Models\Cita;
use App\Models\Empleado;
use App\Models\Usuario;
use App\Notifications\CitaConfirmadaNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use LogicException;

/**
 * Reglas de negocio de citas, compartidas por la API y la web.
 *
 * La autorización sobre una cita concreta (ver, editar, eliminar) la resuelve
 * CitaPolicy. Aquí se aplican las reglas de campo: propietario, estado,
 * código y disponibilidad del empleado.
 */
class CitaService
{
    public function __construct(
        protected CitaInterface $citaRepository
    ) {}

    public function getAll(): Collection
    {
        return $this->citaRepository->getAll();
    }

    public function getById(int $id): ?Cita
    {
        return $this->citaRepository->getById($id);
    }

    /**
     * Citas que el usuario puede consultar.
     */
    public function listarPara(Usuario $actor): Collection
    {
        return $this->citaRepository->visiblesPara($actor);
    }

    /**
     * Cita por id solo si el usuario puede verla; null en otro caso (se responde 404).
     */
    public function buscarVisible(int $id, Usuario $actor): ?Cita
    {
        return $this->citaRepository->buscarVisible($id, $actor);
    }

    /**
     * @throws AuthorizationException si el usuario intenta agendar para otro cliente o con un estado no permitido.
     * @throws InvalidArgumentException si el empleado ya tiene una cita en ese horario.
     */
    public function crear(array $data, Usuario $actor): Cita
    {
        if (! $actor->tienePermiso('citas.gestionar')) {
            $clienteId = $actor->cliente?->cliente_id;

            if ($clienteId === null) {
                throw new AuthorizationException('Tu cuenta no tiene un perfil de cliente asociado.');
            }

            if (isset($data['cliente_id']) && (int) $data['cliente_id'] !== (int) $clienteId) {
                throw new AuthorizationException('No puedes agendar citas a nombre de otro cliente.');
            }

            // Un cliente siempre agenda a su nombre y el código lo asigna el servidor.
            $data['cliente_id'] = $clienteId;
            unset($data['codigo_cita']);
        }

        $data['estado'] = $data['estado'] ?? 'pendiente';
        Gate::forUser($actor)->authorize('crearConEstado', [Cita::class, $data['estado']]);

        $data['hora'] = $this->normalizarHora($data['hora']);

        if ($this->reservaHorario($data['estado'])) {
            return DB::transaction(function () use ($data): Cita {
                $empleadoId = (int) $data['empleado_id'];
                $this->bloquearEmpleadoDisponible($empleadoId);
                $this->verificarDisponibilidad(
                    $empleadoId,
                    $data['fecha'],
                    $data['hora'],
                    (int) $data['servicio_id']
                );

                return $this->crearConCodigo($data);
            });
        }

        return $this->crearConCodigo($data);
    }

    /**
     * @throws AuthorizationException si la edición o el cambio de estado no está permitido.
     * @throws InvalidArgumentException si la cita entra en conflicto con otra reserva.
     */
    public function actualizar(Cita $cita, array $data, Usuario $actor): Cita
    {
        return DB::transaction(function () use ($cita, $data, $actor): Cita {
            $citaBloqueada = Cita::query()->lockForUpdate()->findOrFail($cita->getKey());

            return $this->actualizarBloqueado($citaBloqueada, $data, $actor);
        });
    }

    /**
     * Resuelve una solicitud pendiente como confirmada o rechazada.
     */
    public function resolverSolicitud(Cita $cita, string $estado, Usuario $actor): Cita
    {
        if (! in_array($estado, ['confirmada', 'rechazada'], true)) {
            throw new InvalidArgumentException('La decisión de la solicitud no es válida.');
        }

        return DB::transaction(function () use ($cita, $estado, $actor): Cita {
            $citaBloqueada = Cita::query()->lockForUpdate()->findOrFail($cita->getKey());

            if ($citaBloqueada->estado !== 'pendiente') {
                throw new InvalidArgumentException('Solo se pueden resolver solicitudes pendientes.');
            }

            Gate::forUser($actor)->authorize('cambiarEstado', [$citaBloqueada, $estado]);

            return $this->actualizarBloqueado($citaBloqueada, ['estado' => $estado], $actor);
        });
    }

    private function actualizarBloqueado(Cita $cita, array $data, Usuario $actor): Cita
    {
        if (array_key_exists('estado', $data) && $data['estado'] === null) {
            unset($data['estado']);
        }

        $gate = Gate::forUser($actor);

        $soloCambiaEstado = array_keys($data) === ['estado'];
        if (! $soloCambiaEstado || ! $gate->allows('cambiarEstado', [$cita, $data['estado']])) {
            $gate->authorize('update', $cita);
        }

        if (array_key_exists('cliente_id', $data) && (int) $data['cliente_id'] !== (int) $cita->cliente_id) {
            $gate->authorize('reasignar', $cita);
        }

        if (array_key_exists('codigo_cita', $data)
            && (int) $data['codigo_cita'] !== (int) $cita->codigo_cita
            && ! $actor->tienePermiso('citas.gestionar')) {
            throw new AuthorizationException('No puedes modificar el código de la cita.');
        }

        if (array_key_exists('estado', $data) && $data['estado'] !== $cita->estado) {
            $gate->authorize('cambiarEstado', [$cita, $data['estado']]);
        }

        if (array_key_exists('hora', $data)) {
            $data['hora'] = $this->normalizarHora($data['hora']);
        }

        $horaActual = $this->normalizarHora((string) $cita->hora);
        $empleadoId = (int) ($data['empleado_id'] ?? $cita->empleado_id);
        $fecha = Carbon::parse($data['fecha'] ?? $cita->fecha)->toDateString();
        $hora = $data['hora'] ?? $horaActual;
        $servicioId = (int) ($data['servicio_id'] ?? $cita->servicio_id);
        $estado = $data['estado'] ?? $cita->estado;

        $cambiaHorario = $empleadoId !== (int) $cita->empleado_id
            || $fecha !== $cita->fecha?->toDateString()
            || $hora !== $horaActual
            || $servicioId !== (int) $cita->servicio_id;
        $seReactiva = in_array($cita->estado, ['cancelada', 'rechazada'], true)
            && $this->reservaHorario($estado);
        $seAprueba = $cita->estado === 'pendiente' && $estado === 'confirmada';

        if ($this->reservaHorario($estado) && ($cambiaHorario || $seReactiva || $seAprueba)) {
            $this->bloquearEmpleadoDisponible($empleadoId);
            $this->verificarDisponibilidad(
                $empleadoId,
                $fecha,
                $hora,
                $servicioId,
                (int) $cita->getKey()
            );
        }

        $estadoAnterior = $cita->estado;
        $cita->update($data);

        if ($estado === 'confirmada' && $estadoAnterior !== 'confirmada') {
            $this->notificarConfirmacionAlConfirmar($cita);
        }

        return $cita->fresh();
    }

    public function eliminar(Cita $cita): bool
    {
        return (bool) $cita->delete();
    }

    public function delete(int $id): bool
    {
        // El repositorio devuelve null si la cita no existe.
        return (bool) $this->citaRepository->delete($id);
    }

    public function getByCliente(int $clienteId): Collection
    {
        return $this->citaRepository->getByCliente($clienteId);
    }

    public function getByEmpleado(int $empleadoId): Collection
    {
        return $this->citaRepository->getByEmpleado($empleadoId);
    }

    public function getByEstado(string $estado): Collection
    {
        return $this->citaRepository->getByEstado($estado);
    }

    public function getByRangoFechas(string $fechaInicio, string $fechaFin): Collection
    {
        return $this->citaRepository->getByRangoFechas($fechaInicio, $fechaFin);
    }

    public function cambiarEstado(int $codigoCita, string $estado): bool
    {
        return $this->citaRepository->cambiarEstado($codigoCita, $estado);
    }

    /**
     * Crea la cita asignando el código en el servidor cuando no viene informado.
     * Si dos altas simultáneas obtienen el mismo código, la restricción única de
     * la base de datos lo detecta y se reintenta.
     */
    private function crearConCodigo(array $data): Cita
    {
        if (! empty($data['codigo_cita'])) {
            return $this->citaRepository->create($data);
        }

        for ($intento = 1; ; $intento++) {
            $data['codigo_cita'] = $this->citaRepository->siguienteCodigo();

            try {
                return $this->citaRepository->create($data);
            } catch (UniqueConstraintViolationException $e) {
                if ($intento >= 3) {
                    throw $e;
                }
            }
        }
    }

    private function verificarDisponibilidad(
        int $empleadoId,
        string $fecha,
        string $hora,
        int $servicioId,
        ?int $exceptoCitasId = null
    ): void
    {
        $fecha = Carbon::parse($fecha)->toDateString();

        if ($this->citaRepository->existeCitaEnHorario($empleadoId, $fecha, $hora, $servicioId, $exceptoCitasId)) {
            throw new InvalidArgumentException('El horario se superpone con otra cita del profesional seleccionado.');
        }
    }

    private function bloquearEmpleadoDisponible(int $empleadoId): void
    {
        $empleado = Empleado::query()->lockForUpdate()->find($empleadoId);

        if ($empleado === null || ! $empleado->disponibilidad) {
            throw new InvalidArgumentException('El profesional seleccionado no está disponible.');
        }
    }

    private function reservaHorario(string $estado): bool
    {
        return ! in_array($estado, ['cancelada', 'rechazada'], true);
    }

    private function notificarConfirmacionAlConfirmar(Cita $cita): void
    {
        $cita->loadMissing(['cliente.usuario', 'servicio', 'empleado']);
        $cliente = $cita->cliente?->usuario;

        if ($cliente === null) {
            throw new LogicException('No se pudo encontrar la cuenta del cliente para notificar la confirmación.');
        }

        DB::afterCommit(static function () use ($cliente, $cita): void {
            $cliente->notify(new CitaConfirmadaNotification($cita));
        });
    }

    /**
     * Normaliza la hora al formato de la columna TIME (H:i:s): el formulario y la
     * API envían H:i y la base de datos devuelve H:i:s.
     */
    private function normalizarHora(string $hora): string
    {
        return Carbon::parse($hora)->format('H:i:s');
    }

    /**
     * Listado paginado para las pantallas web (ver BaseInterface::paginar).
     */
    public function paginar(array $opciones = [])
    {
        return $this->citaRepository->paginar($opciones);
    }
}
