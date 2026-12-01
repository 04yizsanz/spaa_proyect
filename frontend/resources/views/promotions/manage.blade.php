@extends('layouts.app')

@section('title', 'Administrar promociones')

@section('content')
<x-page-header title="Administrar promociones" subtitle="Los descuentos vigentes se aplican automáticamente al agregar servicios a una factura.">
    <x-button :href="route('promociones.create')">Nueva promoción</x-button>
</x-page-header>

<x-table label="Promociones">
    <x-slot:head>
        <th scope="col">Promoción</th>
        <th scope="col">Servicio</th>
        <th scope="col">Descuento</th>
        <th scope="col">Vigencia</th>
        <th scope="col">Estado</th>
        <th scope="col"><span class="sr-only">Acciones</span></th>
    </x-slot:head>
    @forelse ($promociones as $promocion)
        <tr>
            <td>
                <span class="font-medium text-ink">{{ $promocion->titulo }}</span>
                @if ($promocion->descripcion)<span class="block max-w-xs truncate text-xs text-ink-muted">{{ $promocion->descripcion }}</span>@endif
            </td>
            <td>{{ $promocion->servicio_id === null ? 'General' : ($promocion->servicio?->nombre ?? 'Servicio no disponible') }}</td>
            <td>{{ $promocion->porcentaje_descuento }}%</td>
            <td class="whitespace-nowrap text-sm">{{ $promocion->fecha_inicio->format('d/m/Y') }} – {{ $promocion->fecha_fin->format('d/m/Y') }}</td>
            <td><x-status-badge :status="$promocion->activo" /></td>
            <td class="text-right whitespace-nowrap">
                <x-button :href="route('promociones.edit', $promocion->promocion_id)" variant="secondary" size="sm">Editar</x-button>
                @if ($promocion->activo)
                    <form method="POST" action="{{ route('promociones.destroy', $promocion->promocion_id) }}" class="inline" onsubmit="return confirm('¿Desactivar esta promoción?')">
                        @csrf @method('DELETE')
                        <x-button type="submit" variant="danger" size="sm">Desactivar</x-button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="py-8 text-center text-ink-muted">Aún no hay promociones registradas.</td></tr>
    @endforelse
</x-table>
@if ($promociones->hasPages())
    <div class="mt-5">{{ $promociones->links() }}</div>
@endif
@endsection
