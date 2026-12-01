<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\Empleado;
use App\Models\SolicitudCambio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SolicitudCambioWebController extends Controller
{
    private const TIPOS_CON_FECHA = [
        'cambio_turno',
        'intercambio_turno',
        'permiso_ausencia',
        'bloqueo_disponibilidad',
    ];

    public function index(Request $request)
    {
        $esAdministrador = $request->user()->tienePermiso('sistema.administrar');

        $solicitudes = SolicitudCambio::query()
            ->with(['empleado', 'empleadoObjetivo', 'cita.servicio', 'revisor'])
            ->when(! $esAdministrador, fn ($query) => $query->where('empleado_id', $this->empleadoDe($request)->empleado_id))
            ->orderByRaw("CASE WHEN estado = 'pendiente' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('change-requests.index', [
            'solicitudes' => $solicitudes,
            'esAdministrador' => $esAdministrador,
        ]);
    }

    public function create(Request $request)
    {
        $empleado = $this->empleadoDe($request);
        $empleados = Empleado::query()
            ->where('disponibilidad', true)
            ->where('empleado_id', '!=', $empleado->empleado_id)
            ->orderBy('nombre')
            ->get();
        $citas = Cita::query()
            ->with(['cliente.usuario', 'servicio'])
            ->where('empleado_id', $empleado->empleado_id)
            ->where('estado', '!=', 'cancelada')
            ->orderBy('fecha')
            ->orderBy('hora')
            ->get();

        return view('change-requests.create', [
            'tipos' => SolicitudCambio::TIPOS,
            'empleados' => $empleados,
            'citas' => $citas,
        ]);
    }

    public function store(Request $request)
    {
        $empleado = $this->empleadoDe($request);
        $tipo = (string) $request->input('tipo');
        $requiereFecha = in_array($tipo, self::TIPOS_CON_FECHA, true);

        $datos = $request->validate([
            'tipo' => ['required', Rule::in(array_keys(SolicitudCambio::TIPOS))],
            'fecha_inicio' => [
                Rule::requiredIf($requiereFecha),
                'nullable',
                'date',
                'after_or_equal:today',
            ],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'empleado_objetivo_id' => [
                Rule::requiredIf($tipo === 'intercambio_turno'),
                'nullable',
                'integer',
                Rule::notIn([$empleado->empleado_id]),
                Rule::exists('empleados', 'empleado_id')
                    ->where('disponibilidad', true)
                    ->whereNull('deleted_at'),
            ],
            'citas_id' => [
                Rule::requiredIf($tipo === 'correccion_cita_servicio'),
                'nullable',
                'integer',
                Rule::exists('citas', 'citas_id')->where(fn ($query) => $query->where('empleado_id', $empleado->empleado_id)),
            ],
            'motivo' => ['required', 'string', 'max:500'],
            'detalles' => ['nullable', 'string', 'max:2000'],
        ], [
            'empleado_objetivo_id.required' => 'Selecciona el empleado con quien solicitas intercambiar el turno.',
            'citas_id.required' => 'Selecciona la cita relacionada con la corrección.',
            'motivo.required' => 'Indica el motivo de la solicitud.',
        ]);

        if (! $requiereFecha) {
            $datos['fecha_inicio'] = null;
            $datos['fecha_fin'] = null;
        }
        if ($tipo !== 'intercambio_turno') {
            $datos['empleado_objetivo_id'] = null;
        }
        if ($tipo !== 'correccion_cita_servicio') {
            $datos['citas_id'] = null;
        }

        $empleado->solicitudesCambio()->create($datos);

        return redirect()->route('cambios.index')->with('success', 'Tu solicitud fue enviada al administrador.');
    }

    public function revisar(Request $request, int $id)
    {
        abort_unless($request->user()->tienePermiso('sistema.administrar'), 403);

        $datos = $request->validate([
            'estado' => ['required', Rule::in(['aprobada', 'rechazada'])],
            'respuesta_admin' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($id, $datos, $request): void {
            $solicitud = SolicitudCambio::query()->lockForUpdate()->findOrFail($id);
            if ($solicitud->estado !== 'pendiente') {
                throw ValidationException::withMessages([
                    'estado' => 'Esta solicitud ya fue revisada.',
                ]);
            }

            $solicitud->update([
                'estado' => $datos['estado'],
                'respuesta_admin' => $datos['respuesta_admin'] ?? null,
                'revisado_por_usuario_id' => $request->user()->usuario_id,
                'revisado_at' => now(),
            ]);
        });

        return back()->with('success', 'La solicitud fue '.($datos['estado'] === 'aprobada' ? 'aprobada' : 'rechazada').'.');
    }

    private function empleadoDe(Request $request): Empleado
    {
        abort_unless($request->user()->tienePermiso('solicitudes.cambio.crear'), 403);

        return $request->user()->empleado ?? abort(404, 'No hay una ficha de personal vinculada a esta cuenta.');
    }
}
