<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Calificacion;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Pago;
use App\Models\Servicio;
use Illuminate\Http\Request;

class ClienteAreaWebController extends Controller
{
    public function historial(Request $request)
    {
        $cliente = $this->cliente($request);
        $citas = Cita::query()
            ->where('cliente_id', $cliente->cliente_id)
            ->where('estado', 'completada')
            ->with(['servicio', 'empleado', 'calificacion'])
            ->orderByDesc('fecha')
            ->orderByDesc('hora')
            ->paginate(10)
            ->withQueryString();

        $cantidadCompletadas = $cliente->citas()->where('estado', 'completada')->count();
        $gastoAprobado = Pago::query()
            ->where('estado', 'aprobado')
            ->whereHas('cita', fn ($query) => $query
                ->where('cliente_id', $cliente->cliente_id)
                ->where('estado', 'completada'))
            ->sum('monto');
        $calificacionPromedio = Calificacion::query()
            ->whereHas('cita', fn ($query) => $query->where('cliente_id', $cliente->cliente_id))
            ->avg('puntaje');

        return view('client.history', compact('citas', 'cantidadCompletadas', 'gastoAprobado', 'calificacionPromedio'));
    }

    public function favoritos(Request $request)
    {
        $cliente = $this->cliente($request);
        $serviciosFavoritos = $cliente->serviciosFavoritos()->with('servicio')->latest()->get();
        $empleadosFavoritos = $cliente->empleadosFavoritos()->with('empleado')->latest()->get();
        $serviciosDisponibles = Servicio::query()->where('activo', true)->orderBy('nombre')->get();
        $empleadosDisponibles = Empleado::query()
            ->whereIn('rol', ['estilista', 'Estetisista', 'manicurista'])
            ->where('disponibilidad', true)
            ->orderBy('nombre')
            ->get();

        return view('client.favorites', compact(
            'serviciosFavoritos',
            'empleadosFavoritos',
            'serviciosDisponibles',
            'empleadosDisponibles'
        ));
    }

    public function agregarServicioFavorito(Request $request, int $servicio)
    {
        $cliente = $this->cliente($request);
        $registro = Servicio::query()->where('activo', true)->findOrFail($servicio);
        $cliente->serviciosFavoritos()->firstOrCreate(['servicio_id' => $registro->servicio_id]);

        return back()->with('success', 'Servicio agregado a tus favoritos.');
    }

    public function quitarServicioFavorito(Request $request, int $servicio)
    {
        $cliente = $this->cliente($request);
        $cliente->serviciosFavoritos()->where('servicio_id', $servicio)->delete();

        return back()->with('success', 'Servicio quitado de tus favoritos.');
    }

    public function agregarEmpleadoFavorito(Request $request, int $empleado)
    {
        $cliente = $this->cliente($request);
        $registro = Empleado::query()
            ->whereIn('rol', ['estilista', 'Estetisista', 'manicurista'])
            ->findOrFail($empleado);
        $cliente->empleadosFavoritos()->firstOrCreate(['empleado_id' => $registro->empleado_id]);

        return back()->with('success', 'Profesional agregado a tus favoritos.');
    }

    public function quitarEmpleadoFavorito(Request $request, int $empleado)
    {
        $cliente = $this->cliente($request);
        $cliente->empleadosFavoritos()->where('empleado_id', $empleado)->delete();

        return back()->with('success', 'Profesional quitado de tus favoritos.');
    }

    public function vistaPrevia(Request $request)
    {
        $this->cliente($request);

        return view('client.preview');
    }

    private function cliente(Request $request): Cliente
    {
        abort_unless($request->user()->esCliente() && $request->user()->cliente, 403);

        return $request->user()->cliente;
    }
}
