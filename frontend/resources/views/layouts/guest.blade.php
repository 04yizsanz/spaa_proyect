<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Bienvenida') — Asha Spa</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        .trazo { stroke-dasharray: 1; stroke-dashoffset: 1; animation: dibujar 2.6s ease-out forwards; }
        .trazo-2 { animation-delay: .35s; }
        .trazo-3 { animation-delay: .7s; }
        .rama { transform-box: fill-box; transform-origin: 50% 100%; animation: mecer 7.5s ease-in-out 2.6s infinite alternate; }
        .rama-2 { animation-duration: 9s; animation-delay: 3s; }
        .resplandor { animation: respirar 10s ease-in-out infinite alternate; will-change: transform, opacity; }
        .resplandor-2 { animation-duration: 13s; animation-delay: -6s; }
        .portada-contenido { animation: aparecer .9s ease-out .25s both; }
        .portada-categorias li { animation: caer-categoria 1.25s cubic-bezier(.22, .8, .3, 1.15) both; }
        .portada-categorias li:nth-child(1) { animation-delay: .3s; }
        .portada-categorias li:nth-child(2) { animation-delay: .55s; }
        .portada-categorias li:nth-child(3) { animation-delay: .8s; }
        .portada-categorias li:nth-child(4) { animation-delay: 1.05s; }
        .portada-etiqueta {
            position: relative;
            isolation: isolate;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgb(176 141 87 / .4);
            border-radius: 9999px;
            background: rgb(28 26 23 / .8);
            padding: .375rem 1rem;
            color: rgb(248 246 241 / .8);
            font: inherit;
            line-height: inherit;
            cursor: pointer;
            backdrop-filter: blur(4px);
            text-shadow: 0 0 7px rgb(255 230 180 / .5);
            transition: filter .2s ease;
        }
        .portada-etiqueta:hover { filter: brightness(1.2); }
        .portada-etiqueta::before {
            position: absolute;
            z-index: -1;
            inset: -7px;
            border-radius: 9999px;
            background: radial-gradient(ellipse, rgb(212 179 122 / .55), transparent 72%);
            content: "";
            filter: blur(8px);
            opacity: .55;
            animation: resplandecer-etiqueta 3s ease-in-out infinite alternate;
        }
        .portada-categorias li:nth-child(2) .portada-etiqueta::before { animation-delay: -.75s; }
        .portada-categorias li:nth-child(3) .portada-etiqueta::before { animation-delay: -1.5s; }
        .portada-categorias li:nth-child(4) .portada-etiqueta::before { animation-delay: -2.25s; }
        .brillos-portada { position: absolute; inset: 0; overflow: hidden; pointer-events: none; }
        .brillo {
            position: absolute;
            aspect-ratio: 1;
            background: var(--color-on-primary);
            clip-path: polygon(50% 0, 62% 38%, 100% 50%, 62% 62%, 50% 100%, 38% 62%, 0 50%, 38% 38%);
            filter: drop-shadow(0 0 7px rgb(212 179 122 / .7));
            animation: titilar 3.4s ease-in-out infinite;
        }
        .brillo-1 { left: 85%; top: 20%; width: 10px; animation-delay: -.8s; }
        .brillo-2 { left: 74%; top: 37%; width: 15px; animation-delay: -.2s; }
        .brillo-3 { left: 91%; top: 49%; width: 8px; animation-delay: -1.6s; }
        .brillo-4 { left: 66%; top: 61%; width: 11px; animation-delay: -2.4s; }
        .brillo-5 { left: 81%; top: 76%; width: 14px; animation-delay: -1.1s; }
        .brillo-6 { left: 55%; top: 70%; width: 8px; animation-delay: -2s; }
        .brillo-7 { left: 68%; top: 13%; width: 7px; animation-delay: -.5s; }
        @keyframes dibujar { to { stroke-dashoffset: 0; } }
        @keyframes mecer { from { transform: rotate(-2.2deg); } to { transform: rotate(2.4deg); } }
        @keyframes titilar {
            0%, 100% { opacity: .58; transform: scale(.82); }
            50% { opacity: 1; transform: scale(1.14); }
        }
        @keyframes resplandecer-etiqueta {
            from { opacity: .35; transform: scale(.88); }
            to { opacity: .95; transform: scale(1.16); }
        }
        @keyframes caer-categoria {
            0% { opacity: 0; transform: translateY(-110px) rotate(8deg) scale(.94); }
            68% { opacity: 1; transform: translateY(12px) rotate(-3deg) scale(1.03); }
            84% { transform: translateY(-5px) rotate(1deg) scale(1); }
            100% { opacity: 1; transform: translateY(0) rotate(0) scale(1); }
        }
        @keyframes respirar {
            from { opacity: .45; transform: translate3d(-10px, 8px, 0) scale(.92); }
            to { opacity: .9; transform: translate3d(16px, -14px, 0) scale(1.1); }
        }
        @keyframes aparecer {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes mecer-reducido {
            from { transform: rotate(-1.3deg); }
            to { transform: rotate(1.3deg); }
        }
        @keyframes respirar-reducido {
            from { opacity: .55; }
            to { opacity: .8; }
        }
        @keyframes caer-categoria-reducido {
            from { opacity: 0; transform: translateY(-36px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (prefers-reduced-motion: reduce) {
            .trazo, .portada-contenido { animation: none; }
            .trazo { stroke-dashoffset: 0; }
            .rama { animation: mecer-reducido 16s ease-in-out infinite alternate; }
            .rama-2 { animation-duration: 20s; animation-delay: 2s; }
            .resplandor { animation: respirar-reducido 18s ease-in-out infinite alternate; }
            .resplandor-2 { animation-duration: 22s; animation-delay: -10s; }
            .portada-categorias li { animation: caer-categoria-reducido .8s ease-out both; }
            .portada-categorias li:nth-child(1) { animation-delay: .15s; }
            .portada-categorias li:nth-child(2) { animation-delay: .35s; }
            .portada-categorias li:nth-child(3) { animation-delay: .55s; }
            .portada-categorias li:nth-child(4) { animation-delay: .75s; }
            .portada-etiqueta::before { animation: none; opacity: .72; transform: scale(1.04); }
            .brillo { animation: none; opacity: .82; }
        }
    </style>
</head>
{{--
    Layout para personas SIN sesión (login y registro).
    No tiene menú de navegación: solo la portada de la marca y el formulario.

    Portada "Botánico dorado": ramas dibujadas con línea dorada sobre negro.
    Todos los colores salen de la paleta (app.css): bg-primary, text-on-primary,
    stroke-accent… así la portada cambia sola si se cambia la paleta.
--}}
<body class="min-h-screen">
    <div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">

        {{-- ===== PORTADA (pantallas grandes) ===== --}}
        <aside class="relative hidden overflow-hidden bg-primary lg:block" aria-hidden="true">

            {{-- Resplandor dorado muy suave detrás de las ramas --}}
            <div class="resplandor absolute -right-32 top-1/4 h-[28rem] w-[28rem] rounded-full bg-accent/15 blur-3xl"></div>
            <div class="resplandor resplandor-2 absolute -bottom-40 left-10 h-80 w-80 rounded-full bg-accent/10 blur-3xl"></div>

            {{-- Ramas botánicas en línea dorada --}}
            <svg class="absolute bottom-0 right-0 h-[92%] w-auto" viewBox="0 0 420 760" fill="none"
                 stroke-linecap="round" stroke-linejoin="round">
                {{-- Rama principal --}}
                <g class="rama stroke-on-primary" stroke-width="1.4">
                    <path class="trazo" pathLength="1" d="M250 760 C246 640 252 520 282 400 C304 310 330 230 372 120"/>
                    <path class="trazo trazo-2" pathLength="1" d="M252 690 C206 682 170 652 160 606 C206 606 240 640 252 690Z"/>
                    <path class="trazo trazo-2" pathLength="1" d="M258 610 C304 596 336 562 340 512 C296 520 264 556 258 610Z"/>
                    <path class="trazo trazo-2" pathLength="1" d="M266 540 C222 526 194 492 192 446 C236 456 262 492 266 540Z"/>
                    <path class="trazo trazo-3" pathLength="1" d="M282 462 C324 444 350 408 350 362 C310 374 286 414 282 462Z"/>
                    <path class="trazo trazo-3" pathLength="1" d="M296 392 C258 374 238 340 240 298 C278 312 296 350 296 392Z"/>
                    <path class="trazo trazo-3" pathLength="1" d="M318 318 C354 296 372 258 368 218 C332 234 316 274 318 318Z"/>
                    <path class="trazo trazo-3" pathLength="1" d="M340 250 C312 228 302 196 308 162 C338 182 346 216 340 250Z"/>
                    <path class="trazo trazo-3" pathLength="1" d="M362 168 C384 148 392 120 386 92 C364 108 358 138 362 168Z"/>
                    {{-- Nervaduras --}}
                    <g stroke-width=".8" opacity=".55">
                        <path class="trazo trazo-3" pathLength="1" d="M252 690 C226 668 200 638 172 612"/>
                        <path class="trazo trazo-3" pathLength="1" d="M258 610 C284 586 312 552 336 518"/>
                        <path class="trazo trazo-3" pathLength="1" d="M266 540 C240 514 218 484 198 452"/>
                        <path class="trazo trazo-3" pathLength="1" d="M282 462 C306 434 328 400 346 368"/>
                    </g>
                </g>

                {{-- Rama secundaria, más fina y al fondo --}}
                <g class="rama rama-2 stroke-accent" stroke-width="1" opacity=".7">
                    <path class="trazo trazo-2" pathLength="1" d="M110 760 C112 680 104 600 80 520"/>
                    <path class="trazo trazo-3" pathLength="1" d="M108 700 C78 690 60 664 60 632 C90 640 106 668 108 700Z"/>
                    <path class="trazo trazo-3" pathLength="1" d="M104 640 C132 626 146 598 144 566 C116 576 102 606 104 640Z"/>
                    <path class="trazo trazo-3" pathLength="1" d="M94 584 C66 570 52 542 56 510 C84 522 96 552 94 584Z"/>
                </g>

                {{-- Pequeños botones dorados (rellenos) --}}
                <g class="fill-on-primary" stroke="none">
                    <circle cx="372" cy="120" r="3"/>
                    <circle cx="386" cy="92" r="2"/>
                    <circle cx="80" cy="520" r="2.5"/>
                </g>
            </svg>

            <div class="brillos-portada" aria-hidden="true">
                <span class="brillo brillo-1"></span>
                <span class="brillo brillo-2"></span>
                <span class="brillo brillo-3"></span>
                <span class="brillo brillo-4"></span>
                <span class="brillo brillo-5"></span>
                <span class="brillo brillo-6"></span>
                <span class="brillo brillo-7"></span>
            </div>

            {{-- Contenido de la portada --}}
            <div class="relative z-10 flex h-full flex-col justify-between p-12 xl:p-16">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full border border-on-primary font-serif text-lg font-bold text-on-primary">A</span>
                    <span class="font-serif text-2xl font-bold tracking-wide text-on-primary">Asha Spa</span>
                </div>

                <div class="portada-contenido max-w-md">
                    <p class="mb-4 text-xs font-semibold uppercase tracking-[0.3em] text-accent">Spa · Salón de belleza</p>
                    <p class="font-serif text-5xl leading-[1.1] text-canvas">
                        Tu ritual de<br><span class="italic text-on-primary">bienestar</span><br>empieza aquí.
                    </p>
                    <p class="mt-6 max-w-sm text-canvas/70">
                        Agenda tus citas, descubre nuestros servicios y prueba tu próximo look antes de llegar.
                    </p>
                </div>

                <ul class="portada-categorias flex flex-wrap gap-2 text-sm text-canvas/80">
                    @foreach (['Cabello', 'Uñas', 'Piel', 'Relajación'] as $categoria)
                        <li><button type="button" class="portada-etiqueta">{{ $categoria }}</button></li>
                    @endforeach
                </ul>
            </div>
        </aside>

        {{-- ===== FORMULARIO ===== --}}
        <main id="contenido-principal" class="relative flex items-center justify-center overflow-hidden px-4 py-12 sm:px-8">

            {{-- Hoja decorativa en móvil y tableta (la portada se oculta allí) --}}
            <svg class="pointer-events-none absolute -right-10 -top-6 h-48 w-auto lg:hidden" viewBox="0 0 120 200" fill="none"
                 stroke-linecap="round" aria-hidden="true">
                <g class="stroke-accent" stroke-width="1.2" opacity=".5">
                    <path d="M70 200 C70 150 74 100 96 40"/>
                    <path d="M71 160 C50 152 40 134 42 114 C60 122 70 140 71 160Z"/>
                    <path d="M76 124 C96 114 106 96 104 76 C86 84 76 102 76 124Z"/>
                    <path d="M84 86 C68 76 62 60 66 44 C80 54 86 70 84 86Z"/>
                </g>
            </svg>

            <div class="relative w-full max-w-md">
                <div class="mb-8 text-center lg:hidden">
                    <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-primary font-serif text-xl font-bold text-on-primary" aria-hidden="true">A</span>
                    <p class="font-serif text-2xl font-bold">Asha Spa</p>
                    <p class="text-xs uppercase tracking-[0.25em] text-accent-ink">Spa · Salón de belleza</p>
                </div>

                @if (session('success')) <x-alert type="success" class="mb-4">{{ session('success') }}</x-alert> @endif
                @if (session('error'))   <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert> @endif

                @yield('content')
            </div>
        </main>
    </div>
    <script>
        (function () {
            document.querySelectorAll('.portada-etiqueta').forEach(function (etiqueta) {
                let animacion;

                etiqueta.addEventListener('click', function () {
                    if (animacion) animacion.cancel();

                    const reducirMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    const movimientos = reducirMovimiento
                        ? [
                            { transform: 'translateY(0) scale(1)' },
                            { transform: 'translateY(7px) scale(.94)', offset: .45 },
                            { transform: 'translateY(0) scale(1)' },
                        ]
                        : [
                            { transform: 'translateY(0) rotate(0) scale(1)' },
                            { transform: 'translateY(9px) rotate(-4deg) scale(.9)', offset: .35 },
                            { transform: 'translateY(-12px) rotate(3deg) scale(1.08)', offset: .72 },
                            { transform: 'translateY(0) rotate(0) scale(1)' },
                        ];

                    animacion = etiqueta.animate(movimientos, {
                        duration: reducirMovimiento ? 320 : 640,
                        easing: 'cubic-bezier(.2,.8,.2,1)',
                    });
                });
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>