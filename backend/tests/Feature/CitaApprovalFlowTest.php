<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Usuario;
use App\Notifications\CitaConfirmadaNotification;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CitaApprovalFlowTest extends TestCase
{
    use DatabaseMigrations;

    private Usuario $admin;

    private Usuario $cliente;

    private Cita $cita;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolSeeder::class);

        $this->admin = $this->crearUsuario('Administrador', 'admin-citas@prueba.com');
        $this->cliente = $this->crearUsuario('Cliente', 'cliente-citas@prueba.com');
        $cliente = Cliente::create(['usuario_id' => $this->cliente->usuario_id]);
        $empleado = Empleado::create([
            'nombre' => 'Ana',
            'apellido' => 'Profesional',
            'documento' => (string) random_int(10000000, 99999999),
            'rol' => 'estilista',
            'salario' => 1800000,
            'fecha_contratacion' => now()->toDateString(),
            'disponibilidad' => true,
        ]);
        $servicio = Servicio::create([
            'nombre' => 'Manicure',
            'duracion_min' => 45,
            'precio' => 30000,
            'activo' => true,
        ]);

        $this->cita = Cita::create([
            'codigo_cita' => ((int) Cita::query()->max('codigo_cita')) + 1,
            'fecha' => now()->addYears(5)->toDateString(),
            'hora' => '16:00:00',
            'estado' => 'pendiente',
            'cliente_id' => $cliente->cliente_id,
            'empleado_id' => $empleado->empleado_id,
            'servicio_id' => $servicio->servicio_id,
        ]);
    }

    public function test_confirmar_solicitud_envia_notificacion_al_cliente(): void
    {
        Notification::fake();

        $this->actingAs($this->admin)
            ->patch("/citas/{$this->cita->citas_id}/confirmar")
            ->assertRedirect()
            ->assertSessionHas('success', 'La cita fue confirmada.');

        $this->assertSame('confirmada', $this->cita->fresh()->estado);
        Notification::assertSentTo($this->cliente, CitaConfirmadaNotification::class);
    }

    private function crearUsuario(string $rol, string $email): Usuario
    {
        return Usuario::create([
            'rol_id' => Rol::where('nombre', $rol)->value('rol_id'),
            'nombre' => $rol,
            'apellido' => 'Prueba',
            'documento' => (string) random_int(10000000, 99999999),
            'email' => $email,
            'password' => 'Clave1234',
            'estado' => true,
        ]);
    }
}
