@extends('layouts.app')

@section('title', 'Reportes')

@section('content')
<x-page-header title="Reportes" subtitle="Indicadores calculados a partir de las citas y pagos registrados.">
    <span class="rounded-full bg-primary-soft px-3 py-1.5 text-sm font-medium text-primary">{{ $mesActual }}</span>
</x-page-header>

<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-card padding="sm">
        <p class="text-sm text-ink-muted">Ingresos aprobados este mes</p>
        <p class="mt-2 text-2xl font-semibold tabular-nums text-ink"><x-money :value="$ingresosMes" /></p>
    </x-card>
    <x-card padding="sm">
        <p class="text-sm text-ink-muted">Citas completadas este mes</p>
        <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ $citasCompletadasMes }}</p>
    </x-card>
    <x-card padding="sm">
        <p class="text-sm text-ink-muted">Clientes nuevos este mes</p>
        <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ $clientesNuevosMes }}</p>
    </x-card>
    <x-card padding="sm">
        <p class="text-sm text-ink-muted">Clientes con 2+ citas completadas</p>
        <p class="mt-2 text-2xl font-semibold tabular-nums text-ink">{{ $clientesRecurrentes }}</p>
        <p class="mt-1 text-xs text-ink-muted">Histórico, no es una tasa de retención.</p>
    </x-card>
</div>

<div class="mb-6 grid grid-cols-1 items-start gap-6 xl:grid-cols-2">
    <x-card>
        <x-slot:header>
            <div>
                <h2 class="text-lg">Ingresos aprobados</h2>
                <p class="text-sm text-ink-muted">Últimos seis meses</p>
            </div>
        </x-slot:header>
        <div class="flex h-56 items-end justify-around gap-3 border-b border-line px-2">
            @foreach ($periodos as $periodo)
                @php $altura = $periodo['ingresos'] > 0 ? max(8, (int) round($periodo['ingresos'] / $maximoIngresos * 100)) : 0; @endphp
                <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">
                    <span class="max-w-full truncate text-xs tabular-nums text-ink-muted"><x-money :value="$periodo['ingresos']" /></span>
                    <div class="w-full max-w-12 rounded-t-lg bg-accent" style="height: {{ $altura }}%"></div>
                    <span class="text-xs text-ink-muted">{{ $periodo['etiqueta'] }}</span>
                </div>
            @endforeach
        </div>
        <p class="mt-3 text-xs text-ink-muted">Solo se suman pagos con estado aprobado.</p>
    </x-card>

    <x-card>
        <x-slot:header>
            <div>
                <h2 class="text-lg">Citas completadas</h2>
                <p class="text-sm text-ink-muted">Últimos seis meses</p>
            </div>
        </x-slot:header>
        <div class="flex h-56 items-end justify-around gap-3 border-b border-line px-2">
            @foreach ($periodos as $periodo)
                @php $altura = $periodo['citas'] > 0 ? max(8, (int) round($periodo['citas'] / $maximoCitas * 100)) : 0; @endphp
                <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2">
                    <span class="text-xs tabular-nums text-ink-muted">{{ $periodo['citas'] }}</span>
                    <div class="w-full max-w-12 rounded-t-lg bg-primary" style="height: {{ $altura }}%"></div>
                    <span class="text-xs text-ink-muted">{{ $periodo['etiqueta'] }}</span>
                </div>
            @endforeach
        </div>
        <p class="mt-3 text-xs text-ink-muted">Se excluyen citas canceladas y pendientes.</p>
    </x-card>
</div>

<div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
    <x-card>
        <x-slot:header><h2 class="text-lg">Servicios más solicitados</h2></x-slot:header>
        <div class="space-y-3">
            @forelse ($serviciosPopulares as $servicio)
                <div class="flex items-center justify-between gap-4 border-b border-line pb-3 last:border-0 last:pb-0">
                    <span class="font-medium text-ink">{{ $servicio->nombre }}</span>
                    <span class="rounded-full bg-primary-soft px-2.5 py-1 text-sm font-semibold text-primary">{{ $servicio->citas_count }}</span>
                </div>
            @empty
                <p class="text-sm text-ink-muted">Aún no hay citas completadas este mes.</p>
            @endforelse
        </div>
        <p class="mt-4 text-xs text-ink-muted">Conteo del mes actual.</p>
    </x-card>

    <x-card>
        <x-slot:header><h2 class="text-lg">Personal por citas completadas</h2></x-slot:header>
        <div class="space-y-3">
            @forelse ($empleadosDestacados as $empleado)
                <div class="flex items-center justify-between gap-4 border-b border-line pb-3 last:border-0 last:pb-0">
                    <span class="font-medium text-ink">{{ $empleado->nombre }} {{ $empleado->apellido }}</span>
                    <span class="rounded-full bg-success-soft px-2.5 py-1 text-sm font-semibold text-success">{{ $empleado->citas_count }}</span>
                </div>
            @empty
                <p class="text-sm text-ink-muted">Aún no hay citas completadas este mes.</p>
            @endforelse
        </div>
        <p class="mt-4 text-xs text-ink-muted">Conteo del mes actual, no una calificación de desempeño.</p>
    </x-card>

    <x-card>
        <x-slot:header><h2 class="text-lg">Experiencia del cliente</h2></x-slot:header>
        <p class="text-sm text-ink-muted">Calificación promedio de las citas de este mes</p>
        <p class="mt-3 text-3xl font-semibold tabular-nums text-ink">
            {{ $calificacionPromedio === null ? '—' : number_format((float) $calificacionPromedio, 1) }}
            @if ($calificacionPromedio !== null)<span class="text-base font-normal text-ink-muted">/ 5</span>@endif
        </p>
        @if ($calificacionPromedio === null)
            <p class="mt-2 text-sm text-ink-muted">Todavía no hay calificaciones para este periodo.</p>
        @endif
    </x-card>
</div>

<p class="mt-6 rounded-xl border border-line bg-subtle px-4 py-3 text-sm text-ink-muted">
    Los reportes no muestran gastos, categorías de servicio ni clientes VIP porque esos datos o criterios aún no están definidos en el sistema.
</p>
@endsection
