@extends('layouts.app')

@section('title', $promocion->exists ? 'Editar promoción' : 'Nueva promoción')

@section('content')
<x-page-header :title="$promocion->exists ? 'Editar promoción' : 'Nueva promoción'" subtitle="Configura la vigencia y el descuento que se aplicará al facturar." :back="route('promociones.manage')" />

<x-card class="max-w-3xl">
    <form method="POST" action="{{ $promocion->exists ? route('promociones.update', $promocion->promocion_id) : route('promociones.store') }}" class="space-y-5">
        @csrf
        @if ($promocion->exists) @method('PUT') @endif
        <x-form-field name="titulo" label="Nombre de la promoción" :value="$promocion->titulo" :required="true" maxlength="100" />
        <x-form-field name="descripcion" label="Descripción" type="textarea" :value="$promocion->descripcion" />
        <x-form-field name="servicio_id" label="Servicio específico" type="select" placeholder="Aplicar a todos los servicios"
                      :value="$promocion->servicio_id"
                      :options="$servicios->mapWithKeys(fn ($servicio) => [$servicio->servicio_id => $servicio->nombre])->all()" />
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-form-field name="porcentaje_descuento" label="Descuento (%)" type="number" min="1" max="90" :value="$promocion->porcentaje_descuento" :required="true" />
            <x-form-field name="fecha_inicio" label="Desde" type="date" :value="$promocion->fecha_inicio?->toDateString()" :required="true" />
            <x-form-field name="fecha_fin" label="Hasta" type="date" :value="$promocion->fecha_fin?->toDateString()" :required="true" />
        </div>
        <label class="flex items-center gap-2 text-sm text-ink">
            <input type="checkbox" name="activo" value="1" @checked(old('activo', $promocion->activo)) class="rounded border-line-strong text-primary focus:ring-primary">
            Activa
        </label>
        <p class="text-xs text-ink-muted">Si hay varias promociones válidas para un servicio, se aplicará solo el descuento más alto. Las facturas conservarán el porcentaje usado en el momento de agregar el servicio.</p>
        <div class="flex justify-end gap-2 border-t border-line pt-5">
            <x-button :href="route('promociones.manage')" variant="secondary">Volver</x-button>
            <x-button type="submit">Guardar promoción</x-button>
        </div>
    </form>
</x-card>
@endsection
