<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Empleado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;

class PerfilEmpleadoWebController extends Controller
{
    public function edit(Request $request)
    {
        $usuario = $request->user();
        $empleado = $usuario->tienePermiso('citas.ver_asignadas')
            ? $usuario->empleado
            : null;

        return view('profile.edit', [
            'usuario' => $usuario,
            'empleado' => $empleado,
        ]);
    }

    public function foto(Request $request)
    {
        $ruta = $request->user()->avatar_path;
        $directorioPropio = 'avatars/'.$request->user()->usuario_id.'/';

        abort_unless(
            $ruta && str_starts_with($ruta, $directorioPropio) && Storage::disk('public')->exists($ruta),
            404
        );

        return Storage::disk('public')->response($ruta, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateFoto(Request $request)
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
        ]);

        $usuario = $request->user();
        $rutaAnterior = $usuario->avatar_path;
        $rutaNueva = $request->file('avatar')->store('avatars/'.$usuario->usuario_id, 'public');

        if ($rutaNueva === false) {
            throw new RuntimeException('No se pudo guardar la foto de perfil.');
        }

        $usuario->update(['avatar_path' => $rutaNueva]);

        if ($rutaAnterior && str_starts_with($rutaAnterior, 'avatars/'.$usuario->usuario_id.'/')) {
            Storage::disk('public')->delete($rutaAnterior);
        }

        return redirect()->route('perfil.edit')->with('success', 'Tu foto de perfil fue actualizada.');
    }

    public function update(Request $request)
    {
        $empleado = $this->empleadoDe($request);
        $usuario = $request->user();
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('usuarios', 'email')->ignore($usuario->usuario_id, 'usuario_id'),
                Rule::unique('empleados', 'correo')->whereNull('deleted_at')->ignore($empleado->empleado_id, 'empleado_id'),
            ],
            'telefono' => ['nullable', 'string', 'max:20'],
        ]);

        DB::transaction(function () use ($empleado, $usuario, $datos): void {
            $usuario->update($datos);
            $empleado->update([
                'nombre' => $datos['nombre'],
                'apellido' => $datos['apellido'],
                'correo' => $datos['email'],
                'telefono' => $datos['telefono'] ?? null,
            ]);
        });

        return redirect()->route('perfil.edit')->with('success', 'Tu perfil fue actualizado.');
    }

    private function empleadoDe(Request $request): Empleado
    {
        abort_unless($request->user()->tienePermiso('citas.ver_asignadas'), 403);

        return $request->user()->empleado ?? abort(404, 'No hay una ficha de personal vinculada a esta cuenta.');
    }
}
