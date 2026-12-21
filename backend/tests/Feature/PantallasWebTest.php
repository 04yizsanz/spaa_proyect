<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Factura;
use App\Models\MovimientoInventario;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Promocion;
use App\Models\Proveedor;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Recorre las pantallas web con cada rol y verifica:
 *  - que cada pantalla carga (200) para quien tiene permiso,
 *  - que se niega (403/404) a quien no lo tiene,
 *  - y los flujos principales de cada módulo (crear, aprobar, facturar…).
 *
 * Ejecutar: php artisan test --filter=PantallasWebTest
 */
class PantallasWebTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    private Usuario $recepcionista;

    private Usuario $estilista;

    private Usuario $cliente;

    private Usuario $otroCliente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = $this->crearUsuario('Administrador', 'admin@prueba.com');
        $this->recepcionista = Usuario::where('email', 'laura.gomez@ashaspa.com')->firstOrFail();
        $this->estilista = Usuario::where('email', 'andres.martinez@ashaspa.com')->firstOrFail();
        $this->cliente = $this->crearUsuario('Cliente', 'cliente@prueba.com');
        $this->otroCliente = $this->crearUsuario('Cliente', 'otro@prueba.com');

        Cliente::create(['usuario_id' => $this->cliente->usuario_id]);
        Cliente::create(['usuario_id' => $this->otroCliente->usuario_id]);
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

    /** Todas las pantallas GET con un registro de ejemplo de cada módulo. */
    private function pantallas(): array
    {
        $cliente = Cliente::firstOrFail()->cliente_id;
        $servicio = Servicio::firstOrFail()->servicio_id;
        $empleado = Empleado::firstOrFail()->empleado_id;
        $proveedor = Proveedor::firstOrFail()->proveedor_id;
        $producto = Producto::firstOrFail()->producto_id;
        $pago = Pago::firstOrFail()->pago_id;
        $factura = Factura::firstOrFail()->factura_id;
        $cita = Cita::firstOrFail()->citas_id;

        $movimiento = MovimientoInventario::create([
            'tipo' => 'entrada', 'cantidad' => 3, 'fecha_hora' => now(), 'motivo' => 'Compra', 'producto_id' => $producto,
        ])->movimiento_id;

        return [
            'home' => '/',
            'citas.index' => '/citas', 'citas.create' => '/citas/nueva', 'citas.edit' => "/citas/$cita/editar",
            'clientes.index' => '/clientes', 'clientes.create' => '/clientes/nuevo',
            'clientes.show' => "/clientes/$cliente", 'clientes.edit' => "/clientes/$cliente/editar",
            'servicios.index' => '/servicios', 'servicios.create' => '/servicios/nuevo',
            'servicios.show' => "/servicios/$servicio", 'servicios.edit' => "/servicios/$servicio/editar",
            'empleados.index' => '/empleados', 'empleados.create' => '/empleados/nuevo',
            'empleados.show' => "/empleados/$empleado", 'empleados.edit' => "/empleados/$empleado/editar",
            'pagos.index' => '/pagos', 'pagos.create' => '/pagos/nuevo', 'pagos.show' => "/pagos/$pago",
            'facturas.index' => '/facturas', 'facturas.create' => '/facturas/nuevo',
            'facturas.show' => "/facturas/$factura", 'facturas.edit' => "/facturas/$factura/editar",
            'proveedores.index' => '/proveedores', 'proveedores.create' => '/proveedores/nuevo',
            'proveedores.show' => "/proveedores/$proveedor", 'proveedores.edit' => "/proveedores/$proveedor/editar",
            'productos.index' => '/productos', 'productos.create' => '/productos/nuevo',
            'productos.show' => "/productos/$producto", 'productos.edit' => "/productos/$producto/editar",
            'movimientos.index' => '/movimientos', 'movimientos.create' => '/movimientos/nuevo',
            'movimientos.show' => "/movimientos/$movimiento", 'movimientos.edit' => "/movimientos/$movimiento/editar",
            'usuarios.index' => '/usuarios', 'usuarios.create' => '/usuarios/nuevo',
            'usuarios.edit' => '/usuarios/'.$this->recepcionista->usuario_id.'/editar',
        ];
    }

    public function test_el_administrador_puede_abrir_todas_las_pantallas(): void
    {
        $this->actingAs($this->admin);

        foreach ($this->pantallas() as $nombre => $url) {
            $respuesta = $this->get($url);
            $this->assertSame(200, $respuesta->status(), "La pantalla $nombre ($url) respondió {$respuesta->status()}");
        }
    }

    public function test_el_panel_administrativo_muestra_ingresos_aprobados_por_mes(): void
    {
        $codigoCita = Cita::firstOrFail()->codigo_cita;
        $inicioMes = now()->startOfMonth();

        foreach ([
            [12345, $inicioMes->copy()->addDays(2), 'aprobado'],
            [23456, $inicioMes->copy()->subMonth()->addDays(2), 'aprobado'],
            [34567, $inicioMes->copy()->subMonths(6)->addDays(2), 'aprobado'],
            [45678, $inicioMes->copy()->addDays(3), 'pendiente'],
        ] as [$monto, $fecha, $estado]) {
            Pago::create([
                'codigo_cita' => $codigoCita,
                'monto' => $monto,
                'metodo' => 'efectivo',
                'fecha_hora' => $fecha,
                'estado' => $estado,
            ]);
        }

        $respuesta = $this->actingAs($this->admin)->get('/');
        $respuesta->assertOk();

        $montosEsperados = collect(range(5, 0))->map(function (int $mesesAtras) use ($inicioMes): float {
            $inicio = $inicioMes->copy()->subMonths($mesesAtras);

            return (float) Pago::query()
                ->where('estado', 'aprobado')
                ->whereBetween('fecha_hora', [$inicio, $inicio->copy()->endOfMonth()])
                ->sum('monto');
        });

        $periodosIngreso = collect($respuesta->viewData('periodosIngreso'));
        $this->assertSame($montosEsperados->all(), $periodosIngreso->pluck('monto')->all());
        $this->assertSame($montosEsperados->last(), (float) $respuesta->viewData('ingresosMes'));
    }

    public function test_el_administrador_ve_el_inventario_y_puede_asignar_el_rol_manicurista(): void
    {
        $this->actingAs($this->admin);

        $this->get('/')
            ->assertOk()
            ->assertSee('Inventario')
            ->assertSee('Productos')
            ->assertSee('Proveedores')
            ->assertSee('Movimientos')
            ->assertSee('Reportes');

        $this->get('/productos')
            ->assertOk()
            ->assertSee('Esmalte semipermanente 15 ml');
        $this->get('/proveedores')
            ->assertOk()
            ->assertSee('Distribuciones Belleza S.A.S.');
        $this->get('/movimientos')
            ->assertOk()
            ->assertSee('Compra inicial de demostración');

        $this->get('/usuarios/nuevo')
            ->assertOk()
            ->assertSee('Manicurista');

        $rolManicurista = Rol::where('nombre', 'Manicurista')->value('rol_id');
        $this->post('/usuarios', [
            'rol_id' => $rolManicurista,
            'nombre' => 'Valentina',
            'apellido' => 'Morales',
            'documento' => '1010000007',
            'email' => 'valentina.morales@ashaspa.com',
            'telefono' => '3000000007',
            'password' => 'ManicuristaPrueba2026!',
            'estado' => true,
        ])->assertRedirect('/usuarios');

        $this->assertDatabaseHas('usuarios', [
            'email' => 'valentina.morales@ashaspa.com',
            'rol_id' => $rolManicurista,
        ]);
    }

    public function test_los_reportes_solo_estan_disponibles_para_el_administrador(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/reportes')
            ->assertOk()
            ->assertSee('Ingresos aprobados')
            ->assertSee('Clientes con 2+ citas completadas');

        $this->actingAs($this->recepcionista)->get('/admin/reportes')->assertForbidden();
        $this->actingAs($this->cliente)->get('/admin/reportes')->assertForbidden();
    }

    public function test_la_recepcionista_gestiona_clientes_y_citas_pero_no_caja_inventario_ni_usuarios(): void
    {
        $this->actingAs($this->recepcionista);
        $p = $this->pantallas();

        foreach (['home', 'citas.index', 'citas.create', 'citas.edit', 'clientes.index', 'clientes.create',
            'clientes.show', 'clientes.edit', 'servicios.index', 'servicios.show', 'empleados.index'] as $nombre) {
            $this->get($p[$nombre])->assertOk();
        }

        foreach (['servicios.create', 'empleados.create', 'pagos.index', 'facturas.index', 'proveedores.index',
            'productos.index', 'movimientos.index', 'usuarios.index'] as $nombre) {
            $this->get($p[$nombre])->assertForbidden();
        }
    }

    public function test_la_estilista_solo_consulta_la_agenda(): void
    {
        $this->actingAs($this->estilista);
        $empleado = $this->estilista->empleado ?? Empleado::create([
            'nombre' => $this->estilista->nombre,
            'apellido' => $this->estilista->apellido,
            'documento' => '91919191',
            'correo' => $this->estilista->email,
            'telefono' => '3009191919',
            'rol' => 'estilista',
            'salario' => 1800000,
            'fecha_contratacion' => now()->toDateString(),
            'disponibilidad' => true,
        ]);
        $cita = Cita::create([
            'codigo_cita' => 991919,
            'fecha' => now()->toDateString(),
            'hora' => now()->subMinute()->format('H:i:s'),
            'estado' => 'confirmada',
            'cliente_id' => $this->cliente->cliente->cliente_id,
            'empleado_id' => $empleado->empleado_id,
            'servicio_id' => Servicio::firstOrFail()->servicio_id,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Mi Agenda')
            ->assertSee($this->cliente->nombre);
        $this->get('/citas')->assertOk()->assertSee('Citas asignadas');
        $this->get('/clientes')->assertOk()->assertSee($this->cliente->nombre);
        $this->get("/clientes/{$this->otroCliente->cliente->cliente_id}")->assertNotFound();

        // El personal puede consultar la cita asignada, pero no editar sus datos…
        $this->get("/citas/{$cita->citas_id}/editar")->assertRedirect('/citas');

        // …y el servidor rechaza el cambio aunque se envíe el formulario a mano.
        $this->put("/citas/{$cita->citas_id}", [
            'fecha' => now()->addDay()->toDateString(), 'hora' => '10:00', 'estado' => 'completada',
            'cliente_id' => $cita->cliente_id, 'empleado_id' => $cita->empleado_id, 'servicio_id' => $cita->servicio_id,
        ])->assertForbidden();
    }

    public function test_el_administrador_puede_confirmar_citas_pendientes_del_cliente(): void
    {
        $cita = Cita::query()->firstOrFail();
        $cita->update([
            'cliente_id' => $this->cliente->cliente->cliente_id,
            'empleado_id' => $this->estilista->empleado->empleado_id,
            'fecha' => now()->addYears(5)->toDateString(),
            'hora' => '15:00:00',
            'estado' => 'pendiente',
        ]);

        $this->actingAs($this->cliente)
            ->get('/citas')
            ->assertOk()
            ->assertDontSee('Confirmar cita');

        $this->patch("/citas/{$cita->citas_id}/confirmar")->assertForbidden();

        $this->actingAs($this->admin)
            ->get('/citas')
            ->assertOk()
            ->assertSee('Agenda de citas')
            ->assertSee('Confirmar cita');

        $this->from('/citas')
            ->patch("/citas/{$cita->citas_id}/confirmar")
            ->assertRedirect('/citas')
            ->assertSessionHas('success', 'La cita fue confirmada.');

        $this->assertSame('confirmada', $cita->fresh()->estado);

        $this->actingAs($this->estilista)
            ->get('/citas')
            ->assertOk()
            ->assertSee('Cliente Prueba');
    }

    public function test_el_administrador_puede_rechazar_y_el_cliente_ve_el_resultado(): void
    {
        $cita = Cita::query()->firstOrFail();
        $cita->update([
            'cliente_id' => $this->cliente->cliente->cliente_id,
            'empleado_id' => $this->estilista->empleado->empleado_id,
            'fecha' => now()->addYears(5)->toDateString(),
            'hora' => '15:00:00',
            'estado' => 'pendiente',
        ]);

        $this->actingAs($this->estilista)
            ->get('/citas')
            ->assertOk()
            ->assertDontSee('Cliente Prueba');
        $this->get("/citas/{$cita->citas_id}")->assertNotFound();

        $this->actingAs($this->admin)
            ->get('/citas')
            ->assertOk()
            ->assertSee('Rechazar');
        $this->get("/citas/{$cita->citas_id}")
            ->assertOk()
            ->assertSee('Rechazar solicitud');

        $this->patch("/citas/{$cita->citas_id}/rechazar")
            ->assertRedirect()
            ->assertSessionHas('success', 'La solicitud de cita fue rechazada.');

        $this->assertSame('rechazada', $cita->fresh()->estado);

        $this->actingAs($this->cliente)
            ->get('/citas')
            ->assertOk()
            ->assertSee('Rechazada');
        $this->get("/citas/{$cita->citas_id}")
            ->assertOk()
            ->assertSee('Esta solicitud fue rechazada.');

        $this->actingAs($this->estilista)
            ->get('/citas')
            ->assertOk()
            ->assertDontSee('Cliente Prueba');

        $this->get("/citas/{$cita->citas_id}")->assertNotFound();
    }

    public function test_las_solicitudes_pendientes_reservan_horarios_superpuestos_y_rechazadas_liberan_el_horario(): void
    {
        $empleadoId = $this->estilista->empleado->empleado_id;
        $servicio = Servicio::where('activo', true)->firstOrFail();
        $servicio->update(['duracion_min' => 60]);

        $cita = Cita::query()->firstOrFail();
        $cita->update([
            'cliente_id' => $this->otroCliente->cliente->cliente_id,
            'empleado_id' => $empleadoId,
            'servicio_id' => $servicio->servicio_id,
            'fecha' => now()->addYears(5)->toDateString(),
            'hora' => '15:00:00',
            'estado' => 'pendiente',
        ]);

        $solicitud = [
            'fecha' => $cita->fecha->toDateString(),
            'hora' => '15:30',
            'empleado_id' => $empleadoId,
            'servicio_id' => $servicio->servicio_id,
        ];

        $this->actingAs($this->cliente)
            ->from('/citas/nueva')
            ->post('/citas', $solicitud)
            ->assertRedirect('/citas/nueva')
            ->assertSessionHas('error', 'El horario se superpone con otra cita del profesional seleccionado.');

        $cita->update(['estado' => 'rechazada']);

        $this->post('/citas', $solicitud)
            ->assertRedirect('/citas')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('citas', [
            'cliente_id' => $this->cliente->cliente->cliente_id,
            'empleado_id' => $empleadoId,
            'fecha' => $cita->fecha->toDateString().' 00:00:00',
            'hora' => '15:30:00',
            'estado' => 'pendiente',
        ]);
    }

    public function test_el_administrador_puede_cambiar_una_cita_pendiente_desde_el_selector(): void
    {
        $cita = Cita::query()->firstOrFail();
        $cita->update([
            'cliente_id' => $this->cliente->cliente->cliente_id,
            'fecha' => now()->addYears(5)->toDateString(),
            'hora' => '15:00:00',
            'estado' => 'pendiente',
        ]);

        $this->actingAs($this->admin)
            ->get("/citas/{$cita->citas_id}/editar")
            ->assertOk()
            ->assertSee('<select id="field-estado" name="estado"', false)
            ->assertSee('value="confirmada"', false)
            ->assertSee('value="rechazada"', false)
            ->assertSee('>Confirmada</option>', false);

        $this->from("/citas/{$cita->citas_id}/editar")
            ->put("/citas/{$cita->citas_id}", [
                'fecha' => $cita->fecha->toDateString(),
                'hora' => '15:00',
                'estado' => 'confirmada',
                'cliente_id' => $cita->cliente_id,
                'empleado_id' => $cita->empleado_id,
                'servicio_id' => $cita->servicio_id,
            ])
            ->assertRedirect('/citas')
            ->assertSessionHasNoErrors();

        $this->assertSame('confirmada', $cita->fresh()->estado);
    }

    public function test_el_administrador_conserva_su_perfil_en_agenda_y_directorio_de_clientes(): void
    {
        $cita = Cita::query()->firstOrFail();
        $cita->update([
            'cliente_id' => $this->cliente->cliente->cliente_id,
            'fecha' => now()->addYears(5)->toDateString(),
            'hora' => '15:00:00',
        ]);

        $this->actingAs($this->admin)
            ->get('/clientes')
            ->assertOk()
            ->assertSee('Personas registradas en el spa.')
            ->assertSee('Documento')
            ->assertSee('Correo')
            ->assertDontSee('Clientes con citas asignadas a tu perfil.');

        $this->get("/clientes/{$this->cliente->cliente->cliente_id}")
            ->assertOk()
            ->assertSee($this->cliente->email)
            ->assertSee($cita->servicio->nombre);

        $this->get('/perfil')
            ->assertOk()
            ->assertSee('Administrador')
            ->assertDontSee('Datos de contacto');

        $this->assertSame('Administrador', $this->admin->fresh()->rol->nombre);
    }

    public function test_el_cliente_ve_solo_lo_suyo(): void
    {
        $this->actingAs($this->cliente);
        $propio = $this->cliente->cliente;
        $ajeno = $this->otroCliente->cliente;

        $this->get('/')->assertOk()->assertSee('Tus próximas citas');
        foreach ([
            '/citas', '/citas/nueva', '/servicios', '/pagos', '/facturas', "/clientes/{$propio->cliente_id}",
            "/clientes/{$propio->cliente_id}/editar", '/historial', '/favoritos', '/vista-previa', '/promociones',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get("/clientes/{$ajeno->cliente_id}")->assertNotFound();
        $this->get("/clientes/{$ajeno->cliente_id}/editar")->assertNotFound();
        foreach (['/clientes', '/productos', '/usuarios', '/pagos/nuevo', '/facturas/nuevo', '/servicios/nuevo'] as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->put("/clientes/{$propio->cliente_id}", [
            'nombre' => 'Cliente Actualizado',
            'apellido' => $this->cliente->apellido,
            'documento' => $this->cliente->documento,
            'email' => $this->cliente->email,
            'telefono' => $this->cliente->telefono,
            'fecha_nacimiento' => null,
            'preferencias' => 'Sin fragancias',
        ])->assertRedirect("/clientes/{$propio->cliente_id}");
        $this->assertDatabaseHas('usuarios', [
            'usuario_id' => $this->cliente->usuario_id,
            'nombre' => 'Cliente Actualizado',
        ]);

        // El menú no ofrece módulos internos.
        $this->get('/')->assertDontSee('Proveedores')->assertDontSee('>Usuarios<', false);
    }

    public function test_el_cliente_puede_reprogramar_y_cancelar_solo_antes_de_la_hora_y_sin_pago_aprobado(): void
    {
        $cita = Cita::query()
            ->whereDoesntHave('pagosAprobados')
            ->firstOrFail();
        $cita->update([
            'cliente_id' => $this->cliente->cliente->cliente_id,
            'fecha' => now()->addYears(5)->toDateString(),
            'hora' => '15:00:00',
            'estado' => 'confirmada',
        ]);
        $this->actingAs($this->cliente);

        $this->get("/citas/{$cita->citas_id}/editar")->assertOk();
        $this->put("/citas/{$cita->citas_id}", [
            'fecha' => now()->addYears(5)->addDay()->toDateString(),
            'hora' => '16:00',
            'estado' => 'confirmada',
            'cliente_id' => $cita->cliente_id,
            'empleado_id' => $cita->empleado_id,
            'servicio_id' => $cita->servicio_id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $cita->refresh();
        $this->assertSame(now()->addYears(5)->addDay()->toDateString(), $cita->fecha->toDateString());

        $this->patch("/citas/{$cita->citas_id}/cancelar")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('cancelada', $cita->fresh()->estado);

        $cita->refresh()->update(['estado' => 'confirmada']);
        $pago = Pago::create([
            'codigo_cita' => $cita->codigo_cita,
            'monto' => 10000,
            'metodo' => 'efectivo',
            'fecha_hora' => now(),
            'estado' => 'aprobado',
        ]);

        $this->patch("/citas/{$cita->citas_id}/cancelar")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('confirmada', $cita->fresh()->estado);

        $pago->delete();
        $cita->update(['fecha' => now()->subDay()->toDateString()]);
        $this->patch("/citas/{$cita->citas_id}/cancelar")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('confirmada', $cita->fresh()->estado);
        $this->get("/citas/{$cita->citas_id}/editar")
            ->assertRedirect('/citas')
            ->assertSessionHas('warning');
    }

    public function test_el_cliente_agenda_siempre_a_su_nombre_y_como_pendiente(): void
    {
        $this->actingAs($this->cliente);
        $empleado = Empleado::where('disponibilidad', true)->firstOrFail();

        $this->post('/citas', [
            'fecha' => now()->addYears(5)->toDateString(), 'hora' => '13:00',
            'estado' => 'confirmada',                                   // intento de saltarse la confirmación
            'cliente_id' => $this->otroCliente->cliente->cliente_id,    // intento de agendar a nombre de otro
            'empleado_id' => $empleado->empleado_id,
            'servicio_id' => Servicio::where('activo', true)->value('servicio_id'),
        ])->assertRedirect('/citas');

        $cita = Cita::latest('citas_id')->firstOrFail();
        $this->assertSame($this->cliente->cliente->cliente_id, $cita->cliente_id);
        $this->assertSame('pendiente', $cita->estado);

        $this->patch("/citas/{$cita->citas_id}/cancelar")->assertRedirect();
        $this->assertSame('cancelada', $cita->fresh()->estado);
    }

    public function test_flujo_de_inventario(): void
    {
        $this->actingAs($this->admin);

        $this->post('/proveedores', ['nombre' => 'Belleza SAS', 'registro_tributario' => '900111222-3', 'email' => 'ventas@belleza.com'])
            ->assertRedirect();
        $proveedor = Proveedor::where('registro_tributario', '900111222-3')->firstOrFail();

        $this->post('/productos', [
            'nombre' => 'Tinte rubio', 'cantidad' => 10, 'precio' => 25000,
            'fecha_registro' => now()->toDateString(), 'proveedor_id' => $proveedor->proveedor_id,
        ])->assertRedirect();
        $producto = Producto::where('nombre', 'Tinte rubio')->firstOrFail();

        // El formulario envía la fecha como datetime-local (AAAA-MM-DDTHH:MM).
        $this->post('/movimientos', [
            'producto_id' => $producto->producto_id, 'tipo' => 'salida', 'cantidad' => 2,
            'fecha_hora' => now()->format('Y-m-d\TH:i'), 'motivo' => 'Uso en servicio',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('movimientoinventario', ['producto_id' => $producto->producto_id, 'tipo' => 'salida']);

        // Un proveedor con productos no se elimina.
        $this->delete("/proveedores/{$proveedor->proveedor_id}")->assertSessionHas('error');
    }

    public function test_flujo_de_caja_pago_y_factura(): void
    {
        $this->actingAs($this->admin);
        $cita = Cita::firstOrFail();

        $this->post('/pagos', [
            'codigo_cita' => $cita->codigo_cita, 'monto' => 45000, 'metodo' => 'efectivo',
            'fecha_hora' => now()->format('Y-m-d\TH:i'), 'estado' => 'aprobado',
        ])->assertRedirect();

        $pago = Pago::latest('pago_id')->firstOrFail();
        $this->assertSame('pendiente', $pago->estado, 'Un pago nuevo siempre nace pendiente.');

        $this->patch("/pagos/{$pago->pago_id}/estado", ['estado' => 'aprobado'])->assertRedirect();
        $this->assertSame('aprobado', $pago->fresh()->estado);

        // Un pago aprobado ya no se edita.
        $this->get("/pagos/{$pago->pago_id}/editar")->assertRedirect("/pagos/{$pago->pago_id}");

        $this->post('/facturas', [
            'cliente_id' => $this->cliente->cliente->cliente_id,
            'fecha_hora' => now()->format('Y-m-d\TH:i'), 'impuestos' => 1000,
        ])->assertRedirect();
        $factura = Factura::latest('factura_id')->firstOrFail();
        $servicio = Servicio::where('activo', true)->firstOrFail();

        $this->post("/facturas/{$factura->factura_id}/servicios", ['servicio_id' => $servicio->servicio_id, 'cantidad' => 2])
            ->assertRedirect();

        $factura->refresh();
        $this->assertEquals($servicio->precio * 2, (float) $factura->subtotal);
        $this->assertEquals($servicio->precio * 2 + 1000, (float) $factura->total);

        // El cliente ve su factura; el otro cliente no.
        $this->actingAs($this->cliente)->get("/facturas/{$factura->factura_id}")->assertOk();
        $this->actingAs($this->otroCliente)->get("/facturas/{$factura->factura_id}")->assertNotFound();
    }

    public function test_promociones_administrables_se_aplican_y_se_conservan_en_la_factura(): void
    {
        $this->actingAs($this->admin);
        $this->get('/admin/promociones')->assertOk();
        $this->get('/admin/promociones/nuevo')->assertOk();
        $servicio = Servicio::where('activo', true)->firstOrFail();
        $this->post('/admin/promociones', [
            'titulo' => 'Descuento de prueba',
            'descripcion' => 'Promoción del test.',
            'servicio_id' => $servicio->servicio_id,
            'porcentaje_descuento' => 10,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addDays(5)->toDateString(),
            'activo' => '1',
        ])->assertRedirect('/admin/promociones')->assertSessionHasNoErrors();

        $promoMayor = Promocion::create([
            'titulo' => 'Descuento mayor',
            'servicio_id' => $servicio->servicio_id,
            'porcentaje_descuento' => 25,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => now()->addDays(5)->toDateString(),
            'activo' => true,
        ]);
        $this->post('/facturas', [
            'cliente_id' => $this->cliente->cliente->cliente_id,
            'fecha_hora' => now()->format('Y-m-d\TH:i'),
            'impuestos' => 1000,
        ])->assertRedirect();
        $factura = Factura::latest('factura_id')->firstOrFail();

        $this->post("/facturas/{$factura->factura_id}/servicios", [
            'servicio_id' => $servicio->servicio_id,
            'cantidad' => 2,
        ])->assertRedirect();

        $linea = $factura->servicios()->firstOrFail();
        $this->assertSame(25, $linea->descuento_porcentaje);
        $this->assertSame($promoMayor->promocion_id, $linea->promocion_id);
        $subtotalEsperado = round((float) $servicio->precio * 0.75, 2) * 2;
        $this->assertEquals($subtotalEsperado, (float) $factura->fresh()->subtotal);
        $this->get("/facturas/{$factura->factura_id}")->assertOk()->assertSee('25%');
        $promoMayor->update(['porcentaje_descuento' => 50]);
        $this->assertSame(25, $factura->servicios()->firstOrFail()->descuento_porcentaje);
        $this->assertEquals($subtotalEsperado, (float) $factura->fresh()->subtotal);

        $this->actingAs($this->cliente)->get('/promociones')->assertOk()->assertSee('Descuento de prueba');
        $this->get('/admin/promociones')->assertForbidden();
    }

    public function test_el_cliente_puede_guardar_y_quitar_servicios_favoritos(): void
    {
        $servicio = Servicio::where('activo', true)->firstOrFail();
        $this->actingAs($this->cliente)
            ->post("/favoritos/servicios/{$servicio->servicio_id}")
            ->assertRedirect();

        $this->assertDatabaseHas('cliente_servicio_favorito', [
            'cliente_id' => $this->cliente->cliente->cliente_id,
            'servicio_id' => $servicio->servicio_id,
        ]);
        $this->get('/favoritos')->assertOk()->assertSee($servicio->nombre);

        $this->delete("/favoritos/servicios/{$servicio->servicio_id}")->assertRedirect();
        $this->assertDatabaseMissing('cliente_servicio_favorito', [
            'cliente_id' => $this->cliente->cliente->cliente_id,
            'servicio_id' => $servicio->servicio_id,
        ]);
    }

    public function test_el_administrador_crea_personal_y_no_puede_quitarse_su_rol(): void
    {
        $this->actingAs($this->admin);
        $rolEstilista = Rol::where('nombre', 'Estilista')->value('rol_id');

        $this->post('/usuarios', [
            'rol_id' => $rolEstilista, 'nombre' => 'Nueva', 'apellido' => 'Estilista', 'documento' => '55555555',
            'email' => 'nueva@prueba.com', 'password' => 'Clave1234', 'estado' => '1',
        ])->assertRedirect('/usuarios');
        $this->assertSame($rolEstilista, Usuario::where('email', 'nueva@prueba.com')->value('rol_id'));

        // Ascender a un cliente a recepcionista.
        $rolRecepcion = Rol::where('nombre', 'Recepcionista')->value('rol_id');
        $this->put("/usuarios/{$this->cliente->usuario_id}", [
            'rol_id' => $rolRecepcion, 'nombre' => 'Cliente', 'apellido' => 'Prueba', 'documento' => $this->cliente->documento,
            'email' => $this->cliente->email, 'estado' => '1',
        ])->assertRedirect('/usuarios');
        $this->assertSame($rolRecepcion, $this->cliente->fresh()->rol_id);

        // El administrador no puede desactivarse a sí mismo.
        $this->put("/usuarios/{$this->admin->usuario_id}", [
            'rol_id' => $this->admin->rol_id, 'nombre' => 'Administrador', 'apellido' => 'Prueba',
            'documento' => $this->admin->documento, 'email' => $this->admin->email, 'estado' => '0',
        ])->assertSessionHas('error');
        $this->assertTrue((bool) $this->admin->fresh()->estado);

        // Nadie más puede entrar a la gestión de usuarios.
        $this->actingAs($this->recepcionista)->get('/usuarios')->assertForbidden();
    }

    public function test_el_registro_publico_ignora_un_rol_enviado_a_mano(): void
    {
        $this->post('/register', [
            'nombre' => 'Intrusa', 'apellido' => 'Prueba', 'documento' => '77777777', 'email' => 'intrusa@prueba.com',
            'password' => 'Clave1234', 'password_confirmation' => 'Clave1234',
            'rol_id' => Rol::where('nombre', 'Administrador')->value('rol_id'),
        ])->assertRedirect('/');

        $this->assertSame('Cliente', Usuario::where('email', 'intrusa@prueba.com')->firstOrFail()->rol->nombre);
    }
}
