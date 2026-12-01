<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerfilEmpleadoTest extends TestCase
{
    use RefreshDatabase;

    public function test_profesional_edita_sus_datos_de_contacto_sin_cambiar_datos_laborales(): void
    {
        $usuario = $this->crearUsuario('Estilista', 'sofia@ashaspa.com');
        $empleado = Empleado::create([
            'nombre' => 'Sofía',
            'apellido' => 'López',
            'documento' => 'EMP-PERFIL-01',
            'correo' => $usuario->email,
            'telefono' => '3000000001',
            'rol' => 'estilista',
            'salario' => 1900000,
            'fecha_contratacion' => '2025-01-15',
            'disponibilidad' => true,
        ]);

        $this->actingAs($usuario)->get('/perfil')->assertOk()->assertSee('Mi perfil');

        $this->put('/perfil', [
            'nombre' => 'Sofia',
            'apellido' => 'Lopez',
            'email' => 'sofia.actualizada@ashaspa.com',
            'telefono' => '3010000000',
        ])->assertRedirect('/perfil');

        $this->assertDatabaseHas('usuarios', [
            'usuario_id' => $usuario->usuario_id,
            'nombre' => 'Sofia',
            'email' => 'sofia.actualizada@ashaspa.com',
            'telefono' => '3010000000',
        ]);
        $this->assertDatabaseHas('empleados', [
            'empleado_id' => $empleado->empleado_id,
            'nombre' => 'Sofia',
            'correo' => 'sofia.actualizada@ashaspa.com',
            'telefono' => '3010000000',
            'rol' => 'estilista',
            'salario' => 1900000,
        ]);

        $this->get('/perfil')->assertOk()->assertSee('sofia.actualizada@ashaspa.com');
    }

    public function test_todos_los_roles_pueden_subir_y_ver_su_foto_de_perfil(): void
    {
        Storage::fake('public');

        $contenidoPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGP4z8DwHwAFAAH/iZk9HQAAAABJRU5ErkJggg==');

        foreach (['Cliente', 'Recepcionista', 'Estilista', 'Esteticista', 'Manicurista', 'Administrador'] as $indice => $rol) {
            $usuario = $this->crearUsuario($rol, strtolower($rol).$indice.'@ashaspa.com');

            $this->actingAs($usuario)
                ->get('/perfil')
                ->assertOk()
                ->assertSee('Foto de perfil');

            $this->put('/perfil/foto', [
                'avatar' => UploadedFile::fake()->createWithContent("perfil-{$indice}.png", $contenidoPng),
            ])->assertRedirect('/perfil');

            $ruta = $usuario->fresh()->avatar_path;
            $this->assertNotNull($ruta);
            Storage::disk('public')->assertExists($ruta);
            $this->get('/perfil/foto')->assertOk();
            $this->get('/')->assertOk()->assertSee('/perfil/foto');
        }
    }

    public function test_rechaza_archivos_que_no_son_fotos_validas(): void
    {
        Storage::fake('public');
        $usuario = $this->crearUsuario('Cliente', 'cliente@ashaspa.com');

        $this->actingAs($usuario)
            ->from('/perfil')
            ->put('/perfil/foto', [
                'avatar' => UploadedFile::fake()->create('foto.svg', 10, 'image/svg+xml'),
            ])
            ->assertRedirect('/perfil')
            ->assertSessionHasErrors('avatar');

        $this->assertNull($usuario->fresh()->avatar_path);
    }

    private function crearUsuario(string $rolNombre, string $email): Usuario
    {
        $rol = Rol::firstOrCreate(
            ['nombre' => $rolNombre],
            ['descripcion' => $rolNombre, 'estado' => true]
        );

        return Usuario::create([
            'rol_id' => $rol->rol_id,
            'nombre' => 'Nombre',
            'apellido' => 'Prueba',
            'documento' => 'USR-'.substr(sha1($email), 0, 12),
            'email' => $email,
            'password' => Hash::make('Prueba2026!'),
            'estado' => true,
        ]);
    }
}
