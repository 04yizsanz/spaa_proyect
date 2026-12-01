@extends('layouts.app')

@section('title', 'Mi historial')

@section('content')
<x-page-header title="Mi historial" subtitle="Tus servicios completados y experiencias registradas.">
    <x-button :href="route('citas.create')" variant="secondary">Agendar cita</x-button>
</x-page-header>

<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
    <x-card>
        <p class="text-sm text-ink-muted">Servicios completados</p>
        <p class="mt-2 text-3xl font-semibold tabular-nums text-ink">{{ $cantidadCompletadas }}</p>
    </x-card>
    <x-card>
        <p class="text-sm text-ink-muted">Pagos aprobados</p>
        <p class="mt-2 text-2xl font-semibold text-ink"><x-money :value="$gastoAprobado" /></p>
    </x-card>
    <x-card>
        <p class="text-sm text-ink-muted">Tu calificación promedio</p>
        <p class="mt-2 text-3xl font-semibold tabular-nums text-ink">{{ $calificacionPromedio === null ? '—' : number_format((float) $calificacionPromedio, 1) }}</p>
        @if ($calificacionPromedio === null)
            <p class="mt-1 text-xs text-ink-muted">Aún no has calificado servicios.</p>
        @endif
    </x-card>
</div>

<div class="space-y-3">
    @forelse ($citas as $cita)
        <article class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">{{ $cita->fecha?->format('d/m/Y') }} · {{ substr((string) $cita->hora, 0, 5) }}</p>
                    <h2 class="mt-1 font-serif text-xl">{{ $cita->servicio?->nombre ?? 'Servicio' }}</h2>
                    <p class="text-sm text-ink-muted">Con {{ $cita->empleado?->nombre }} {{ $cita->empleado?->apellido }}</p>
                    @if ($cita->calificacion)
                        <p class="mt-2 text-sm text-primary">Tu calificación: {{ $cita->calificacion->puntaje }}/5</p>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold text-ink"><x-money :value="$cita->servicio?->precio ?? 0" /></span>
                    <x-button :href="route('citas.show', $cita->citas_id)" variant="secondary" size="sm">Ver detalles</x-button>
                    <x-button :href="route('citas.create', ['servicio_id' => $cita->servicio_id])" size="sm">Reservar de nuevo</x-button>
                </div>
            </div>
        </article>
    @empty
        <x-card>
            <x-empty-state title="Todavía no tienes servicios completados" message="Tus citas finalizadas aparecerán aquí." action="Explorar servicios" :href="route('servicios.index')" />
        </x-card>
    @endforelse
</div>

@if ($citas->hasPages())
    <div class="mt-5">{{ $citas->withQueryString()->links() }}</div>
@endif
@endsection
