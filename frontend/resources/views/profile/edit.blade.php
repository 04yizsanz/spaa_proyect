@extends('layouts.app')

@section('title', 'Mi perfil')

@section('content')
<x-page-header title="Mi perfil" subtitle="Administra tu foto de perfil y consulta tus datos de cuenta." />

<div class="grid items-start gap-6 lg:grid-cols-3">
    <x-card class="lg:col-span-2">
        <form method="POST" action="{{ route('perfil.foto.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="flex flex-col items-center gap-5 sm:flex-row">
                <x-user-avatar :user="$usuario" size="h-24 w-24 text-2xl" />
                <div class="w-full">
                    <label class="etiqueta" for="avatar">Foto de perfil</label>
                    <input class="campo mt-1" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" required>
                    <p class="mt-2 text-xs text-ink-muted">Formatos JPG, PNG o WebP; máximo 2 MB y 2048 x 2048 píxeles.</p>
                    @error('avatar') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button type="submit">Guardar foto</x-button>
                <x-button :href="route('home')" variant="secondary">Volver</x-button>
            </div>
        </form>
    </x-card>

    <x-card>
        <h2 class="text-lg">Datos de cuenta</h2>
        <dl class="mt-4 space-y-3 text-sm">
            <div><dt class="text-ink-muted">Nombre</dt><dd class="font-medium text-ink">{{ $usuario->nombre }} {{ $usuario->apellido }}</dd></div>
            <div><dt class="text-ink-muted">Correo</dt><dd class="break-all font-medium text-ink">{{ $usuario->email }}</dd></div>
            <div><dt class="text-ink-muted">Perfil</dt><dd class="font-medium text-ink">{{ $usuario->rol?->nombre }}</dd></div>
        </dl>
        @if ($usuario->esCliente() && $usuario->cliente)
            <x-button :href="route('clientes.edit', $usuario->cliente->cliente_id)" variant="secondary" class="mt-4">Editar datos personales</x-button>
        @endif
    </x-card>

    @if ($empleado)
        <x-card class="lg:col-span-3">
            <h2 class="text-lg">Datos de contacto</h2>
            <p class="mb-5 text-sm text-ink-muted">Los datos laborales los administra el spa.</p>
            <form method="POST" action="{{ route('perfil.update') }}" class="space-y-5">
                @csrf
                @method('PUT')
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="etiqueta" for="nombre">Nombre</label>
                        <input class="campo mt-1" id="nombre" name="nombre" value="{{ old('nombre', $usuario->nombre) }}" required maxlength="80">
                        @error('nombre') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="etiqueta" for="apellido">Apellido</label>
                        <input class="campo mt-1" id="apellido" name="apellido" value="{{ old('apellido', $usuario->apellido) }}" required maxlength="80">
                        @error('apellido') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="etiqueta" for="email">Correo electrónico</label>
                        <input class="campo mt-1" id="email" name="email" type="email" value="{{ old('email', $usuario->email) }}" required maxlength="150">
                        @error('email') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="etiqueta" for="telefono">Teléfono</label>
                        <input class="campo mt-1" id="telefono" name="telefono" type="tel" value="{{ old('telefono', $usuario->telefono) }}" maxlength="20">
                        @error('telefono') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-button type="submit">Guardar datos de contacto</x-button>
                </div>
            </form>
            <dl class="mt-6 grid gap-3 border-t border-line pt-5 text-sm sm:grid-cols-3">
                <div><dt class="text-ink-muted">Cargo</dt><dd class="font-medium text-ink">{{ ucfirst($empleado->rol) }}</dd></div>
                <div><dt class="text-ink-muted">Fecha de ingreso</dt><dd class="font-medium text-ink">{{ $empleado->fecha_contratacion?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-ink-muted">Disponibilidad</dt><dd class="font-medium text-ink">{{ $empleado->disponibilidad ? 'Disponible' : 'No disponible' }}</dd></div>
            </dl>
            <p class="mt-4 text-xs text-ink-muted">Para modificar tu cargo, disponibilidad u otros datos laborales, envía una solicitud de cambio.</p>
        </x-card>
    @endif
</div>
@endsection
