<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Calificacion;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Pago;
use App\Models\Servicio;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class ReporteWebController extends Controller
{
    public function index()
    {
        Gate::authorize('administrar-sistema');

        $inicioMes = now()->startOfMonth();
        $finMes = now()->endOfMonth();
        $periodos = collect(range(5, 0))->map(function (int $mesesAtras): array {
            $inicio = now()->startOfMonth()->subMonths($mesesAtras);
            $fin = $inicio->copy()->endOfMonth();

            return [
                'etiqueta' => ucfirst($inicio->locale('es')->isoFormat('MMM YYYY')),
                'ingresos' => (float) Pago::query()
                    ->where('estado', 'aprobado')
                    ->whereBetween('fecha_hora', [$inicio, $fin])
                    ->sum('monto'),
                'citas' => Cita::query()
                    ->where('estado', 'completada')
                    ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
                    ->count(),
            ];
        });

        $citasCompletadasMes = Cita::query()
            ->where('estado', 'completada')
            ->whereBetween('fecha', [$inicioMes->toDateString(), $finMes->toDateString()])
            ->count();

        $serviciosPopulares = Servicio::query()
            ->whereHas('citas', fn ($query) => $query
                ->where('estado', 'completada')
                ->whereBetween('fecha', [$inicioMes->toDateString(), $finMes->toDateString()]))
            ->withCount(['citas' => fn ($query) => $query
                ->where('estado', 'completada')
                ->whereBetween('fecha', [$inicioMes->toDateString(), $finMes->toDateString()])])
            ->orderByDesc('citas_count')
            ->orderBy('nombre')
            ->limit(5)
            ->get();

        $empleadosDestacados = Empleado::query()
            ->whereHas('citas', fn ($query) => $query
                ->where('estado', 'completada')
                ->whereBetween('fecha', [$inicioMes->toDateString(), $finMes->toDateString()]))
            ->withCount(['citas' => fn ($query) => $query
                ->where('estado', 'completada')
                ->whereBetween('fecha', [$inicioMes->toDateString(), $finMes->toDateString()])])
            ->orderByDesc('citas_count')
            ->orderBy('nombre')
            ->limit(5)
            ->get();

        $clientesRecurrentes = Cita::query()
            ->where('estado', 'completada')
            ->select('cliente_id')
            ->groupBy('cliente_id')
            ->havingRaw('COUNT(*) >= ?', [2])
            ->get()
            ->count();

        return view('reports.index', [
            'periodos' => $periodos,
            'maximoIngresos' => max(1, $periodos->max('ingresos')),
            'maximoCitas' => max(1, $periodos->max('citas')),
            'ingresosMes' => (float) Pago::query()
                ->where('estado', 'aprobado')
                ->whereBetween('fecha_hora', [$inicioMes, $finMes])
                ->sum('monto'),
            'citasCompletadasMes' => $citasCompletadasMes,
            'clientesNuevosMes' => Cliente::query()
                ->whereBetween('created_at', [$inicioMes, $finMes])
                ->count(),
            'clientesRecurrentes' => $clientesRecurrentes,
            'calificacionPromedio' => Calificacion::query()
                ->whereHas('cita', fn ($query) => $query
                    ->whereBetween('fecha', [$inicioMes->toDateString(), $finMes->toDateString()]))
                ->avg('puntaje'),
            'serviciosPopulares' => $serviciosPopulares,
            'empleadosDestacados' => $empleadosDestacados,
            'mesActual' => ucfirst(Carbon::now()->locale('es')->isoFormat('MMMM YYYY')),
        ]);
    }
}
