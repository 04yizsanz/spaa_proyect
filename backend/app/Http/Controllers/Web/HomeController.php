<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Calificacion;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Promocion;
use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Página de inicio. Muestra solo la información que el usuario puede ver:
 *  - Cliente: sus próximas citas y accesos rápidos.
 *  - Personal: la agenda del día y los indicadores que su rol permite.
 */
class HomeController extends Controller
{
    public function index(Request $request)
    {
        $usuario = $request->user();
        $hoy = now()->toDateString();

        if ($usuario->esCliente()) {
            $proximas = Cita::visiblePara($usuario)
                ->with(['servicio', 'empleado', 'pagosAprobados'])
                ->whereDate('fecha', '>=', $hoy)
                ->whereIn('estado', ['pendiente', 'confirmada'])
                ->orderBy('fecha')->orderBy('hora')
                ->limit(5)->get();

            $servicios = Servicio::where('activo', true)
                ->withCount(['citas' => fn ($query) => $query->where('estado', 'completada')])
                ->orderByDesc('citas_count')
                ->orderBy('nombre')
                ->limit(3)
                ->get();
            $promocionesVigentes = Promocion::vigentes()->get();
            $servicios->each(function (Servicio $servicio) use ($promocionesVigentes): void {
                $servicio->setAttribute('promocion_vigente', $promocionesVigentes
                    ->filter(fn (Promocion $promocion) => $promocion->servicio_id === null
                        || (int) $promocion->servicio_id === (int) $servicio->servicio_id)
                    ->sortByDesc('porcentaje_descuento')
                    ->first());
            });
            $promociones = Promocion::vigentes()->with('servicio')->orderByDesc('porcentaje_descuento')->limit(3)->get();
            $serviciosCompletados = $usuario->cliente?->citas()->where('estado', 'completada')->count() ?? 0;
            $cantidadFavoritos = ($usuario->cliente?->serviciosFavoritos()->count() ?? 0)
                + ($usuario->cliente?->empleadosFavoritos()->count() ?? 0);

            return view('home', [
                'esCliente' => true,
                'proximas' => $proximas,
                'servicios' => $servicios,
                'promociones' => $promociones,
                'serviciosCompletados' => $serviciosCompletados,
                'cantidadFavoritos' => $cantidadFavoritos,
            ]);
        }

        $esEmpleadoAgenda = $usuario->esEmpleadoAgenda();

        if ($esEmpleadoAgenda) {
            $empleado = $usuario->empleado;
            $citasBase = Cita::visiblePara($usuario);
            $citasHoy = (clone $citasBase)
                ->with(['cliente.usuario', 'servicio', 'empleado'])
                ->whereDate('fecha', $hoy)
                ->whereNotIn('estado', ['cancelada', 'rechazada'])
                ->orderBy('hora')
                ->get();
            $proximasCitas = (clone $citasBase)
                ->with(['cliente.usuario', 'servicio'])
                ->whereDate('fecha', '>', $hoy)
                ->whereNotIn('estado', ['cancelada', 'rechazada'])
                ->orderBy('fecha')
                ->orderBy('hora')
                ->limit(5)
                ->get();

            $inicioSemana = now()->startOfWeek(Carbon::MONDAY)->startOfDay();
            $finSemana = $inicioSemana->copy()->addDays(6)->endOfDay();
            $completadasPorDia = (clone $citasBase)
                ->whereBetween('fecha', [$inicioSemana->toDateString(), $finSemana->toDateString()])
                ->where('estado', 'completada')
                ->selectRaw('fecha, COUNT(*) AS cantidad')
                ->groupBy('fecha')
                ->pluck('cantidad', 'fecha');

            $rendimientoSemana = collect(range(0, 6))->map(function (int $dia) use ($inicioSemana, $completadasPorDia): array {
                $fecha = $inicioSemana->copy()->addDays($dia);

                return [
                    'etiqueta' => ucfirst($fecha->locale('es')->isoFormat('dd')),
                    'cantidad' => (int) $completadasPorDia->get($fecha->toDateString(), 0),
                ];
            });

            $calificacionPromedio = $empleado
                ? Calificacion::query()
                    ->whereHas('cita', fn ($query) => $query->where('empleado_id', $empleado->empleado_id))
                    ->avg('puntaje')
                : null;
            $ingresosMes = $empleado
                ? Pago::query()
                    ->where('estado', 'aprobado')
                    ->whereBetween('fecha_hora', [now()->startOfMonth(), now()->endOfMonth()])
                    ->whereHas('cita', fn ($query) => $query
                        ->where('empleado_id', $empleado->empleado_id)
                        ->where('estado', 'completada'))
                    ->sum('monto')
                : 0;

            $indicadores = [
                ['etiqueta' => 'Citas hoy', 'valor' => $citasHoy->count()],
                ['etiqueta' => 'Completadas', 'valor' => $citasHoy->where('estado', 'completada')->count()],
                ['etiqueta' => 'Pendientes', 'valor' => $citasHoy->whereIn('estado', ['pendiente', 'confirmada', 'en_proceso'])->count()],
                ['etiqueta' => 'Calificación', 'valor' => $calificacionPromedio === null ? '—' : number_format((float) $calificacionPromedio, 1)],
            ];

            return view('home', [
                'esCliente' => false,
                'esEmpleadoAgenda' => true,
                'empleado' => $empleado,
                'citasHoy' => $citasHoy,
                'proximasCitas' => $proximasCitas,
                'indicadores' => $indicadores,
                'rendimientoSemana' => $rendimientoSemana,
                'totalSemana' => $rendimientoSemana->sum('cantidad'),
                'maximoRendimiento' => max(1, $rendimientoSemana->max('cantidad')),
                'calificacionPromedio' => $calificacionPromedio,
                'ingresosMes' => $ingresosMes,
            ]);
        }

        if ($usuario->tienePermiso('sistema.administrar')) {
            $inicioSemana = now()->startOfWeek(Carbon::MONDAY)->startOfDay();
            $finSemana = $inicioSemana->copy()->addDays(6)->endOfDay();
            $citasPorDia = Cita::query()
                ->whereBetween('fecha', [$inicioSemana->toDateString(), $finSemana->toDateString()])
                ->whereNotIn('estado', ['cancelada', 'rechazada'])
                ->selectRaw('fecha, COUNT(*) AS cantidad')
                ->groupBy('fecha')
                ->pluck('cantidad', 'fecha');

            $citasSemana = collect(range(0, 6))->map(function (int $dia) use ($inicioSemana, $citasPorDia): array {
                $fecha = $inicioSemana->copy()->addDays($dia);

                return [
                    'etiqueta' => ucfirst($fecha->locale('es')->isoFormat('dd')),
                    'fecha' => $fecha->toDateString(),
                    'cantidad' => (int) $citasPorDia->get($fecha->toDateString(), 0),
                ];
            });

            $inicioMesActual = now()->startOfMonth();
            $mesesIngreso = collect(range(5, 0))->map(function (int $mesesAtras) use ($inicioMesActual): array {
                $inicio = $inicioMesActual->copy()->subMonths($mesesAtras);
                $fin = $inicio->copy()->endOfMonth();

                return [
                    'inicio' => $inicio,
                    'fin' => $fin,
                    'etiqueta' => ucfirst($inicio->locale('es')->isoFormat('MMM')),
                ];
            });
            $sumasIngreso = [];
            $bindingsIngreso = [];
            foreach ($mesesIngreso as $indice => $periodo) {
                $sumasIngreso[] = "COALESCE(SUM(CASE WHEN fecha_hora BETWEEN ? AND ? THEN monto ELSE 0 END), 0) AS periodo_{$indice}";
                $bindingsIngreso[] = $periodo['inicio'];
                $bindingsIngreso[] = $periodo['fin'];
            }
            $ingresosPorMes = Pago::query()
                ->where('estado', 'aprobado')
                ->whereBetween('fecha_hora', [$mesesIngreso->first()['inicio'], $mesesIngreso->last()['fin']])
                ->selectRaw(implode(', ', $sumasIngreso), $bindingsIngreso)
                ->first();
            $periodosIngreso = $mesesIngreso->map(function (array $periodo, int $indice) use ($ingresosPorMes): array {
                return [
                    'etiqueta' => $periodo['etiqueta'],
                    'monto' => (float) $ingresosPorMes->{'periodo_'.$indice},
                ];
            });

            $citasHoy = Cita::query()
                ->with(['cliente.usuario', 'servicio', 'empleado'])
                ->whereDate('fecha', $hoy)
                ->whereNotIn('estado', ['cancelada', 'rechazada'])
                ->orderBy('hora')
                ->limit(6)
                ->get();

            $serviciosPopulares = Servicio::query()
                ->whereHas('citas', fn ($query) => $query->where('estado', 'completada'))
                ->withCount(['citas' => fn ($query) => $query->where('estado', 'completada')])
                ->orderByDesc('citas_count')
                ->orderBy('nombre')
                ->limit(5)
                ->get();

            return view('home', [
                'esCliente' => false,
                'esEmpleadoAgenda' => false,
                'esAdministrador' => true,
                'citasHoy' => $citasHoy,
                'totalCitasHoy' => Cita::query()->whereDate('fecha', $hoy)->whereNotIn('estado', ['cancelada', 'rechazada'])->count(),
                'clientesActivos' => Cliente::query()
                    ->whereHas('usuario', fn ($query) => $query->where('estado', true))
                    ->count(),
                'ingresosMes' => (float) $ingresosPorMes->periodo_5,
                'pagosPendientes' => Pago::query()->where('estado', 'pendiente')->count(),
                'productosStockBajo' => Producto::query()
                    ->where('cantidad', '<=', ProductoWebController::STOCK_MINIMO)
                    ->count(),
                'calificacionPromedio' => Calificacion::query()->avg('puntaje'),
                'citasSemana' => $citasSemana,
                'maximoCitasSemana' => max(1, $citasSemana->max('cantidad')),
                'periodosIngreso' => $periodosIngreso,
                'maximoIngreso' => max(1, $periodosIngreso->max('monto')),
                'serviciosPopulares' => $serviciosPopulares,
                'empleadosActivos' => Empleado::query()->where('disponibilidad', true)->count(),
            ]);
        }

        $citasHoy = Cita::visiblePara($usuario)
            ->with(['cliente.usuario', 'servicio', 'empleado'])
            ->whereDate('fecha', $hoy)
            ->orderBy('hora')
            ->get();

        // Cada indicador se calcula solo si el rol tiene permiso para verlo.
        $indicadores = [
            ['etiqueta' => 'Citas hoy', 'valor' => $citasHoy->whereNotIn('estado', ['cancelada', 'rechazada'])->count(), 'ruta' => route('citas.index', ['fecha' => $hoy])],
        ];

        if ($usuario->can('viewAny', Cliente::class)) {
            $indicadores[] = ['etiqueta' => 'Clientes', 'valor' => Cliente::count(), 'ruta' => route('clientes.index')];
        }
        if ($usuario->tienePermiso('pagos.ver_todos')) {
            $indicadores[] = ['etiqueta' => 'Pagos por revisar', 'valor' => Pago::where('estado', 'pendiente')->count(), 'ruta' => route('pagos.index', ['estado' => 'pendiente'])];
        }
        if ($usuario->can('viewAny', Producto::class)) {
            $indicadores[] = ['etiqueta' => 'Productos con stock bajo', 'valor' => Producto::where('cantidad', '<=', ProductoWebController::STOCK_MINIMO)->count(), 'ruta' => route('productos.index')];
        }

        return view('home', [
            'esCliente' => false,
            'esEmpleadoAgenda' => false,
            'citasHoy' => $citasHoy,
            'indicadores' => $indicadores,
        ]);
    }
}
