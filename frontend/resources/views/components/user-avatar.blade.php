@props(['user', 'size' => 'h-9 w-9'])

@php
    $iniciales = mb_substr($user->nombre ?? '', 0, 1).mb_substr($user->apellido ?? '', 0, 1);
@endphp

<span {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary-soft font-semibold text-primary $size"]) }} aria-hidden="true">
    @if ($user->avatar_path)
        <img src="{{ route('perfil.foto') }}" alt="" class="h-full w-full object-cover">
    @else
        {{ $iniciales !== '' ? $iniciales : 'A' }}
    @endif
</span>
