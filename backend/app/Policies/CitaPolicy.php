<?php

namespace App\Policies;

use App\Models\Cita;
use App\Models\Usuario;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Carbon;

/**
 * Reglas de acceso a citas (las mismas para la web y la API):
 *  - 'citas.ver_todas'  → consulta toda la agenda.
 *  - 'citas.ver_asignadas' → consulta citas autorizadas asignadas y sus clientes.
 *  - 'citas.estado_servicio' → inicia y completa solo citas asignadas.
 *  - 'citas.gestionar'  → crea y edita cualquier cita, la reasigna y cambia su estado.
 *  - 'citas.eliminar'   → elimina citas.
 *  - 'citas.propias'    → consulta y agenda sus citas; puede reprogramar o
 *                         cancelar sus citas pendientes/confirmadas antes de la hora.
 *
 * Una cita que el usuario no puede ver responde 404 (no revela que existe).
 */
class CitaPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->tienePermiso('citas.ver_todas')
            || $usuario->tienePermiso('citas.ver_asignadas')
            || $usuario->tienePermiso('citas.propias');
    }

    public function view(Usuario $usuario, Cita $cita): Response
    {
        return $this->puedeVer($usuario, $cita)
            ? Response::allow()
            : Response::denyAsNotFound('Cita no encontrada');
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->tienePermiso('citas.gestionar') || $usuario->tienePermiso('citas.propias');
    }

    public function update(Usuario $usuario, Cita $cita): Response
    {
        if ($usuario->tienePermiso('citas.gestionar')) {
            return Response::allow();
        }

        if (! $this->esPropia($usuario, $cita)) {
            return $this->puedeVer($usuario, $cita)
                ? Response::deny('No tienes permiso para modificar citas.')
                : Response::denyAsNotFound('Cita no encontrada');
        }

        return in_array($cita->estado, ['pendiente', 'confirmada'], true)
            && $this->antesDeLaHoraProgramada($cita)
            ? Response::allow()
            : Response::deny('Solo puedes reprogramar citas pendientes o confirmadas antes de la hora programada.');
    }

    public function cancelar(Usuario $usuario, Cita $cita): Response
    {
        if ($usuario->tienePermiso('citas.gestionar')) {
            return Response::allow();
        }

        if (! $this->esPropia($usuario, $cita)) {
            return $this->puedeVer($usuario, $cita)
                ? Response::deny('No tienes permiso para cancelar esta cita.')
                : Response::denyAsNotFound('Cita no encontrada');
        }

        if (! in_array($cita->estado, ['pendiente', 'confirmada'], true) || ! $this->antesDeLaHoraProgramada($cita)) {
            return Response::deny('Solo puedes cancelar citas pendientes o confirmadas antes de la hora programada.');
        }

        return $cita->pagosAprobados()->exists()
            ? Response::deny('Esta cita tiene un pago aprobado y no se puede cancelar desde la aplicación. Contacta al spa.')
            : Response::allow();
    }

    public function delete(Usuario $usuario, Cita $cita): Response
    {
        if ($usuario->tienePermiso('citas.eliminar')) {
            return Response::allow();
        }

        return $this->puedeVer($usuario, $cita)
            ? Response::deny('No tienes permiso para eliminar citas.')
            : Response::denyAsNotFound('Cita no encontrada');
    }

    /**
     * Estado con el que se registra una cita nueva.
     */
    public function crearConEstado(Usuario $usuario, string $estado): Response
    {
        if ($usuario->tienePermiso('citas.gestionar') || $estado === 'pendiente') {
            return Response::allow();
        }

        return Response::deny('Las citas nuevas se registran como pendientes.');
    }

    /**
     * Cambio de estado de una cita existente.
     */
    public function cambiarEstado(Usuario $usuario, Cita $cita, string $estado): Response
    {
        if ($usuario->tienePermiso('citas.gestionar')) {
            return Response::allow();
        }

        if ($usuario->tienePermiso('citas.estado_servicio')
            && $this->esAsignadaAlEmpleado($usuario, $cita)
            && $this->transicionServicioPermitida($cita, $estado)) {
            return Response::allow();
        }

        if ($this->esPropia($usuario, $cita) && $estado === 'cancelada') {
            return $this->cancelar($usuario, $cita);
        }

        return Response::deny('No tienes permiso para asignar ese estado a la cita.');
    }

    public function cambiarEstadoServicio(Usuario $usuario, Cita $cita, string $estado): Response
    {
        return $usuario->tienePermiso('citas.estado_servicio')
            && $this->esAsignadaAlEmpleado($usuario, $cita)
            && $this->transicionServicioPermitida($cita, $estado)
                ? Response::allow()
                : Response::deny('No puedes cambiar el estado de esta cita.');
    }

    public function calificar(Usuario $usuario, Cita $cita): Response
    {
        if (! $usuario->tienePermiso('citas.calificar') || ! $this->esPropia($usuario, $cita)) {
            return Response::denyAsNotFound('Cita no encontrada');
        }

        if ($cita->estado !== 'completada') {
            return Response::deny('Solo puedes calificar citas completadas.');
        }

        return $cita->calificacion()->exists()
            ? Response::deny('Esta cita ya fue calificada.')
            : Response::allow();
    }

    /**
     * Cambio del cliente propietario de la cita.
     */
    public function reasignar(Usuario $usuario, Cita $cita): Response
    {
        return $usuario->tienePermiso('citas.gestionar')
            ? Response::allow()
            : Response::deny('No puedes reasignar la cita a otro cliente.');
    }

    private function puedeVer(Usuario $usuario, Cita $cita): bool
    {
        return $usuario->tienePermiso('citas.ver_todas')
            || $this->esAsignadaAlEmpleado($usuario, $cita)
            || $this->esPropia($usuario, $cita);
    }

    private function esAsignadaAlEmpleado(Usuario $usuario, Cita $cita): bool
    {
        $empleadoId = $usuario->empleado?->empleado_id;

        return $usuario->tienePermiso('citas.ver_asignadas')
            && $empleadoId !== null
            && (int) $cita->empleado_id === (int) $empleadoId
            && in_array($cita->estado, Cita::ESTADOS_VISIBLES_EMPLEADO, true);
    }

    private function transicionServicioPermitida(Cita $cita, string $estado): bool
    {
        $iniciarServicio = $cita->estado === 'confirmada'
            && $estado === 'en_proceso'
            && $cita->fecha?->isToday()
            && substr((string) $cita->hora, 0, 5) <= now()->format('H:i');

        return $iniciarServicio
            || ($cita->estado === 'en_proceso' && $estado === 'completada');
    }

    private function esPropia(Usuario $usuario, Cita $cita): bool
    {
        if (! $usuario->tienePermiso('citas.propias')) {
            return false;
        }

        $clienteId = $usuario->cliente?->cliente_id;

        return $clienteId !== null && (int) $cita->cliente_id === (int) $clienteId;
    }

    private function antesDeLaHoraProgramada(Cita $cita): bool
    {
        if (! $cita->fecha || ! $cita->hora) {
            return false;
        }

        return Carbon::parse($cita->fecha->toDateString().' '.substr((string) $cita->hora, 0, 8))
            ->isAfter(now());
    }
}
