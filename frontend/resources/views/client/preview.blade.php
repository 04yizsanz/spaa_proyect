@extends('layouts.app')

@section('title', 'Vista previa')

@section('content')
<x-page-header title="Vista previa" subtitle="Abre tu cámara o selecciona una foto para verla en tu dispositivo." />

<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <x-card>
        <h2 class="mb-2 text-lg">Captura local</h2>
        <p class="mb-4 text-sm text-ink-muted">La imagen solo se muestra aquí; no se sube ni se guarda en tu cuenta. Esta vista no aplica filtros ni prueba virtual.</p>
        <div class="flex flex-wrap gap-2">
            <x-button id="iniciar-camara" type="button">Abrir cámara</x-button>
            <x-button id="capturar-foto" type="button" variant="secondary" disabled>Tomar foto</x-button>
            <x-button id="detener-camara" type="button" variant="ghost" disabled>Cerrar cámara</x-button>
        </div>
        <video id="camara" class="mt-4 hidden max-h-96 w-full rounded-xl bg-ink" autoplay playsinline aria-label="Vista en vivo de la cámara"></video>
        <label for="foto-local" class="mt-5 block text-sm font-medium text-ink">O selecciona una foto</label>
        <input id="foto-local" type="file" accept="image/*" capture="environment" class="campo mt-2 w-full">
        <p id="error-camara" role="status" class="mt-3 hidden text-sm text-danger"></p>
    </x-card>
    <x-card>
        <h2 class="mb-2 text-lg">Tu imagen</h2>
        <p class="mb-4 text-sm text-ink-muted">La vista previa se eliminará al cerrar o recargar esta página.</p>
        <div class="flex min-h-72 items-center justify-center rounded-xl border border-dashed border-line-strong bg-subtle p-4">
            <p id="sin-imagen" class="text-sm text-ink-muted">Aún no has seleccionado una imagen.</p>
            <img id="imagen-previa" class="hidden max-h-[28rem] max-w-full rounded-lg object-contain" alt="Vista previa local seleccionada">
        </div>
    </x-card>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const botonIniciar = document.getElementById('iniciar-camara');
        const botonCapturar = document.getElementById('capturar-foto');
        const botonDetener = document.getElementById('detener-camara');
        const video = document.getElementById('camara');
        const archivo = document.getElementById('foto-local');
        const imagen = document.getElementById('imagen-previa');
        const sinImagen = document.getElementById('sin-imagen');
        const error = document.getElementById('error-camara');
        let flujo = null;
        let urlPrevia = null;

        function mostrarImagen(url) {
            if (urlPrevia) URL.revokeObjectURL(urlPrevia);
            urlPrevia = url;
            imagen.src = url;
            imagen.classList.remove('hidden');
            sinImagen.classList.add('hidden');
        }

        function detenerCamara() {
            if (flujo) flujo.getTracks().forEach((pista) => pista.stop());
            flujo = null;
            video.srcObject = null;
            video.classList.add('hidden');
            botonCapturar.disabled = true;
            botonDetener.disabled = true;
        }

        botonIniciar.addEventListener('click', async () => {
            error.textContent = '';
            error.classList.add('hidden');
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                error.textContent = 'Este navegador no permite acceso a la cámara. Selecciona una foto para continuar.';
                error.classList.remove('hidden');
                return;
            }
            try {
                flujo = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
                video.srcObject = flujo;
                video.classList.remove('hidden');
                botonCapturar.disabled = false;
                botonDetener.disabled = false;
            } catch (e) {
                error.textContent = 'No se pudo acceder a la cámara. Revisa los permisos del navegador o selecciona una foto.';
                error.classList.remove('hidden');
            }
        });

        botonCapturar.addEventListener('click', () => {
            if (!video.videoWidth || !video.videoHeight) return;
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            canvas.toBlob((blob) => {
                if (blob) mostrarImagen(URL.createObjectURL(blob));
            }, 'image/jpeg');
        });

        botonDetener.addEventListener('click', detenerCamara);
        archivo.addEventListener('change', () => {
            const foto = archivo.files && archivo.files[0];
            if (!foto) return;
            detenerCamara();
            if (foto.type.startsWith('image/')) {
                mostrarImagen(URL.createObjectURL(foto));
            } else {
                archivo.value = '';
                error.textContent = 'Selecciona un archivo de imagen válido.';
                error.classList.remove('hidden');
            }
        });
        window.addEventListener('beforeunload', () => {
            detenerCamara();
            if (urlPrevia) URL.revokeObjectURL(urlPrevia);
        });
    })();
</script>
@endpush
