@extends('layouts.app')

@section('title', 'Citas')

@section('content')
@php
    $esCliente = auth()->user()->esCliente();
    $esEmpleadoAgenda = auth()->user()->esEmpleadoAgenda();
@endphp

<x-page-header :title="$esCliente ? 'Mis citas' : ($esEmpleadoAgenda ? 'Citas asignadas' : 'Agenda de citas')"
               :subtitle="$esCliente ? 'Consulta, agenda o cancela tus citas.' : ($esEmpleadoAgenda ? 'Consulta las citas asignadas a tu perfil.' : 'Consulta y filtra las citas del spa.')">
    @can('create', App\Models\Cita::class)
        <x-button :href="route('citas.create')">Agendar cita</x-button>
    @endcan
</x-page-header>

{{-- Filtros por GET: la URL refleja la búsqueda y se puede compartir --}}
<x-search-bar :action="route('citas.index')" :placeholder="null">
    <label for="filtro-fecha" class="sr-only">Fecha</label>
    <input id="filtro-fecha" type="date" name="fecha" value="{{ $filtroFecha }}" class="campo sm:w-48">
    <label for="filtro-estado" class="sr-only">Estado</label>
    <select id="filtro-estado" name="estado" class="campo sm:w-48">
        <option value="">Todos los estados</option>
        @foreach ($estados as $valor => $texto)
            <option value="{{ $valor }}" @selected($filtroEstado === $valor)>{{ $texto }}</option>
        @endforeach
    </select>
</x-search-bar>

@if ($citas->isEmpty())
    <x-card>
        <x-empty-state
            :title="$esEmpleadoAgenda ? 'No tienes citas asignadas' : 'No hay citas para mostrar'"
            :message="($filtroFecha || $filtroEstado) ? 'Prueba con otra fecha o estado.' : ($esEmpleadoAgenda ? 'Las citas aparecerán aquí cuando estén asignadas a tu perfil.' : 'Cuando se agenden citas, aparecerán aquí.')"
            :action="auth()->user()->can('create', App\Models\Cita::class) ? 'Agendar cita' : null"
            :href="route('citas.create')" />
    </x-card>
@elseif ($esCliente)
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2" aria-label="Mis citas">
        @foreach ($citas as $cita)
            <article class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Cita #{{ $cita->codigo_cita }}</p>
                        <h2 class="mt-1 font-serif text-xl">{{ $cita->servicio?->nombre ?? 'Servicio' }}</h2>
                    </div>
                    <x-status-badge :status="$cita->estado" />
                </div>
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-ink-muted">Fecha</dt><dd class="font-medium text-ink">{{ $cita->fecha?->format('d/m/Y') }}</dd></div>
                    <div><dt class="text-ink-muted">Hora</dt><dd class="font-medium text-ink">{{ substr((string) $cita->hora, 0, 5) }}</dd></div>
                    <div><dt class="text-ink-muted">Profesional</dt><dd class="font-medium text-ink">{{ $cita->empleado?->nombre }} {{ $cita->empleado?->apellido }}</dd></div>
                    <div><dt class="text-ink-muted">Precio</dt><dd class="font-medium text-ink"><x-money :value="$cita->servicio?->precio ?? 0" /></dd></div>
                </dl>
                <div class="mt-5 flex flex-wrap gap-2 border-t border-line pt-4">
                    <x-button :href="route('citas.show', $cita->citas_id)" variant="secondary" size="sm">Ver detalles</x-button>
                    @can('update', $cita)
                        <x-button :href="route('citas.edit', $cita->citas_id)" variant="secondary" size="sm">Reprogramar</x-button>
                    @endcan
                    @can('cancelar', $cita)
                        <form method="POST" action="{{ route('citas.cancelar', $cita->citas_id) }}" onsubmit="return confirm('¿Cancelar esta cita?')">
                            @csrf @method('PATCH')
                            <x-button type="submit" variant="danger" size="sm">Cancelar</x-button>
                        </form>
                    @elseif ($cita->pagosAprobados->isNotEmpty() && in_array($cita->estado, ['pendiente', 'confirmada'], true))
                        <p class="self-center text-xs text-warning">Pago aprobado: para cancelar, contacta al spa.</p>
                    @endcan
                </div>
                @if ($cita->estado === 'completada')
                    <div class="mt-4 border-t border-line pt-4">
                        @if ($cita->calificacion)
                            <p class="text-sm text-ink-muted">Calificada: {{ $cita->calificacion->puntaje }}/5</p>
                        @else
                            <form method="POST" action="{{ route('citas.calificar', $cita->citas_id) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                <div class="min-w-40 flex-1">
                                    <label for="puntaje-{{ $cita->citas_id }}" class="mb-1 block text-xs text-ink-muted">Calificar servicio</label>
                                    <select id="puntaje-{{ $cita->citas_id }}" name="puntaje" class="campo w-full" required>
                                        <option value="">Selecciona</option>
                                        @foreach (range(5, 1) as $puntaje)
                                            <option value="{{ $puntaje }}">{{ $puntaje }} de 5</option>
                                        @endforeach
                                    </select>
                                </div>
                                <x-button type="submit" size="sm">Enviar</x-button>
                            </form>
                        @endif
                    </div>
                @endif
            </article>
        @endforeach
    </div>
    @if ($citas->hasPages())
        <div class="mt-4">{{ $citas->withQueryString()->links() }}</div>
    @endif
@else
    @if ($esEmpleadoAgenda)
        <div class="space-y-3" aria-label="Citas asignadas">
            @foreach ($citas as $cita)
                <article class="rounded-xl border border-line bg-surface p-4 shadow-sm">
                    <div class="flex flex-wrap items-start gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary-soft font-semibold text-primary" aria-hidden="true">
                            {{ mb_substr($cita->cliente?->usuario?->nombre ?? '?', 0, 1) }}{{ mb_substr($cita->cliente?->usuario?->apellido ?? '', 0, 1) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="font-serif text-lg">{{ $cita->cliente?->usuario?->nombre }} {{ $cita->cliente?->usuario?->apellido }}</h2>
                                <x-status-badge :status="$cita->estado" />
                            </div>
                            <p class="text-sm text-ink-muted">{{ $cita->cliente?->usuario?->telefono ?? 'Sin teléfono registrado' }}</p>
                            <p class="mt-3 font-medium text-ink">{{ $cita->servicio?->nombre ?? 'Servicio' }}</p>
                            <p class="text-sm text-ink-muted">
                                {{ $cita->fecha?->format('d/m/Y') }} · {{ substr((string) $cita->hora, 0, 5) }} · {{ $cita->servicio?->duracion_min ?? '—' }} min
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($cita->estado === 'confirmada')
                            @can('cambiarEstadoServicio', [$cita, 'en_proceso'])
                                <form method="POST" action="{{ route('citas.iniciar-servicio', $cita->citas_id) }}" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" class="w-full">Iniciar servicio</x-button>
                                </form>
                            @endcan
                        @elseif ($cita->estado === 'en_proceso')
                            @can('cambiarEstadoServicio', [$cita, 'completada'])
                                <form method="POST" action="{{ route('citas.completar-servicio', $cita->citas_id) }}" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" variant="success" class="w-full">Completar servicio</x-button>
                                </form>
                            @endcan
                        @endif
                        @if ($cita->cliente && auth()->user()->can('view', $cita->cliente))
                            <x-button :href="route('clientes.show', $cita->cliente->cliente_id)" variant="secondary">Ver cliente</x-button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        @if ($citas->hasPages())
            <div class="mt-4">{{ $citas->withQueryString()->links() }}</div>
        @endif
    @else
        <x-table label="Lista de citas" :paginator="$citas">
            <x-slot:head>
                <th scope="col">Fecha y hora</th>
                @unless ($esCliente) <th scope="col">Cliente</th> @endunless
                <th scope="col" class="hidden sm:table-cell">Servicio</th>
                <th scope="col" class="hidden md:table-cell">Atiende</th>
                <th scope="col">Estado</th>
                <th scope="col"><span class="sr-only">Acciones</span></th>
            </x-slot:head>
            @foreach ($citas as $cita)
                <tr>
                    <td class="whitespace-nowrap">
                        <span class="font-medium tabular-nums text-ink">{{ $cita->fecha?->format('d/m/Y') }}</span>
                        <span class="block text-xs tabular-nums text-ink-muted">{{ substr((string) $cita->hora, 0, 5) }} · #{{ $cita->codigo_cita }}</span>
                    </td>
                    @unless ($esCliente)
                        <td>{{ $cita->cliente?->usuario?->nombre }} {{ $cita->cliente?->usuario?->apellido }}</td>
                    @endunless
                    <td class="hidden sm:table-cell">{{ $cita->servicio?->nombre ?? '—' }}</td>
                    <td class="hidden md:table-cell">{{ $cita->empleado ? $cita->empleado->nombre . ' ' . $cita->empleado->apellido : '—' }}</td>
                    <td><x-status-badge :status="$cita->estado" /></td>
                    <td class="text-right whitespace-nowrap">
                        @if ($cita->estado === 'pendiente')
                            @can('cambiarEstado', [$cita, 'confirmada'])
                                <form method="POST" action="{{ route('citas.confirmar', $cita->citas_id) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" variant="success" size="sm">Confirmar cita</x-button>
                                </form>
                            @endcan
                            @can('cambiarEstado', [$cita, 'rechazada'])
                                <form method="POST" action="{{ route('citas.rechazar', $cita->citas_id) }}" class="inline"
                                      onsubmit="return confirm('¿Rechazar esta solicitud de cita?')">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" variant="danger" size="sm">Rechazar</x-button>
                                </form>
                            @endcan
                        @endif
                        @can('update', $cita)
                            <x-button :href="route('citas.edit', $cita->citas_id)" variant="secondary" size="sm">Editar</x-button>
                            @if ($esCliente && $cita->estado === 'pendiente')
                                <form method="POST" action="{{ route('citas.cancelar', $cita->citas_id) }}" class="inline"
                                      onsubmit="return confirm('¿Cancelar esta cita?')">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-fantasma text-danger">Cancelar</button>
                                </form>
                            @endif
                        @endcan
                        @if ($esCliente && $cita->estado === 'completada')
                            @if ($cita->calificacion)
                                <span class="text-xs text-ink-muted">Calificada: {{ $cita->calificacion->puntaje }}/5</span>
                            @else
                                <form method="POST" action="{{ route('citas.calificar', $cita->citas_id) }}" class="inline-flex items-center gap-2">
                                    @csrf
                                    <label class="sr-only" for="puntaje-{{ $cita->citas_id }}">Calificar servicio</label>
                                    <select id="puntaje-{{ $cita->citas_id }}" name="puntaje" class="campo w-36" required>
                                        <option value="">Calificar servicio</option>
                                        @foreach (range(5, 1) as $puntaje)
                                            <option value="{{ $puntaje }}">{{ $puntaje }} de 5</option>
                                        @endforeach
                                    </select>
                                    <x-button type="submit" size="sm">Enviar</x-button>
                                </form>
                            @endif
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
@endif
@endsection
