<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\Rol;
use App\Models\SolicitudCambio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SolicitudCambioTest extends TestCase
{
    use RefreshDatabase;

    public function test_profesional_envia_solicitud_y_administrador_la_revisa_sin_aplicar_cambios(): void
    {
        $profesional = $this->crearUsuario('Estilista', 'estilista@ashaspa.com');
        $empleado = $this->crearEmpleado($profesional, 'estilista');
        $administrador = $this->crearUsuario('Administrador', 'admin@ashaspa.com');

        $this->actingAs($profesional)
            ->get('/solicitudes-cambio/nueva')
            ->assertOk()
            ->assertSee('Solicitar cambio');

        $this->post('/solicitudes-cambio', [
            'tipo' => 'cambio_turno',
            'fecha_inicio' => now()->addDay()->toDateString(),
            'fecha_fin' => now()->addDay()->toDateString(),
            'motivo' => 'Necesito cambiar mi horario.',
            'detalles' => 'Tengo un compromiso personal.',
        ])->assertRedirect('/solicitudes-cambio');

        $this->assertDatabaseHas('solicitudes_cambio', [
            'empleado_id' => $empleado->empleado_id,
            'tipo' => 'cambio_turno',
            'estado' => 'pendiente',
            'motivo' => 'Necesito cambiar mi horario.',
        ]);
        $solicitudId = (int) SolicitudCambio::query()->value('solicitud_id');

        $this->actingAs($administrador)
            ->get('/solicitudes-cambio')
            ->assertOk()
            ->assertSee('Necesito cambiar mi horario.')
            ->assertSee('Aprobar');
        $this->patch("/solicitudes-cambio/{$solicitudId}/revisar", [
            'estado' => 'aprobada',
            'respuesta_admin' => 'Aprobada; coordina el cambio con recepción.',
        ])
            ->assertRedirect();

        $this->assertDatabaseHas('solicitudes_cambio', [
            'solicitud_id' => $solicitudId,
            'estado' => 'aprobada',
            'revisado_por_usuario_id' => $administrador->usuario_id,
            'respuesta_admin' => 'Aprobada; coordina el cambio con recepción.',
        ]);
        $this->assertDatabaseHas('empleados', [
            'empleado_id' => $empleado->empleado_id,
            'disponibilidad' => true,
        ]);

        $this->actingAs($profesional)
            ->get('/solicitudes-cambio')
            ->assertOk()
            ->assertSee('Aprobada')
            ->assertSee('Aprobada; coordina el cambio con recepción.');
    }

    public function test_solicitud_de_intercambio_requiere_otro_empleado_disponible(): void
    {
        $profesional = $this->crearUsuario('Manicurista', 'manicurista@ashaspa.com');
        $empleado = $this->crearEmpleado($profesional, 'manicurista');
        $otroUsuario = $this->crearUsuario('Estilista', 'estilista@ashaspa.com');
        $otroEmpleado = $this->crearEmpleado($otroUsuario, 'estilista');

        $this->actingAs($profesional)
            ->from('/solicitudes-cambio/nueva')
            ->post('/solicitudes-cambio', [
                'tipo' => 'intercambio_turno',
                'fecha_inicio' => now()->addDay()->toDateString(),
                'motivo' => 'Solicito intercambio.',
            ])
            ->assertSessionHasErrors('empleado_objetivo_id');

        $this->post('/solicitudes-cambio', [
            'tipo' => 'intercambio_turno',
            'fecha_inicio' => now()->addDay()->toDateString(),
            'empleado_objetivo_id' => $otroEmpleado->empleado_id,
            'motivo' => 'Solicito intercambio.',
        ])->assertRedirect('/solicitudes-cambio');
    }

    private function crearUsuario(string $rolNombre, string $email): Usuario
    {
        $rol = Rol::firstOrCreate(
            ['nombre' => $rolNombre],
            ['descripcion' => $rolNombre, 'estado' => true]
        );

        return Usuario::create([
            'rol_id' => $rol->rol_id,
            'nombre' => $rolNombre,
            'apellido' => 'Prueba',
            'documento' => 'USR-'.substr(sha1($email), 0, 12),
            'email' => $email,
            'password' => Hash::make('Prueba2026!'),
            'estado' => true,
        ]);
    }

    private function crearEmpleado(Usuario $usuario, string $rol): Empleado
    {
        return Empleado::create([
            'nombre' => $usuario->nombre,
            'apellido' => $usuario->apellido,
            'documento' => 'EMP-'.substr(sha1($usuario->email), 0, 12),
            'correo' => $usuario->email,
            'telefono' => '3000000001',
            'rol' => $rol,
            'salario' => 1700000,
            'fecha_contratacion' => now()->toDateString(),
            'disponibilidad' => true,
        ]);
    }
}
