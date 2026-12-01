@extends('layouts.app')

@section('title', 'Mis favoritos')

@section('content')
<x-page-header title="Mis favoritos" subtitle="Guarda servicios y profesionales para encontrarlos fácilmente." />

<div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-2">
    <x-card>
        <x-slot:header><h2 class="text-lg">Servicios favoritos</h2></x-slot:header>
        <div class="space-y-3">
            @forelse ($serviciosFavoritos as $favorito)
                <article class="flex items-center justify-between gap-3 rounded-xl border border-line p-4">
                    <div>
                        @if ($favorito->servicio && $favorito->servicio->activo)
                            <a class="font-medium text-ink hover:text-primary" href="{{ route('servicios.show', $favorito->servicio->servicio_id) }}">{{ $favorito->servicio->nombre }}</a>
                            <p class="text-sm text-ink-muted"><x-money :value="$favorito->servicio->precio" /> · {{ $favorito->servicio->duracion_min }} min</p>
                        @else
                            <p class="font-medium text-ink">{{ $favorito->servicio?->nombre ?? 'Servicio no disponible' }}</p>
                            <p class="text-sm text-ink-muted">Ya no está disponible en el catálogo.</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('favoritos.servicios.destroy', $favorito->servicio_id) }}">
                        @csrf @method('DELETE')
                        <x-button type="submit" variant="secondary" size="sm">Quitar</x-button>
                    </form>
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-line-strong p-4 text-sm text-ink-muted">Aún no guardas servicios. Puedes agregarlos desde el catálogo.</p>
            @endforelse
        </div>

        @if ($serviciosDisponibles->isNotEmpty())
            <div class="mt-6 border-t border-line pt-5">
                <h3 class="mb-3 text-sm font-semibold text-ink">Explorar servicios</h3>
                <div class="space-y-2">
                    @foreach ($serviciosDisponibles as $servicio)
                        @unless ($serviciosFavoritos->contains(fn ($favorito) => $favorito->servicio_id === $servicio->servicio_id))
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm text-ink-soft">{{ $servicio->nombre }}</span>
                                <form method="POST" action="{{ route('favoritos.servicios.store', $servicio->servicio_id) }}">
                                    @csrf
                                    <x-button type="submit" variant="secondary" size="sm">Agregar</x-button>
                                </form>
                            </div>
                        @endunless
                    @endforeach
                </div>
            </div>
        @endif
    </x-card>

    <x-card>
        <x-slot:header><h2 class="text-lg">Profesionales favoritos</h2></x-slot:header>
        <div class="space-y-3">
            @forelse ($empleadosFavoritos as $favorito)
                <article class="flex items-center justify-between gap-3 rounded-xl border border-line p-4">
                    <div>
                        @if ($favorito->empleado)
                            <p class="font-medium text-ink">{{ $favorito->empleado->nombre }} {{ $favorito->empleado->apellido }}</p>
                            <p class="text-sm capitalize text-ink-muted">{{ $favorito->empleado->rol }}</p>
                        @else
                            <p class="font-medium text-ink">Profesional no disponible</p>
                            <p class="text-sm text-ink-muted">Este perfil ya no está activo.</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('favoritos.profesionales.destroy', $favorito->empleado_id) }}">
                        @csrf @method('DELETE')
                        <x-button type="submit" variant="secondary" size="sm">Quitar</x-button>
                    </form>
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-line-strong p-4 text-sm text-ink-muted">Aún no guardas profesionales favoritos.</p>
            @endforelse
        </div>
        @if ($empleadosDisponibles->isNotEmpty())
            <div class="mt-6 border-t border-line pt-5">
                <h3 class="mb-3 text-sm font-semibold text-ink">Explorar profesionales disponibles</h3>
                <div class="space-y-2">
                    @foreach ($empleadosDisponibles as $empleado)
                        @unless ($empleadosFavoritos->contains(fn ($favorito) => $favorito->empleado_id === $empleado->empleado_id))
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm text-ink-soft">{{ $empleado->nombre }} {{ $empleado->apellido }}</span>
                                <form method="POST" action="{{ route('favoritos.profesionales.store', $empleado->empleado_id) }}">
                                    @csrf
                                    <x-button type="submit" variant="secondary" size="sm">Agregar</x-button>
                                </form>
                            </div>
                        @endunless
                    @endforeach
                </div>
            </div>
        @endif
    </x-card>
</div>
@endsection
