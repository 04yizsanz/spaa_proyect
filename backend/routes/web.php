<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CitaWebController;
use App\Http\Controllers\Web\ClienteAreaWebController;
use App\Http\Controllers\Web\ClienteWebController;
use App\Http\Controllers\Web\EmpleadoWebController;
use App\Http\Controllers\Web\FacturaWebController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\MovimientoInventarioWebController;
use App\Http\Controllers\Web\PagoWebController;
use App\Http\Controllers\Web\PerfilEmpleadoWebController;
use App\Http\Controllers\Web\ProductoWebController;
use App\Http\Controllers\Web\PromocionWebController;
use App\Http\Controllers\Web\ProveedorWebController;
use App\Http\Controllers\Web\RecuperacionContrasenaController;
use App\Http\Controllers\Web\ReporteWebController;
use App\Http\Controllers\Web\ServicioWebController;
use App\Http\Controllers\Web\SolicitudCambioWebController;
use App\Http\Controllers\Web\UsuarioWebController;
use App\Http\Controllers\Web\VirtualTryOnWebController;
use App\Models\Cita;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas web — Asha Spa
|--------------------------------------------------------------------------
|
| Estas rutas devuelven vistas Blade (las de api.php devuelven JSON).
|
| Seguridad (se aplica en el servidor, no en las vistas):
|  - 'auth' + 'cuenta.activa': sesión iniciada con usuario y rol activos.
|  - Cada controlador web autoriza con las Policies (Gate::authorize).
|  - Ocultar enlaces en el menú es solo una ayuda visual.
|
| Route::resource crea las 7 rutas típicas de un módulo:
|   index (lista) · create (/nuevo) · store · show · edit (/editar) · update · destroy
| Los verbos en español se configuran en AppServiceProvider::boot().
|
*/

// ── Autenticación (solo para invitados) ──────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:registro');

    // Olvidé mi contraseña
    Route::get('/olvide-contrasena', [RecuperacionContrasenaController::class, 'mostrarSolicitud'])->name('password.request');
    Route::post('/olvide-contrasena', [RecuperacionContrasenaController::class, 'enviarEnlace'])
        ->middleware('throttle:recuperacion')->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [RecuperacionContrasenaController::class, 'mostrarRestablecer'])->name('password.reset');
    Route::post('/restablecer-contrasena', [RecuperacionContrasenaController::class, 'restablecer'])
        ->middleware('throttle:recuperacion')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ── Rutas protegidas ─────────────────────────────────────────────────────────
Route::middleware([
    'auth',
    'cuenta.activa',
    'cache.headers:private;no_store;must_revalidate;max_age=0',
])->group(function () {

    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/perfil', [PerfilEmpleadoWebController::class, 'edit'])->name('perfil.edit');
    Route::put('/perfil', [PerfilEmpleadoWebController::class, 'update'])->name('perfil.update');
    Route::get('/perfil/foto', [PerfilEmpleadoWebController::class, 'foto'])->name('perfil.foto');
    Route::put('/perfil/foto', [PerfilEmpleadoWebController::class, 'updateFoto'])->name('perfil.foto.update');
    Route::get('/solicitudes-cambio', [SolicitudCambioWebController::class, 'index'])->name('cambios.index');
    Route::get('/solicitudes-cambio/nueva', [SolicitudCambioWebController::class, 'create'])->name('cambios.create');
    Route::post('/solicitudes-cambio', [SolicitudCambioWebController::class, 'store'])->name('cambios.store');
    Route::patch('/solicitudes-cambio/{id}/revisar', [SolicitudCambioWebController::class, 'revisar'])
        ->name('cambios.revisar')->whereNumber('id');

    // Espacio del Cliente (todos los datos se consultan desde sus registros reales).
    Route::get('/historial', [ClienteAreaWebController::class, 'historial'])->name('historial.index');
    Route::get('/favoritos', [ClienteAreaWebController::class, 'favoritos'])->name('favoritos.index');
    Route::post('/favoritos/servicios/{servicio}', [ClienteAreaWebController::class, 'agregarServicioFavorito'])
        ->name('favoritos.servicios.store')->whereNumber('servicio');
    Route::delete('/favoritos/servicios/{servicio}', [ClienteAreaWebController::class, 'quitarServicioFavorito'])
        ->name('favoritos.servicios.destroy')->whereNumber('servicio');
    Route::post('/favoritos/profesionales/{empleado}', [ClienteAreaWebController::class, 'agregarEmpleadoFavorito'])
        ->name('favoritos.profesionales.store')->whereNumber('empleado');
    Route::delete('/favoritos/profesionales/{empleado}', [ClienteAreaWebController::class, 'quitarEmpleadoFavorito'])
        ->name('favoritos.profesionales.destroy')->whereNumber('empleado');
    Route::get('/vista-previa', [VirtualTryOnWebController::class, 'index'])->name('vista-previa');
    Route::get('/vista-previa/plantillas', [VirtualTryOnWebController::class, 'plantillas'])
        ->name('vista-previa.plantillas')->middleware('throttle:30,1');
    Route::post('/vista-previa/generar', [VirtualTryOnWebController::class, 'generar'])
        ->name('vista-previa.generar')->middleware('throttle:5,1');
    Route::get('/vista-previa/tareas/{taskId}', [VirtualTryOnWebController::class, 'estado'])
        ->name('vista-previa.tareas.estado')->middleware('throttle:60,1');

    Route::get('/promociones', [PromocionWebController::class, 'index'])->name('promociones.index');
    Route::get('/admin/promociones', [PromocionWebController::class, 'administrar'])
        ->name('promociones.manage')->middleware('can:administrar-sistema');
    Route::get('/admin/reportes', [ReporteWebController::class, 'index'])
        ->name('reportes.index')->middleware('can:administrar-sistema');
    Route::get('/admin/promociones/nuevo', [PromocionWebController::class, 'create'])
        ->name('promociones.create')->middleware('can:administrar-sistema');
    Route::post('/admin/promociones', [PromocionWebController::class, 'store'])
        ->name('promociones.store')->middleware('can:administrar-sistema');
    Route::get('/admin/promociones/{promocion}/editar', [PromocionWebController::class, 'edit'])
        ->name('promociones.edit')->whereNumber('promocion')->middleware('can:administrar-sistema');
    Route::put('/admin/promociones/{promocion}', [PromocionWebController::class, 'update'])
        ->name('promociones.update')->whereNumber('promocion')->middleware('can:administrar-sistema');
    Route::delete('/admin/promociones/{promocion}', [PromocionWebController::class, 'destroy'])
        ->name('promociones.destroy')->whereNumber('promocion')->middleware('can:administrar-sistema');

    // Citas (cada cita se autoriza en el controlador con CitaPolicy)
    Route::prefix('citas')->name('citas.')->group(function () {
        Route::get('/', [CitaWebController::class, 'index'])->name('index')->can('viewAny', Cita::class);
        Route::get('/nueva', [CitaWebController::class, 'create'])->name('create')->can('create', Cita::class);
        Route::post('/', [CitaWebController::class, 'store'])->name('store')->can('create', Cita::class);
        Route::get('/{id}', [CitaWebController::class, 'show'])->name('show')->whereNumber('id');
        Route::get('/{id}/editar', [CitaWebController::class, 'edit'])->name('edit')->whereNumber('id');
        Route::put('/{id}', [CitaWebController::class, 'update'])->name('update')->whereNumber('id');
        Route::patch('/{id}/cancelar', [CitaWebController::class, 'cancelar'])->name('cancelar')->whereNumber('id');
        Route::patch('/{id}/confirmar', [CitaWebController::class, 'confirmar'])->name('confirmar')->whereNumber('id');
        Route::patch('/{id}/rechazar', [CitaWebController::class, 'rechazar'])->name('rechazar')->whereNumber('id');
        Route::post('/{id}/calificar', [CitaWebController::class, 'calificar'])->name('calificar')->whereNumber('id');
        Route::patch('/{id}/iniciar-servicio', [CitaWebController::class, 'iniciarServicio'])->name('iniciar-servicio')->whereNumber('id');
        Route::patch('/{id}/completar-servicio', [CitaWebController::class, 'completarServicio'])->name('completar-servicio')->whereNumber('id');
    });

    // Clientes, servicios y personal
    Route::resource('clientes', ClienteWebController::class)->whereNumber('cliente');
    Route::resource('servicios', ServicioWebController::class)->whereNumber('servicio');
    Route::resource('empleados', EmpleadoWebController::class)->whereNumber('empleado');

    // Caja: pagos y facturas. Los registros financieros NO se eliminan.
    Route::resource('pagos', PagoWebController::class)->except('destroy')->whereNumber('pago');
    Route::patch('pagos/{pago}/estado', [PagoWebController::class, 'cambiarEstado'])
        ->name('pagos.estado')->whereNumber('pago');

    Route::resource('facturas', FacturaWebController::class)->except('destroy')->whereNumber('factura');
    Route::post('facturas/{factura}/servicios', [FacturaWebController::class, 'agregarServicio'])
        ->name('facturas.servicios.store')->whereNumber('factura');
    Route::put('facturas/{factura}/servicios/{servicio}', [FacturaWebController::class, 'actualizarServicio'])
        ->name('facturas.servicios.update')->whereNumber(['factura', 'servicio']);

    // Inventario
    Route::resource('proveedores', ProveedorWebController::class)->whereNumber('proveedore');
    Route::resource('productos', ProductoWebController::class)->whereNumber('producto');
    Route::resource('movimientos', MovimientoInventarioWebController::class)->whereNumber('movimiento');

    // Gestión de usuarios: solo con el permiso 'sistema.administrar' (Administrador).
    // Las cuentas no se eliminan: se desactivan desde "Editar".
    Route::resource('usuarios', UsuarioWebController::class)
        ->except(['show', 'destroy'])
        ->whereNumber('usuario')
        ->middleware('can:administrar-sistema');
});
