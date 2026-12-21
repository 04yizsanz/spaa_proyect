@extends('layouts.app')

@section('title', 'Inicio')

@section('content')
@php
    $hora   = (int) now()->format('H');
    $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
@endphp

<div class="mb-8">
    @if ($esAdministrador ?? false)
        <p class="text-sm text-ink-muted">{{ ucfirst(now()->locale('es')->isoFormat('dddd D [de] MMMM')) }} · Administración</p>
        <h1 class="text-3xl">Panel de {{ auth()->user()->nombre }}</h1>
    @elseif ($esEmpleadoAgenda ?? false)
        <p class="text-sm text-ink-muted">{{ $saludo }}, {{ auth()->user()->nombre }} · {{ ucfirst(now()->locale('es')->isoFormat('dddd D [de] MMMM')) }}</p>
        <h1 class="text-3xl">Mi Agenda</h1>
    @else
        <p class="text-sm text-ink-muted">{{ ucfirst(now()->locale('es')->isoFormat('dddd D [de] MMMM')) }}</p>
        <h1 class="text-3xl">{{ $saludo }}, {{ auth()->user()->nombre }}</h1>
    @endif
</div>

@if ($esCliente)
    {{-- ===== INICIO DEL CLIENTE ===== --}}
    <section class="mb-8 overflow-hidden rounded-3xl bg-primary p-6 text-on-primary shadow-sm sm:p-8">
        <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-center">
            <div>
                <p class="text-sm text-on-primary/80">{{ ucfirst(now()->locale('es')->isoFormat('dddd D [de] MMMM')) }}</p>
                <h2 class="mt-2 font-serif text-3xl font-semibold">Tu momento de bienestar comienza aquí</h2>
                <p class="mt-2 max-w-2xl text-sm text-on-primary/80">Agenda servicios, administra tus citas y guarda lo que más te gusta.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button :href="route('citas.create')" variant="secondary">Agendar cita</x-button>
                <x-button :href="route('promociones.index')" class="border border-on-primary/40 bg-transparent text-on-primary hover:bg-on-primary/10">Ver promociones</x-button>
            </div>
        </div>
    </section>

    <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <a href="{{ route('citas.index') }}" class="rounded-2xl border border-line bg-surface p-5 shadow-sm transition hover:border-primary">
            <p class="text-sm text-ink-muted">Próximas citas</p>
            <p class="mt-2 text-3xl font-semibold tabular-nums text-ink">{{ $proximas->count() }}</p>
        </a>
        <a href="{{ route('favoritos.index') }}" class="rounded-2xl border border-line bg-surface p-5 shadow-sm transition hover:border-primary">
            <p class="text-sm text-ink-muted">Favoritos</p>
            <p class="mt-2 text-3xl font-semibold tabular-nums text-ink">{{ $cantidadFavoritos }}</p>
        </a>
        <a href="{{ route('historial.index') }}" class="rounded-2xl border border-line bg-surface p-5 shadow-sm transition hover:border-primary">
            <p class="text-sm text-ink-muted">Servicios completados</p>
            <p class="mt-2 text-3xl font-semibold tabular-nums text-ink">{{ $serviciosCompletados }}</p>
        </a>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1.5fr)_minmax(18rem,1fr)]">
        <x-card>
            <x-slot:header>
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg">Tus próximas citas</h2>
                        <p class="text-sm text-ink-muted">Revisa el estado y los detalles de tus reservas.</p>
                    </div>
                    <x-button :href="route('citas.index')" variant="secondary" size="sm">Ver todas</x-button>
                </div>
            </x-slot:header>
            <div class="space-y-3">
                @forelse ($proximas as $cita)
                    <article class="rounded-xl border border-line p-4">
                        <div class="flex flex-wrap items-start gap-4">
                            <div class="w-14 shrink-0 rounded-xl bg-primary-soft py-2 text-center text-primary">
                                <p class="text-xs font-semibold uppercase">{{ $cita->fecha->locale('es')->isoFormat('MMM') }}</p>
                                <p class="text-xl font-bold leading-none">{{ $cita->fecha->format('d') }}</p>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="font-medium text-ink">{{ $cita->servicio?->nombre }}</h3>
                                    <x-status-badge :status="$cita->estado" />
                                </div>
                                <p class="mt-1 text-sm text-ink-muted">{{ $cita->fecha->format('d/m/Y') }} · {{ substr((string) $cita->hora, 0, 5) }} · {{ $cita->servicio?->duracion_min }} min</p>
                                <p class="text-sm text-ink-muted">Con {{ $cita->empleado?->nombre }} {{ $cita->empleado?->apellido }}</p>
                                <p class="mt-2 font-semibold text-ink"><x-money :value="$cita->servicio?->precio ?? 0" /></p>
                            </div>
                        </div>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <x-button :href="route('citas.show', $cita->citas_id)" variant="secondary" size="sm">Ver detalles</x-button>
                            @can('update', $cita)
                                <x-button :href="route('citas.edit', $cita->citas_id)" variant="secondary" size="sm">Reprogramar</x-button>
                            @endcan
                            @can('cancelar', $cita)
                                <form method="POST" action="{{ route('citas.cancelar', $cita->citas_id) }}" onsubmit="return confirm('¿Cancelar esta cita?')">
                                    @csrf @method('PATCH')
                                    <x-button type="submit" variant="danger" size="sm">Cancelar</x-button>
                                </form>
                            @elseif ($cita->pagosAprobados->isNotEmpty())
                                <p class="self-center text-xs text-warning">Pago aprobado: contacta al spa para gestionar la cita.</p>
                            @endcan
                        </div>
                    </article>
                @empty
                    <x-empty-state title="No tienes citas próximas" message="Reserva tu próximo momento de bienestar." action="Agendar cita" :href="route('citas.create')" />
                @endforelse
            </div>
        </x-card>

        <div class="flex flex-col gap-6">
            <x-card>
                <x-slot:header>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg">Servicios populares</h2>
                        <a href="{{ route('servicios.index') }}" class="text-sm font-medium text-primary hover:underline">Ver catálogo</a>
                    </div>
                </x-slot:header>
                <div class="space-y-3">
                    @foreach ($servicios as $servicio)
                        <a href="{{ route('servicios.show', $servicio->servicio_id) }}" class="block rounded-xl border border-line p-3 transition hover:border-primary">
                            <p class="font-medium text-ink">{{ $servicio->nombre }}</p>
                            <p class="text-sm text-ink-muted">{{ $servicio->duracion_min }} min ·
                                @if ($servicio->promocion_vigente)
                                    <span class="font-medium text-success"><x-money :value="round((float) $servicio->precio * (100 - $servicio->promocion_vigente->porcentaje_descuento) / 100, 2)" /></span>
                                    <span class="line-through"><x-money :value="$servicio->precio" /></span>
                                @else
                                    <x-money :value="$servicio->precio" />
                                @endif
                            </p>
                        </a>
                    @endforeach
                </div>
            </x-card>

            <x-card>
                <x-slot:header>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg">Promociones vigentes</h2>
                        <a href="{{ route('promociones.index') }}" class="text-sm font-medium text-primary hover:underline">Ver todas</a>
                    </div>
                </x-slot:header>
                @forelse ($promociones as $promocion)
                    <div class="border-b border-line py-3 last:border-b-0">
                        <p class="font-medium text-ink">{{ $promocion->titulo }}</p>
                        <p class="text-sm text-ink-muted">{{ $promocion->porcentaje_descuento }}% · {{ $promocion->servicio_id === null ? 'Todos los servicios' : ($promocion->servicio?->nombre ?? 'Servicio no disponible') }}</p>
                    </div>
                @empty
                    <p class="text-sm text-ink-muted">No hay promociones vigentes en este momento.</p>
                @endforelse
            </x-card>
        </div>
    </div>
@elseif ($esAdministrador ?? false)
    <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-3 2xl:grid-cols-6">
        <a href="{{ route('citas.index', ['fecha' => now()->toDateString()]) }}" class="rounded-2xl border border-line bg-surface p-4 shadow-sm transition hover:border-primary">
            <p class="text-sm text-ink-muted">Citas de hoy</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ $totalCitasHoy }}</p>
        </a>
        <a href="{{ route('clientes.index') }}" class="rounded-2xl border border-line bg-surface p-4 shadow-sm transition hover:border-primary">
            <p class="text-sm text-ink-muted">Clientes activos</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ $clientesActivos }}</p>
        </a>
        <a href="{{ route('pagos.index', ['estado' => 'aprobado']) }}" class="rounded-2xl border border-line bg-surface p-4 shadow-sm transition hover:border-primary">
            <p class="text-sm text-ink-muted">Ingresos aprobados este mes</p>
            <p class="mt-2 text-xl font-semibold tabular-nums text-ink"><x-money :value="$ingresosMes" /></p>
        </a>
        <a href="{{ route('pagos.index', ['estado' => 'pendiente']) }}" class="rounded-2xl border border-line bg-surface p-4 shadow-sm transition hover:border-primary">
            <p class="text-sm text-ink-muted">Pagos pendientes</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ $pagosPendientes }}</p>
        </a>
        <a href="{{ route('productos.index') }}" class="rounded-2xl border border-line bg-surface p-4 shadow-sm transition hover:border-primary">
            <p class="text-sm text-ink-muted">Productos con stock bajo</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums {{ $productosStockBajo > 0 ? 'text-warning' : 'text-ink' }}">{{ $productosStockBajo }}</p>
        </a>
        <a href="{{ route('empleados.index') }}" class="rounded-2xl border border-line bg-surface p-4 shadow-sm transition hover:border-primary">
            <p class="text-sm text-ink-muted">Personal disponible</p>
            <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ $empleadosActivos }}</p>
        </a>
    </div>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-primary-soft px-5 py-4">
        <div>
            <h2 class="font-semibold text-ink">Operación del spa</h2>
            <p class="text-sm text-ink-muted">Indicadores de citas, pagos, clientes y existencias registrados.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-button :href="route('citas.create')" size="sm">Agendar cita</x-button>
            <x-button :href="route('reportes.index')" variant="secondary" size="sm">Ver reportes</x-button>
        </div>
    </div>

    <div class="mb-6 grid grid-cols-1 items-start gap-6 xl:grid-cols-2">
        <x-card>
            <x-slot:header>
                <div>
                    <h2 class="text-lg">Citas de esta semana</h2>
                    <p class="text-sm text-ink-muted">Agenda semanal, sin citas canceladas</p>
                </div>
            </x-slot:header>
            <div class="flex h-48 items-end justify-around gap-2 border-b border-line px-2">
                @foreach ($citasSemana as $dia)
                    @php $altura = $dia['cantidad'] > 0 ? max(8, (int) round($dia['cantidad'] / $maximoCitasSemana * 100)) : 0; @endphp
                    <a href="{{ route('citas.index', ['fecha' => $dia['fecha']]) }}" class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">
                        <span class="text-xs tabular-nums text-ink-muted">{{ $dia['cantidad'] }}</span>
                        <div class="w-full max-w-10 rounded-t-lg bg-accent" style="height: {{ $altura }}%"></div>
                        <span class="text-xs text-ink-muted">{{ $dia['etiqueta'] }}</span>
                    </a>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-ink-muted">Selecciona un día para consultar su agenda.</p>
        </x-card>

        <x-card>
            <x-slot:header>
                <div>
                    <h2 class="text-lg">Ingresos aprobados</h2>
                    <p class="text-sm text-ink-muted">Últimos seis meses</p>
                </div>
            </x-slot:header>
            <div class="flex h-48 items-end justify-around gap-2 border-b border-line px-2">
                @foreach ($periodosIngreso as $periodo)
                    @php $altura = $periodo['monto'] > 0 ? max(8, (int) round($periodo['monto'] / $maximoIngreso * 100)) : 0; @endphp
                    <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">
                        <span class="text-xs tabular-nums text-ink-muted"><x-money :value="$periodo['monto']" /></span>
                        <div class="w-full max-w-10 rounded-t-lg bg-primary" style="height: {{ $altura }}%"></div>
                        <span class="text-xs text-ink-muted">{{ $periodo['etiqueta'] }}</span>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-ink-muted">Solo se suman pagos aprobados.</p>
        </x-card>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1.5fr)_minmax(18rem,1fr)]">
        <x-card padding="sm">
            <x-slot:header>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg">Agenda de hoy</h2>
                        <p class="text-sm text-ink-muted">Próximas citas registradas para hoy</p>
                    </div>
                    <x-button :href="route('citas.index', ['fecha' => now()->toDateString()])" variant="secondary" size="sm">Ver agenda</x-button>
                </div>
            </x-slot:header>
            <div class="space-y-3">
                @forelse ($citasHoy as $cita)
                    <a href="{{ route('citas.show', $cita->citas_id) }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line p-4 transition hover:border-primary">
                        <div class="min-w-0">
                            <p class="font-medium text-ink">{{ $cita->cliente?->usuario?->nombre }} {{ $cita->cliente?->usuario?->apellido }}</p>
                            <p class="text-sm text-ink-muted">{{ $cita->servicio?->nombre }} · {{ $cita->empleado?->nombre }} {{ $cita->empleado?->apellido }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-semibold tabular-nums text-ink">{{ substr((string) $cita->hora, 0, 5) }}</span>
                            <x-status-badge :status="$cita->estado" />
                        </div>
                    </a>
                @empty
                    <x-empty-state title="No hay citas para hoy" message="La agenda de hoy está libre." />
                @endforelse
            </div>
        </x-card>

        <x-card>
            <x-slot:header>
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg">Servicios más solicitados</h2>
                    <a href="{{ route('servicios.index') }}" class="text-sm font-medium text-primary hover:underline">Catálogo</a>
                </div>
            </x-slot:header>
            <div class="space-y-3">
                @forelse ($serviciosPopulares as $servicio)
                    <div class="flex items-center justify-between gap-3 border-b border-line pb-3 last:border-0 last:pb-0">
                        <span class="font-medium text-ink">{{ $servicio->nombre }}</span>
                        <span class="rounded-full bg-primary-soft px-2.5 py-1 text-sm font-semibold text-primary">{{ $servicio->citas_count }}</span>
                    </div>
                @empty
                    <p class="text-sm text-ink-muted">Aún no hay servicios completados.</p>
                @endforelse
            </div>
            <p class="mt-4 text-xs text-ink-muted">
                Calificación promedio:
                <strong class="text-ink">{{ $calificacionPromedio === null ? 'Sin calificaciones' : number_format((float) $calificacionPromedio, 1).' / 5' }}</strong>
            </p>
        </x-card>
    </div>
@elseif ($esEmpleadoAgenda ?? false)
    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($indicadores as $indicador)
            <x-card padding="sm">
                <p class="text-sm text-ink-muted">{{ $indicador['etiqueta'] }}</p>
                <p class="mt-2 text-3xl font-semibold tabular-nums text-ink">{{ $indicador['valor'] }}</p>
                @if ($indicador['etiqueta'] === 'Calificación' && $calificacionPromedio === null)
                    <p class="mt-1 text-xs text-ink-muted">Sin calificaciones todavía</p>
                @endif
            </x-card>
        @endforeach
    </div>

    @unless ($empleado)
        <div role="status" class="mb-6 rounded-xl border border-warning/30 bg-warning-soft px-4 py-3 text-sm text-warning">
            Tu cuenta todavía no está vinculada a una ficha de personal. Contacta al administrador para ver citas asignadas.
        </div>
    @endunless

    <x-card class="mb-6 bg-primary-soft">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-lg">Accesos rápidos</h2>
                <p class="text-sm text-ink-muted">Gestiona tu día de trabajo de manera eficiente.</p>
            </div>
            @if ($empleado)
                <div class="flex flex-wrap gap-2">
                    <x-button :href="route('clientes.index')" variant="secondary">Ver clientes</x-button>
                    <x-button :href="route('cambios.create')">Solicitar cambio</x-button>
                </div>
            @endif
        </div>
    </x-card>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1.7fr)_minmax(18rem,1fr)]">
        <div class="space-y-6">
            <x-card padding="sm">
                <div class="mb-4 flex items-center justify-between gap-4 px-2 pt-2">
                    <div>
                        <h2 class="text-lg">Mis citas de hoy</h2>
                        <p class="text-sm text-ink-muted">Agenda asignada a tu perfil</p>
                    </div>
                    <span class="rounded-full bg-primary-soft px-3 py-1 text-xs font-semibold text-primary">{{ $citasHoy->count() }} citas</span>
                </div>

                <div class="space-y-3">
                    @forelse ($citasHoy as $cita)
                        <article class="rounded-xl border border-line p-4">
                            <div class="flex flex-wrap items-start gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft font-semibold text-primary" aria-hidden="true">
                                    {{ mb_substr($cita->cliente?->usuario?->nombre ?? '?', 0, 1) }}{{ mb_substr($cita->cliente?->usuario?->apellido ?? '', 0, 1) }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h3 class="font-serif text-lg">{{ $cita->cliente?->usuario?->nombre }} {{ $cita->cliente?->usuario?->apellido }}</h3>
                                        <x-status-badge :status="$cita->estado" />
                                    </div>
                                    <p class="text-sm text-ink-muted">{{ $cita->cliente?->usuario?->telefono ?? 'Sin teléfono registrado' }}</p>
                                    <p class="mt-3 font-medium text-ink">{{ $cita->servicio?->nombre ?? 'Servicio' }}</p>
                                    <p class="text-sm text-ink-muted">{{ substr((string) $cita->hora, 0, 5) }} · {{ $cita->servicio?->duracion_min ?? '—' }} min</p>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap gap-2">
                                @if ($cita->estado === 'confirmada')
                                    <form method="POST" action="{{ route('citas.iniciar-servicio', $cita->citas_id) }}" class="flex-1">
                                        @csrf
                                        @method('PATCH')
                                        <x-button type="submit" class="w-full">Iniciar servicio</x-button>
                                    </form>
                                @elseif ($cita->estado === 'en_proceso')
                                    <form method="POST" action="{{ route('citas.completar-servicio', $cita->citas_id) }}" class="flex-1">
                                        @csrf
                                        @method('PATCH')
                                        <x-button type="submit" variant="success" class="w-full">Completar servicio</x-button>
                                    </form>
                                @endif
                                @if ($cita->cliente && auth()->user()->can('view', $cita->cliente))
                                    <x-button :href="route('clientes.show', $cita->cliente->cliente_id)" variant="secondary">Ver cliente</x-button>
                                @endif
                            </div>
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-line-strong px-4 py-10 text-center">
                            <p class="font-medium text-ink">No tienes citas asignadas para hoy</p>
                            <p class="mt-1 text-sm text-ink-muted">Las citas aparecerán aquí cuando estén asignadas a tu perfil.</p>
                        </div>
                    @endforelse
                </div>
            </x-card>

            <x-card padding="sm">
                <div class="mb-4 flex items-center justify-between gap-4 px-2 pt-2">
                    <div>
                        <h2 class="text-lg">Próximas citas</h2>
                        <p class="text-sm text-ink-muted">Tus citas futuras asignadas</p>
                    </div>
                    <x-button :href="route('citas.index')" variant="secondary" size="sm">Ver todas</x-button>
                </div>
                <div class="space-y-3">
                    @forelse ($proximasCitas as $cita)
                        <a href="{{ route('citas.show', $cita->citas_id) }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line p-4 transition hover:border-primary">
                            <div class="min-w-0">
                                <p class="font-medium text-ink">{{ $cita->cliente?->usuario?->nombre }} {{ $cita->cliente?->usuario?->apellido }}</p>
                                <p class="text-sm text-ink-muted">{{ $cita->servicio?->nombre ?? 'Servicio' }} · {{ $cita->fecha->format('d/m/Y') }} · {{ substr((string) $cita->hora, 0, 5) }}</p>
                            </div>
                            <x-status-badge :status="$cita->estado" />
                        </a>
                    @empty
                        <p class="rounded-xl border border-dashed border-line-strong px-4 py-8 text-center text-sm text-ink-muted">No tienes citas futuras asignadas.</p>
                    @endforelse
                </div>
            </x-card>
        </div>

        <x-card>
            <div class="mb-5">
                <h2 class="text-lg">Rendimiento semanal</h2>
                <p class="text-sm text-ink-muted">Servicios completados esta semana</p>
            </div>

            <div class="flex h-44 items-end justify-around gap-2 border-b border-line px-2">
                @foreach ($rendimientoSemana as $dia)
                    @php
                        $altura = $dia['cantidad'] > 0
                            ? max(10, (int) round($dia['cantidad'] / $maximoRendimiento * 100))
                            : 0;
                    @endphp
                    <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">
                        <span class="text-xs tabular-nums text-ink-muted">{{ $dia['cantidad'] }}</span>
                        <div class="w-full max-w-8 rounded-t-lg bg-accent transition-all" style="height: {{ $altura }}%"></div>
                        <span class="text-xs text-ink-muted">{{ $dia['etiqueta'] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 flex items-center justify-between rounded-xl bg-primary-soft px-4 py-3">
                <span class="text-sm text-ink-soft">Total semanal</span>
                <strong class="text-lg text-primary">{{ $totalSemana }} servicios</strong>
            </div>
            <div class="mt-3 flex items-center justify-between rounded-xl bg-subtle px-4 py-3">
                <span class="text-sm text-ink-soft">Ingresos aprobados este mes</span>
                <strong class="text-lg text-success"><x-money :value="$ingresosMes" /></strong>
            </div>
            <p class="mt-2 text-xs text-ink-muted">Solo incluye pagos aprobados de tus citas completadas.</p>
        </x-card>
    </div>
@else
    {{-- ===== INICIO DEL PERSONAL ===== --}}
    <div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ($indicadores as $indicador)
            <a href="{{ $indicador['ruta'] }}" class="rounded-2xl border border-line bg-surface p-5 shadow-sm transition hover:border-primary">
                <p class="text-sm text-ink-muted">{{ $indicador['etiqueta'] }}</p>
                <p class="mt-1 text-3xl font-semibold tabular-nums text-ink">{{ $indicador['valor'] }}</p>
            </a>
        @endforeach
    </div>

    <div class="mb-3 flex items-center justify-between gap-4">
        <h2 class="text-lg">Agenda de hoy</h2>
        @can('create', App\Models\Cita::class)
            <x-button :href="route('citas.create')" size="sm">Agendar cita</x-button>
        @endcan
    </div>
    <x-table label="Citas de hoy">
        <x-slot:head>
            <th scope="col">Hora</th>
            <th scope="col">Cliente</th>
            <th scope="col" class="hidden sm:table-cell">Servicio</th>
            <th scope="col" class="hidden md:table-cell">Atiende</th>
            <th scope="col">Estado</th>
        </x-slot:head>
        @forelse ($citasHoy as $cita)
            <tr>
                <td class="font-medium tabular-nums text-ink">{{ substr((string) $cita->hora, 0, 5) }}</td>
                <td>{{ $cita->cliente?->usuario?->nombre }} {{ $cita->cliente?->usuario?->apellido }}</td>
                <td class="hidden sm:table-cell">{{ $cita->servicio?->nombre }}</td>
                <td class="hidden md:table-cell">{{ $cita->empleado?->nombre }}</td>
                <td><x-status-badge :status="$cita->estado" /></td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-10 text-center text-ink-muted">No hay citas agendadas para hoy.</td></tr>
        @endforelse
    </x-table>
@endif
@endsection
