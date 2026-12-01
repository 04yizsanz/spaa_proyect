@extends('layouts.app')

@section('title', 'Solicitar cambio')

@section('content')
<x-page-header title="Solicitar cambio" subtitle="Envía una petición formal al administrador. La aprobación no modifica automáticamente tu agenda o tus datos." />

<x-card class="max-w-3xl">
    <form method="POST" action="{{ route('cambios.store') }}" class="space-y-5">
        @csrf

        <div>
            <label class="etiqueta" for="tipo">Tipo de solicitud</label>
            <select class="campo mt-1" id="tipo" name="tipo" required>
                <option value="">Selecciona el tipo</option>
                @foreach ($tipos as $valor => $texto)
                    <option value="{{ $valor }}" @selected(old('tipo') === $valor)>{{ $texto }}</option>
                @endforeach
            </select>
            @error('tipo') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="etiqueta" for="fecha_inicio">Fecha de inicio</label>
                <input class="campo mt-1" id="fecha_inicio" name="fecha_inicio" type="date" value="{{ old('fecha_inicio') }}">
                @error('fecha_inicio') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="etiqueta" for="fecha_fin">Fecha de fin (si aplica)</label>
                <input class="campo mt-1" id="fecha_fin" name="fecha_fin" type="date" value="{{ old('fecha_fin') }}">
                @error('fecha_fin') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="etiqueta" for="empleado_objetivo_id">Empleado para intercambio (si aplica)</label>
            <select class="campo mt-1" id="empleado_objetivo_id" name="empleado_objetivo_id">
                <option value="">No aplica</option>
                @foreach ($empleados as $otroEmpleado)
                    <option value="{{ $otroEmpleado->empleado_id }}" @selected(old('empleado_objetivo_id') == $otroEmpleado->empleado_id)>
                        {{ $otroEmpleado->nombre }} {{ $otroEmpleado->apellido }} · {{ ucfirst($otroEmpleado->rol) }}
                    </option>
                @endforeach
            </select>
            @error('empleado_objetivo_id') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="etiqueta" for="citas_id">Cita relacionada (si aplica)</label>
            <select class="campo mt-1" id="citas_id" name="citas_id">
                <option value="">No aplica</option>
                @foreach ($citas as $cita)
                    <option value="{{ $cita->citas_id }}" @selected(old('citas_id') == $cita->citas_id)>
                        {{ $cita->fecha?->format('d/m/Y') }} · {{ substr((string) $cita->hora, 0, 5) }} · {{ $cita->cliente?->usuario?->nombre }} · {{ $cita->servicio?->nombre }}
                    </option>
                @endforeach
            </select>
            @error('citas_id') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="etiqueta" for="motivo">Motivo</label>
            <input class="campo mt-1" id="motivo" name="motivo" value="{{ old('motivo') }}" maxlength="500" required>
            @error('motivo') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="etiqueta" for="detalles">Detalles adicionales</label>
            <textarea class="campo mt-1" id="detalles" name="detalles" rows="4" maxlength="2000">{{ old('detalles') }}</textarea>
            @error('detalles') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-wrap gap-2">
            <x-button type="submit">Enviar solicitud</x-button>
            <x-button :href="route('cambios.index')" variant="secondary">Volver a mis solicitudes</x-button>
        </div>
    </form>
</x-card>
@endsection
