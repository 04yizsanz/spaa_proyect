@extends('layouts.app')

@section('title', $esAdministrador ? 'Solicitudes de cambio' : 'Mis solicitudes')

@section('content')
<x-page-header :title="$esAdministrador ? 'Solicitudes de cambio' : 'Mis solicitudes'"
               :subtitle="$esAdministrador ? 'Revisa las peticiones del personal. Aprobar o rechazar no aplica cambios automáticamente.' : 'Consulta el estado y la respuesta a tus peticiones.'">
    @unless ($esAdministrador)
        <x-button :href="route('cambios.create')">Solicitar cambio</x-button>
    @endunless
</x-page-header>

@if ($solicitudes->isEmpty())
    <x-card>
        <x-empty-state
            :title="$esAdministrador ? 'No hay solicitudes pendientes' : 'Todavía no has enviado solicitudes'"
            :message="$esAdministrador ? 'Cuando el personal envíe una petición, aparecerá aquí.' : 'Envía una solicitud si necesitas un cambio relacionado con tu trabajo.'"
            :action="$esAdministrador ? null : 'Crear solicitud'"
            :href="$esAdministrador ? null : route('cambios.create')" />
    </x-card>
@else
    <div class="space-y-4">
        @foreach ($solicitudes as $solicitud)
            <article class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg">{{ \App\Models\SolicitudCambio::TIPOS[$solicitud->tipo] }}</h2>
                        <p class="mt-1 text-sm text-ink-muted">
                            @if ($esAdministrador)
                                {{ $solicitud->empleado?->nombre }} {{ $solicitud->empleado?->apellido }} · {{ ucfirst($solicitud->empleado?->rol ?? '') }}
                            @else
                                Enviada {{ $solicitud->created_at?->format('d/m/Y H:i') }}
                            @endif
                        </p>
                    </div>
                    <x-status-badge :status="$solicitud->estado" />
                </div>

                @if ($solicitud->fecha_inicio || $solicitud->fecha_fin)
                    <p class="mt-3 text-sm text-ink-soft">
                        Fechas: {{ $solicitud->fecha_inicio?->format('d/m/Y') ?? '—' }} a {{ $solicitud->fecha_fin?->format('d/m/Y') ?? ($solicitud->fecha_inicio?->format('d/m/Y') ?? '—') }}
                    </p>
                @endif
                @if ($solicitud->empleadoObjetivo)
                    <p class="mt-2 text-sm text-ink-soft">Intercambio solicitado con: {{ $solicitud->empleadoObjetivo->nombre }} {{ $solicitud->empleadoObjetivo->apellido }}</p>
                @endif
                @if ($solicitud->cita)
                    <p class="mt-2 text-sm text-ink-soft">
                        Cita #{{ $solicitud->cita->codigo_cita }} · {{ $solicitud->cita->servicio?->nombre }}
                    </p>
                @endif
                <p class="mt-3 font-medium text-ink">{{ $solicitud->motivo }}</p>
                @if ($solicitud->detalles)
                    <p class="mt-1 whitespace-pre-line text-sm text-ink-soft">{{ $solicitud->detalles }}</p>
                @endif
                @if ($solicitud->respuesta_admin)
                    <div class="mt-4 rounded-xl bg-subtle px-4 py-3 text-sm">
                        <p class="font-medium text-ink">Respuesta del administrador</p>
                        <p class="mt-1 whitespace-pre-line text-ink-soft">{{ $solicitud->respuesta_admin }}</p>
                    </div>
                @endif

                @if ($esAdministrador && $solicitud->estado === 'pendiente')
                    <form method="POST" action="{{ route('cambios.revisar', $solicitud->solicitud_id) }}" class="mt-4 space-y-3 border-t border-line pt-4">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="etiqueta" for="respuesta-{{ $solicitud->solicitud_id }}">Respuesta (opcional)</label>
                            <textarea class="campo mt-1" id="respuesta-{{ $solicitud->solicitud_id }}" name="respuesta_admin" rows="2" maxlength="1000"></textarea>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <x-button type="submit" name="estado" value="aprobada" variant="success">Aprobar</x-button>
                            <x-button type="submit" name="estado" value="rechazada" variant="danger">Rechazar</x-button>
                        </div>
                    </form>
                @elseif ($solicitud->revisor)
                    <p class="mt-3 text-xs text-ink-muted">
                        Revisada por {{ $solicitud->revisor->nombre }} · {{ $solicitud->revisado_at?->format('d/m/Y H:i') }}
                    </p>
                @endif
            </article>
        @endforeach
    </div>

    @if ($solicitudes->hasPages())
        <div class="mt-4">{{ $solicitudes->links() }}</div>
    @endif
@endif
@endsection
