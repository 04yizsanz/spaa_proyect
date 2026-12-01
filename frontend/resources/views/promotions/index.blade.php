@extends('layouts.app')

@section('title', 'Promociones')

@section('content')
<x-page-header title="Promociones" subtitle="Ofertas vigentes administradas por Asha Spa." />

@if ($promociones->isEmpty())
    <x-card><x-empty-state title="No hay promociones vigentes" message="Vuelve a consultar más adelante." /></x-card>
@else
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($promociones as $promocion)
            <article class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
                <span class="inline-flex rounded-full bg-primary-soft px-3 py-1 text-sm font-semibold text-primary">{{ $promocion->porcentaje_descuento }}% de descuento</span>
                <h2 class="mt-4 font-serif text-xl">{{ $promocion->titulo }}</h2>
                <p class="mt-2 text-sm text-ink-soft">{{ $promocion->descripcion ?: 'Descuento aplicado automáticamente al facturar durante su vigencia.' }}</p>
                <p class="mt-4 text-sm font-medium text-ink">
                    {{ $promocion->servicio_id === null ? 'Todos los servicios' : ($promocion->servicio?->nombre ?? 'Servicio no disponible') }}
                </p>
                <p class="mt-1 text-xs text-ink-muted">Válida del {{ $promocion->fecha_inicio->format('d/m/Y') }} al {{ $promocion->fecha_fin->format('d/m/Y') }}</p>
                @if ($promocion->servicio)
                    <x-button :href="route('servicios.show', $promocion->servicio->servicio_id)" class="mt-5 w-full">Ver servicio</x-button>
                @else
                    <x-button :href="route('servicios.index')" class="mt-5 w-full">Explorar servicios</x-button>
                @endif
            </article>
        @endforeach
    </div>
    @if ($promociones->hasPages())
        <div class="mt-5">{{ $promociones->links() }}</div>
    @endif
@endif
@endsection
