<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Promocion;
use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PromocionWebController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->esCliente(), 403);

        $promociones = Promocion::vigentes()
            ->with('servicio')
            ->orderByDesc('porcentaje_descuento')
            ->paginate(12);

        return view('promotions.index', compact('promociones'));
    }

    public function administrar()
    {
        $this->autorizarAdministrador();
        $promociones = Promocion::with('servicio')->orderByDesc('fecha_inicio')->paginate(15);

        return view('promotions.manage', compact('promociones'));
    }

    public function create()
    {
        $this->autorizarAdministrador();

        return view('promotions.form', [
            'promocion' => new Promocion(['activo' => true, 'porcentaje_descuento' => 10]),
            'servicios' => $this->serviciosDisponibles(),
        ]);
    }

    public function store(Request $request)
    {
        $this->autorizarAdministrador();
        $promocion = Promocion::create($this->validar($request));

        return redirect()->route('promociones.manage')->with('success', "Promoción {$promocion->titulo} creada.");
    }

    public function edit(int $promocion)
    {
        $this->autorizarAdministrador();
        $registro = Promocion::query()->findOrFail($promocion);

        return view('promotions.form', [
            'promocion' => $registro,
            'servicios' => $this->serviciosDisponibles($registro->servicio_id),
        ]);
    }

    public function update(Request $request, int $promocion)
    {
        $this->autorizarAdministrador();
        $registro = Promocion::query()->findOrFail($promocion);
        $registro->update($this->validar($request));

        return redirect()->route('promociones.manage')->with('success', 'Promoción actualizada.');
    }

    public function destroy(int $promocion)
    {
        $this->autorizarAdministrador();
        $registro = Promocion::query()->findOrFail($promocion);
        $registro->update(['activo' => false]);

        return redirect()->route('promociones.manage')->with('success', 'Promoción desactivada; el histórico de facturación se conserva.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'titulo' => ['required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'servicio_id' => ['nullable', 'integer', 'exists:servicios,servicio_id'],
            'porcentaje_descuento' => ['required', 'integer', 'between:1,90'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'activo' => ['nullable', 'boolean'],
        ]) + ['activo' => $request->boolean('activo')];
    }

    private function autorizarAdministrador(): void
    {
        Gate::authorize('administrar-sistema');
    }

    private function serviciosDisponibles(?int $servicioSeleccionado = null)
    {
        return Servicio::withTrashed()
            ->where(function ($query) use ($servicioSeleccionado) {
                $query->where(fn ($activo) => $activo->where('activo', true)->whereNull('deleted_at'))
                    ->when($servicioSeleccionado !== null, fn ($query) => $query->orWhere('servicio_id', $servicioSeleccionado));
            })
            ->orderBy('nombre')
            ->get();
    }
}
