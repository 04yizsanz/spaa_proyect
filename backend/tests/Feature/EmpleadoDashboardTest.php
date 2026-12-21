<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmpleadoDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_roles_profesionales_ven_su_panel_y_no_el_inventario(): void
    {
        foreach ([
            ['Estilista', 'estilista@ashaspa.com', 'estilista'],
            ['Esteticista', 'esteticista@ashaspa.com', 'Estetisista'],
            ['Manicurista', 'manicurista@ashaspa.com', 'manicurista'],
        ] as [$rolNombre, $email, $rolEmpleado]) {
            $usuario = $this->crearUsuario($rolNombre, $email);
            $this->crearEmpleado($usuario, $rolEmpleado);

            $this->actingAs($usuario)
                ->get('/')
                ->assertOk()
                ->assertSee('Mi Agenda')
                ->assertSee('Rendimiento semanal')
                ->assertSee('Citas asignadas')
                ->assertSee('Consultar clientes')
                ->assertDontSee('Mi perfil')
                ->assertDontSee('Personal')
                ->assertDontSee('Inventario');

            $this->get('/productos')->assertForbidden();
        }
    }

    public function test_el_empleado_consulta_clientes_asignados_y_puede_iniciar_y_completar_sus_citas(): void
    {
        $manicurista = $this->crearUsuario('Manicurista', 'valentina@ashaspa.com');
        $empleado = $this->crearEmpleado($manicurista, 'manicurista');
        $otroEmpleado = Empleado::create([
            'nombre' => 'Otro',
            'apellido' => 'Empleado',
            'documento' => 'EMP-OTRO-1',
            'correo' => 'otro.empleado@ashaspa.com',
            'telefono' => '3000000002',
            'rol' => 'estilista',
            'salario' => 1800000,
            'fecha_contratacion' => now()->toDateString(),
            'disponibilidad' => true,
        ]);
        $clienteAsignado = $this->crearCliente('cliente.asignado@ashaspa.com', 'CLI-1001', 'Ana', 'Asignada');
        $clienteAjeno = $this->crearCliente('cliente.ajeno@ashaspa.com', 'CLI-1002', 'Eva', 'Ajena');
        $servicio = Servicio::create([
            'nombre' => 'Manicure',
            'duracion_min' => 60,
            'precio' => 55000,
            'activo' => true,
        ]);
        $citaAsignada = $this->crearCita($clienteAsignado, $empleado, $servicio, 1001);
        $citaAjena = $this->crearCita($clienteAjeno, $otroEmpleado, $servicio, 1002);

        $this->actingAs($manicurista)
            ->get('/')
            ->assertOk()
            ->assertSee('Ana Asignada')
            ->assertDontSee('Eva Ajena')
            ->assertSee('Iniciar servicio');

        $this->get('/citas')
            ->assertOk()
            ->assertSee('Citas asignadas')
            ->assertSee('Manicure')
            ->assertSee('Iniciar servicio')
            ->assertSee('Ver cliente')
            ->assertDontSee((string) $citaAjena->codigo_cita);

        $this->get('/clientes')
            ->assertOk()
            ->assertSee('Ana Asignada')
            ->assertDontSee('Eva Ajena')
            ->assertDontSee('cliente.asignado@ashaspa.com');
        $this->get("/clientes/{$clienteAsignado->cliente_id}")->assertOk();
        $this->get("/clientes/{$clienteAjeno->cliente_id}")->assertNotFound();

        $this->from('/')->patch("/citas/{$citaAsignada->citas_id}/iniciar-servicio")->assertRedirect('/');
        $this->assertDatabaseHas('citas', ['citas_id' => $citaAsignada->citas_id, 'estado' => 'en_proceso']);
        $this->get('/citas')->assertOk()->assertSee('Completar servicio');

        $this->from('/')->patch("/citas/{$citaAsignada->citas_id}/completar-servicio")->assertRedirect('/');
        $this->assertDatabaseHas('citas', ['citas_id' => $citaAsignada->citas_id, 'estado' => 'completada']);

        $this->patch("/citas/{$citaAjena->citas_id}/iniciar-servicio")->assertNotFound();
        $this->assertDatabaseHas('citas', ['citas_id' => $citaAjena->citas_id, 'estado' => 'confirmada']);
    }

    public function test_el_empleado_ve_sus_citas_futuras_en_el_panel(): void
    {
        $manicurista = $this->crearUsuario('Manicurista', 'valentina@ashaspa.com');
        $empleado = $this->crearEmpleado($manicurista, 'manicurista');
        $cliente = $this->crearCliente('cliente.futuro@ashaspa.com', 'CLI-FUTURO', 'Ana', 'Futura');
        $servicio = Servicio::create([
            'nombre' => 'Manicure futura',
            'duracion_min' => 60,
            'precio' => 55000,
            'activo' => true,
        ]);
        $cita = $this->crearCita($cliente, $empleado, $servicio, 1003);
        $cita->update(['fecha' => now()->addDay()->toDateString()]);

        $this->actingAs($manicurista)
            ->get('/')
            ->assertOk()
            ->assertSee('Próximas citas')
            ->assertSee('Ana Futura')
            ->assertSee('Manicure futura')
            ->assertSee(route('citas.show', $cita->citas_id));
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

    private function crearCliente(string $email, string $documento, string $nombre, string $apellido): Cliente
    {
        $usuario = $this->crearUsuario('Cliente', $email);
        $usuario->update(['nombre' => $nombre, 'apellido' => $apellido, 'documento' => $documento]);

        return Cliente::create(['usuario_id' => $usuario->usuario_id]);
    }

    private function crearCita(Cliente $cliente, Empleado $empleado, Servicio $servicio, int $codigo): Cita
    {
        return Cita::create([
            'codigo_cita' => $codigo,
            'fecha' => now()->toDateString(),
            'hora' => now()->subMinute()->format('H:i:s'),
            'estado' => 'confirmada',
            'cliente_id' => $cliente->cliente_id,
            'empleado_id' => $empleado->empleado_id,
            'servicio_id' => $servicio->servicio_id,
        ]);
    }
}
