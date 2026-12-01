<?php

namespace Tests\Feature;

use App\Models\Calificacion;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Pago;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CalificacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_cliente_califica_una_sola_vez_una_cita_completada(): void
    {
        $clienteUsuario = $this->crearUsuario('Cliente', 'cliente.califica@ashaspa.com');
        $cliente = Cliente::create(['usuario_id' => $clienteUsuario->usuario_id]);
        $empleado = $this->crearEmpleado('estilista@ashaspa.com', 'estilista');
        $servicio = $this->crearServicio();
        $cita = $this->crearCita($cliente, $empleado, $servicio, 3001, 'completada');
        $citaPendiente = $this->crearCita($cliente, $empleado, $servicio, 3002, 'pendiente');

        $this->actingAs($clienteUsuario)
            ->get('/citas')
            ->assertOk()
            ->assertSee('Calificar servicio');

        $this->post("/citas/{$cita->citas_id}/calificar", [
            'puntaje' => 5,
            'comentario' => 'Excelente atención.',
        ])->assertRedirect();

        $this->assertDatabaseHas('calificaciones', [
            'citas_id' => $cita->citas_id,
            'puntaje' => 5,
            'comentario' => 'Excelente atención.',
        ]);
        $this->get('/citas')->assertOk()->assertSee('Calificada: 5/5');
        $this->post("/citas/{$cita->citas_id}/calificar", ['puntaje' => 4])->assertForbidden();
        $this->post("/citas/{$citaPendiente->citas_id}/calificar", ['puntaje' => 4])->assertForbidden();
    }

    public function test_dashboard_calcula_promedio_e_ingresos_con_datos_reales(): void
    {
        $profesional = $this->crearUsuario('Estilista', 'estilista@ashaspa.com');
        $empleado = $this->crearEmpleado($profesional->email, 'estilista');
        $clienteUsuario = $this->crearUsuario('Cliente', 'cliente.pago@ashaspa.com');
        $cliente = Cliente::create(['usuario_id' => $clienteUsuario->usuario_id]);
        $servicio = $this->crearServicio();
        $cita = $this->crearCita($cliente, $empleado, $servicio, 3003, 'completada');
        Calificacion::create(['citas_id' => $cita->citas_id, 'puntaje' => 4]);
        Pago::create([
            'monto' => 55000,
            'metodo' => 'efectivo',
            'fecha_hora' => now(),
            'estado' => 'aprobado',
            'codigo_cita' => $cita->codigo_cita,
        ]);
        Pago::create([
            'monto' => 99000,
            'metodo' => 'tarjeta',
            'fecha_hora' => now(),
            'estado' => 'pendiente',
            'codigo_cita' => $cita->codigo_cita,
        ]);

        $this->actingAs($profesional)
            ->get('/')
            ->assertOk()
            ->assertSee('Calificación')
            ->assertSee('4.0')
            ->assertSee('Ingresos aprobados este mes')
            ->assertSee('$ 55.000');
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

    private function crearEmpleado(string $email, string $rol): Empleado
    {
        return Empleado::create([
            'nombre' => 'Profesional',
            'apellido' => 'Prueba',
            'documento' => 'EMP-'.substr(sha1($email), 0, 12),
            'correo' => $email,
            'telefono' => '3000000001',
            'rol' => $rol,
            'salario' => 1700000,
            'fecha_contratacion' => now()->toDateString(),
            'disponibilidad' => true,
        ]);
    }

    private function crearServicio(): Servicio
    {
        return Servicio::create([
            'nombre' => 'Servicio de prueba',
            'duracion_min' => 60,
            'precio' => 55000,
            'activo' => true,
        ]);
    }

    private function crearCita(Cliente $cliente, Empleado $empleado, Servicio $servicio, int $codigo, string $estado): Cita
    {
        return Cita::create([
            'codigo_cita' => $codigo,
            'fecha' => now()->toDateString(),
            'hora' => now()->subMinute()->format('H:i:s'),
            'estado' => $estado,
            'cliente_id' => $cliente->cliente_id,
            'empleado_id' => $empleado->empleado_id,
            'servicio_id' => $servicio->servicio_id,
        ]);
    }
}
