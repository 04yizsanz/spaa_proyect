@extends('layouts.app')

@section('title', 'Cita #' . $cita->codigo_cita)

@section('content')
<x-page-header :title="'Cita #' . $cita->codigo_cita" subtitle="Detalles de la cita" :back="route('citas.index')">
    @if ($cita->estado === 'pendiente')
        @can('cambiarEstado', [$cita, 'confirmada'])
            <form method="POST" action="{{ route('citas.confirmar', $cita->citas_id) }}">
                @csrf
                @method('PATCH')
                <x-button type="submit" variant="success">Confirmar cita</x-button>
            </form>
        @endcan
        @can('cambiarEstado', [$cita, 'rechazada'])
            <form method="POST" action="{{ route('citas.rechazar', $cita->citas_id) }}"
                  onsubmit="return confirm('¿Rechazar esta solicitud de cita?')">
                @csrf
                @method('PATCH')
                <x-button type="submit" variant="danger">Rechazar solicitud</x-button>
            </form>
        @endcan
    @endif
    @can('update', $cita)
        <x-button :href="route('citas.edit', $cita->citas_id)" variant="secondary">Reprogramar</x-button>
    @endcan
    @can('cancelar', $cita)
        <form method="POST" action="{{ route('citas.cancelar', $cita->citas_id) }}" onsubmit="return confirm('¿Cancelar esta cita?')">
            @csrf @method('PATCH')
            <x-button type="submit" variant="danger">Cancelar cita</x-button>
        </form>
    @endcan
</x-page-header>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <x-card class="lg:col-span-2">
        <h2 class="mb-4 text-lg">Resumen del servicio</h2>
        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-detail label="Servicio">{{ $cita->servicio?->nombre ?? '—' }}</x-detail>
            <x-detail label="Estado"><x-status-badge :status="$cita->estado" /></x-detail>
            <x-detail label="Fecha">{{ $cita->fecha?->format('d/m/Y') ?? '—' }}</x-detail>
            <x-detail label="Hora">{{ substr((string) $cita->hora, 0, 5) }}</x-detail>
            <x-detail label="Profesional">{{ $cita->empleado?->nombre }} {{ $cita->empleado?->apellido }}</x-detail>
            <x-detail label="Duración">{{ $cita->servicio?->duracion_min ?? '—' }} min</x-detail>
            <x-detail label="Precio"><x-money :value="$cita->servicio?->precio ?? 0" /></x-detail>
        </dl>
        @if (auth()->user()->esCliente() && $cita->estado === 'rechazada')
            <div class="mt-5 rounded-xl border border-danger/30 bg-danger-soft p-4 text-sm text-danger">
                Esta solicitud fue rechazada. Puedes revisar otras fechas u horarios para solicitar una nueva cita.
            </div>
        @endif
        @if (auth()->user()->esCliente() && $cita->pagosAprobados->isNotEmpty() && in_array($cita->estado, ['pendiente', 'confirmada'], true))
            <div class="mt-5 rounded-xl border border-warning/30 bg-warning-soft p-4 text-sm text-warning">
                Esta cita tiene un pago aprobado. Para gestionar una cancelación, comunícate directamente con el spa.
            </div>
        @endif
    </x-card>

    @if ($cita->estado === 'completada' && auth()->user()->esCliente())
        <x-card>
            <h2 class="mb-3 text-lg">Tu experiencia</h2>
            @if ($cita->calificacion)
                <p class="font-medium text-primary">{{ $cita->calificacion->puntaje }} de 5 estrellas</p>
                @if ($cita->calificacion->comentario)
                    <p class="mt-2 text-sm text-ink-soft">{{ $cita->calificacion->comentario }}</p>
                @endif
            @else
                <form method="POST" action="{{ route('citas.calificar', $cita->citas_id) }}" class="space-y-4">
                    @csrf
                    <label class="block text-sm text-ink-muted" for="puntaje">Calificación</label>
                    <select id="puntaje" name="puntaje" class="campo w-full" required>
                        <option value="">Selecciona</option>
                        @foreach (range(5, 1) as $puntaje)
                            <option value="{{ $puntaje }}">{{ $puntaje }} de 5</option>
                        @endforeach
                    </select>
                    <label class="block text-sm text-ink-muted" for="comentario">Comentario (opcional)</label>
                    <textarea id="comentario" name="comentario" class="campo w-full" rows="3" maxlength="1000"></textarea>
                    <x-button type="submit">Enviar calificación</x-button>
                </form>
            @endif
        </x-card>
    @endif
</div>
@endsection
