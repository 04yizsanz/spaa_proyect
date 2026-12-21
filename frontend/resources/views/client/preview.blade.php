@extends('layouts.app')

@section('title', 'Prueba virtual')

@section('content')
<x-page-header title="Prueba virtual" subtitle="Tómate una foto o sube una para probar cortes, colores de cabello y maquillaje." />

@if (! $apiConfigurada)
    <div role="alert" class="mb-6 rounded-xl border border-warning/40 bg-warning/10 p-4 text-sm text-ink">
        <p class="font-semibold">La prueba virtual aún no está conectada.</p>
        <p class="mt-1">Configura <code>PERFECTCORP_API_KEY</code> en el servidor. Puedes obtener una clave en
            <a class="font-medium underline" href="https://yce.perfectcorp.com/api-console/en/" target="_blank" rel="noopener noreferrer">YouCam API</a>.
        </p>
    </div>
@endif

<div id="prueba-virtual"
     class="grid grid-cols-1 gap-6 lg:grid-cols-2"
     data-api-configurada="{{ $apiConfigurada ? 'true' : 'false' }}"
     data-plantillas-url="{{ route('vista-previa.plantillas') }}"
     data-generar-url="{{ route('vista-previa.generar') }}"
     data-estado-url="{{ route('vista-previa.tareas.estado', ['taskId' => 'TASK_ID_PLACEHOLDER']) }}">
    <x-card>
        <h2 class="mb-2 text-lg font-semibold">1. Tu foto</h2>
        <p class="mb-4 text-sm text-ink-muted">Usa una foto frontal, clara y con el rostro visible. La imagen se ajustará al formato que requiere la prueba.</p>
        <div class="flex flex-wrap gap-2">
            <x-button id="iniciar-camara" type="button">Abrir cámara</x-button>
            <x-button id="capturar-foto" type="button" variant="secondary" disabled>Tomar foto</x-button>
            <x-button id="detener-camara" type="button" variant="ghost" disabled>Cerrar cámara</x-button>
        </div>
        <video id="camara" class="mt-4 hidden max-h-80 w-full rounded-xl bg-ink" autoplay playsinline aria-label="Vista en vivo de la cámara"></video>
        <label for="foto-local" class="mt-5 block text-sm font-medium text-ink">O tómate una foto o sube una existente</label>
        <input id="foto-local" type="file" accept="image/jpeg,image/png" capture="user" class="campo mt-2 w-full">
        <p id="error-foto" role="status" class="mt-3 hidden text-sm text-danger"></p>
        <div class="mt-5 flex min-h-64 items-center justify-center rounded-xl border border-dashed border-line-strong bg-subtle p-4">
            <p id="sin-imagen" class="text-sm text-ink-muted">Aún no has seleccionado una imagen.</p>
            <img id="imagen-original" class="hidden max-h-80 max-w-full rounded-lg object-contain" alt="Foto seleccionada para la prueba virtual">
        </div>
    </x-card>

    <x-card>
        <h2 class="mb-4 text-lg font-semibold">2. Elige qué quieres probar</h2>
        <fieldset>
            <legend class="sr-only">Tipo de prueba virtual</legend>
            <div class="grid grid-cols-3 gap-2">
                <label class="cursor-pointer rounded-lg border border-line p-3 text-center text-sm has-[:checked]:border-primary has-[:checked]:bg-primary/10">
                    <input class="sr-only" type="radio" name="mode" value="hair-style" checked>
                    Cortes
                </label>
                <label class="cursor-pointer rounded-lg border border-line p-3 text-center text-sm has-[:checked]:border-primary has-[:checked]:bg-primary/10">
                    <input class="sr-only" type="radio" name="mode" value="hair-color">
                    Color
                </label>
                <label class="cursor-pointer rounded-lg border border-line p-3 text-center text-sm has-[:checked]:border-primary has-[:checked]:bg-primary/10">
                    <input class="sr-only" type="radio" name="mode" value="makeup">
                    Maquillaje
                </label>
            </div>
        </fieldset>

        <div data-panel="hair-style" class="mt-5">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h3 class="font-medium">Selecciona un corte o peinado</h3>
                <button id="cargar-mas" type="button" class="hidden text-sm font-medium text-primary underline">Cargar más</button>
            </div>
            <p id="estado-plantillas" role="status" class="text-sm text-ink-muted">Cargando estilos disponibles…</p>
            <div id="plantillas" class="mt-3 grid max-h-72 grid-cols-2 gap-3 overflow-y-auto sm:grid-cols-3"></div>
        </div>

        <div data-panel="hair-color" class="mt-5 hidden" hidden>
            <label for="color-cabello" class="block text-sm font-medium text-ink">Color de cabello</label>
            <select id="color-cabello" class="campo mt-2 w-full">
                <option value="Jet Black">Negro azabache</option>
                <option value="Chocolate Brown">Castaño chocolate</option>
                <option value="Honey Blonde">Rubio miel</option>
                <option value="Platinum Blonde">Rubio platino</option>
                <option value="Ash Gray">Gris ceniza</option>
                <option value="Rose Gold">Rosa dorado</option>
                <option value="Burgundy">Borgoña</option>
                <option value="Copper Red">Rojo cobrizo</option>
                <option value="Lavender">Lavanda</option>
                <option value="Teal Blue">Azul verdoso</option>
            </select>
        </div>

        <div data-panel="makeup" class="mt-5 hidden" hidden>
            <label for="maquillaje" class="block text-sm font-medium text-ink">Estilo de maquillaje</label>
            <select id="maquillaje" class="campo mt-2 w-full">
                <option value="natural">Natural</option>
                <option value="glam">Noche glam</option>
            </select>
        </div>

        <div class="mt-6 rounded-lg bg-subtle p-3 text-sm text-ink-muted">
            La foto se enviará a YouCam API de Perfect Corp para generar el resultado. Asha Spa no la guardará en tu cuenta.
            Consulta la <a class="underline" href="https://www.makeupar.com/perfectbeauty/youcam/privacy-policy-api" target="_blank" rel="noopener noreferrer">política de privacidad del proveedor</a>.
        </div>
        <label class="mt-4 flex items-start gap-2 text-sm text-ink">
            <input id="consentimiento" type="checkbox" class="mt-1">
            <span>Acepto enviar esta foto a YouCam para procesar la prueba virtual.</span>
        </label>
        <x-button id="generar-prueba" type="button" class="mt-4 w-full" disabled>Generar vista previa</x-button>
        <p id="estado-prueba" role="status" aria-live="polite" class="mt-3 text-sm text-ink-muted"></p>
    </x-card>
</div>

<x-card class="mt-6">
    <h2 class="mb-4 text-lg font-semibold">Resultado</h2>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="flex min-h-64 items-center justify-center rounded-xl border border-dashed border-line-strong bg-subtle p-4">
            <p id="resultado-vacio" class="text-sm text-ink-muted">Cuando termine el procesamiento, aquí aparecerá tu resultado.</p>
            <img id="imagen-resultado" class="hidden max-h-[28rem] max-w-full rounded-lg object-contain" alt="Resultado de la prueba virtual">
        </div>
        <div id="consejo-foto" class="flex min-h-64 items-center justify-center rounded-xl bg-subtle p-6 text-center text-sm text-ink-muted">
            La prueba usa una foto fija; no es una simulación en vivo. El resultado depende de la calidad y el ángulo de la imagen.
        </div>
    </div>
</x-card>
@endsection

@push('scripts')
<script>
    (() => {
        const raiz = document.getElementById('prueba-virtual');
        const apiConfigurada = raiz.dataset.apiConfigurada === 'true';
        const botonIniciar = document.getElementById('iniciar-camara');
        const botonCapturar = document.getElementById('capturar-foto');
        const botonDetener = document.getElementById('detener-camara');
        const botonGenerar = document.getElementById('generar-prueba');
        const botonCargarMas = document.getElementById('cargar-mas');
        const video = document.getElementById('camara');
        const archivo = document.getElementById('foto-local');
        const imagenOriginal = document.getElementById('imagen-original');
        const imagenResultado = document.getElementById('imagen-resultado');
        const sinImagen = document.getElementById('sin-imagen');
        const estadoFoto = document.getElementById('error-foto');
        const estadoPlantillas = document.getElementById('estado-plantillas');
        const estadoPrueba = document.getElementById('estado-prueba');
        const contenedorPlantillas = document.getElementById('plantillas');
        const consentimiento = document.getElementById('consentimiento');
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        let flujo = null;
        let fotoProcesada = null;
        let urlFoto = null;
        let siguientePagina = null;
        let plantillaSeleccionada = null;
        let procesando = false;

        function modoSeleccionado() {
            return document.querySelector('input[name="mode"]:checked').value;
        }

        function actualizarBoton() {
            const requierePlantilla = modoSeleccionado() === 'hair-style';
            botonGenerar.disabled = !apiConfigurada || !fotoProcesada || !consentimiento.checked ||
                (requierePlantilla && !plantillaSeleccionada) || procesando;
        }

        function mostrarErrorFoto(mensaje) {
            estadoFoto.textContent = mensaje;
            estadoFoto.classList.remove('hidden');
        }

        function limpiarErrorFoto() {
            estadoFoto.textContent = '';
            estadoFoto.classList.add('hidden');
        }

        function mostrarFoto(blob) {
            fotoProcesada = blob;
            if (urlFoto) URL.revokeObjectURL(urlFoto);
            urlFoto = URL.createObjectURL(blob);
            imagenOriginal.src = urlFoto;
            imagenOriginal.classList.remove('hidden');
            sinImagen.classList.add('hidden');
            imagenResultado.removeAttribute('src');
            imagenResultado.classList.add('hidden');
            document.getElementById('resultado-vacio').classList.remove('hidden');
            actualizarBoton();
        }

        function normalizarFoto(archivoFoto) {
            return new Promise((resolve, reject) => {
                if (!archivoFoto.type.startsWith('image/')) {
                    reject(new Error('Selecciona un archivo de imagen válido.'));
                    return;
                }
                if (archivoFoto.size > 25 * 1024 * 1024) {
                    reject(new Error('La imagen supera el límite de 25 MB.'));
                    return;
                }

                const url = URL.createObjectURL(archivoFoto);
                const imagen = new Image();
                imagen.onload = () => {
                    URL.revokeObjectURL(url);
                    if (imagen.naturalWidth < 320 || imagen.naturalHeight < 320) {
                        reject(new Error('La foto debe medir al menos 320 × 320 píxeles.'));
                        return;
                    }

                    const escala = Math.min(1, 1024 / Math.max(imagen.naturalWidth, imagen.naturalHeight));
                    const lienzo = document.createElement('canvas');
                    lienzo.width = Math.round(imagen.naturalWidth * escala);
                    lienzo.height = Math.round(imagen.naturalHeight * escala);
                    const contexto = lienzo.getContext('2d');
                    if (!contexto) {
                        reject(new Error('No se pudo preparar la imagen en este navegador.'));
                        return;
                    }
                    contexto.drawImage(imagen, 0, 0, lienzo.width, lienzo.height);
                    lienzo.toBlob((blob) => {
                        if (!blob) {
                            reject(new Error('No se pudo preparar la imagen para la prueba.'));
                            return;
                        }
                        resolve(blob);
                    }, 'image/jpeg', .88);
                };
                imagen.onerror = () => {
                    URL.revokeObjectURL(url);
                    reject(new Error('No se pudo abrir la imagen seleccionada.'));
                };
                imagen.src = url;
            });
        }

        async function seleccionarFoto(archivoFoto) {
            limpiarErrorFoto();
            try {
                const blob = await normalizarFoto(archivoFoto);
                mostrarFoto(blob);
            } catch (error) {
                fotoProcesada = null;
                actualizarBoton();
                mostrarErrorFoto(error.message);
            }
        }

        function detenerCamara() {
            if (flujo) flujo.getTracks().forEach((pista) => pista.stop());
            flujo = null;
            video.srcObject = null;
            video.classList.add('hidden');
            botonCapturar.disabled = true;
            botonDetener.disabled = true;
        }

        async function leerRespuesta(response) {
            const texto = await response.text();
            let datos = {};
            if (texto) {
                try {
                    datos = JSON.parse(texto);
                } catch {
                    throw new Error('El servidor devolvió una respuesta no válida.');
                }
            }
            if (!response.ok) {
                throw new Error(datos.message || 'No se pudo completar la solicitud.');
            }
            return datos;
        }

        function crearTarjetaPlantilla(plantilla) {
            const boton = document.createElement('button');
            boton.type = 'button';
            boton.dataset.templateId = plantilla.id;
            boton.setAttribute('aria-pressed', 'false');
            boton.className = 'rounded-xl border border-line p-2 text-left transition hover:border-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary';

            if (typeof plantilla.thumbnail === 'string' && plantilla.thumbnail.startsWith('https://')) {
                const miniatura = document.createElement('img');
                miniatura.src = plantilla.thumbnail;
                miniatura.alt = '';
                miniatura.loading = 'lazy';
                miniatura.className = 'mb-2 aspect-square w-full rounded-lg object-cover';
                boton.append(miniatura);
            }

            const titulo = document.createElement('span');
            titulo.className = 'block text-sm font-medium';
            titulo.textContent = plantilla.title;
            boton.append(titulo);

            if (plantilla.category) {
                const categoria = document.createElement('span');
                categoria.className = 'mt-1 block text-xs text-ink-muted';
                categoria.textContent = plantilla.category;
                boton.append(categoria);
            }

            return boton;
        }

        async function cargarPlantillas(token = null) {
            if (!apiConfigurada) {
                estadoPlantillas.textContent = 'Configura la clave de YouCam API para cargar los estilos.';
                return;
            }

            estadoPlantillas.textContent = 'Cargando estilos disponibles…';
            botonCargarMas.disabled = true;
            const url = new URL(raiz.dataset.plantillasUrl, window.location.origin);
            if (token) url.searchParams.set('starting_token', token);

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                const datos = await leerRespuesta(response);
                datos.templates.forEach((plantilla) => contenedorPlantillas.append(crearTarjetaPlantilla(plantilla)));
                siguientePagina = datos.next_token || null;
                botonCargarMas.classList.toggle('hidden', !siguientePagina);
                estadoPlantillas.textContent = contenedorPlantillas.childElementCount
                    ? 'Elige un estilo para continuar.'
                    : 'No hay estilos disponibles en este momento.';
            } catch (error) {
                estadoPlantillas.textContent = error.message;
            } finally {
                botonCargarMas.disabled = false;
            }
        }

        async function generarPrueba() {
            if (!fotoProcesada || !consentimiento.checked) return;

            procesando = true;
            actualizarBoton();
            estadoPrueba.textContent = 'Enviando la foto y preparando la prueba…';
            imagenResultado.removeAttribute('src');
            imagenResultado.classList.add('hidden');
            document.getElementById('resultado-vacio').classList.remove('hidden');

            const datos = new FormData();
            const modo = modoSeleccionado();
            datos.append('photo', fotoProcesada, 'foto-asha.jpg');
            datos.append('mode', modo);
            datos.append('consent', '1');
            if (modo === 'hair-style') datos.append('template_id', plantillaSeleccionada);
            if (modo === 'hair-color') datos.append('preset', document.getElementById('color-cabello').value);
            if (modo === 'makeup') datos.append('makeup_look', document.getElementById('maquillaje').value);

            try {
                const iniciar = await fetch(raiz.dataset.generarUrl, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: datos,
                });
                const tarea = await leerRespuesta(iniciar);
                const estadoUrl = raiz.dataset.estadoUrl.replace('TASK_ID_PLACEHOLDER', encodeURIComponent(tarea.task_id));

                for (let intento = 0; intento < 60; intento++) {
                    await new Promise((resolve) => setTimeout(resolve, 2000));
                    const consulta = await fetch(estadoUrl, { headers: { Accept: 'application/json' } });
                    const resultado = await leerRespuesta(consulta);

                    if (resultado.status === 'success') {
                        imagenResultado.src = resultado.result_url;
                        imagenResultado.classList.remove('hidden');
                        document.getElementById('resultado-vacio').classList.add('hidden');
                        estadoPrueba.textContent = 'Tu vista previa está lista.';
                        return;
                    }
                    if (resultado.status === 'error') {
                        throw new Error(resultado.message || 'No se pudo generar la vista previa.');
                    }
                    estadoPrueba.textContent = 'La prueba sigue procesándose…';
                }

                throw new Error('La generación está tardando más de lo esperado. Inténtalo de nuevo más tarde.');
            } catch (error) {
                estadoPrueba.textContent = error.message;
            } finally {
                procesando = false;
                actualizarBoton();
            }
        }

        botonIniciar.addEventListener('click', async () => {
            limpiarErrorFoto();
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                mostrarErrorFoto('Este navegador no permite acceso a la cámara. Puedes subir una foto para continuar.');
                return;
            }
            try {
                detenerCamara();
                flujo = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
                video.srcObject = flujo;
                video.classList.remove('hidden');
                botonCapturar.disabled = false;
                botonDetener.disabled = false;
            } catch {
                mostrarErrorFoto('No se pudo acceder a la cámara. Revisa los permisos o sube una foto.');
            }
        });

        botonCapturar.addEventListener('click', () => {
            if (!video.videoWidth || !video.videoHeight) {
                mostrarErrorFoto('Espera a que la cámara muestre la imagen antes de tomar la foto.');
                return;
            }
            const lienzo = document.createElement('canvas');
            lienzo.width = video.videoWidth;
            lienzo.height = video.videoHeight;
            const contexto = lienzo.getContext('2d');
            if (!contexto) {
                mostrarErrorFoto('No se pudo capturar la imagen en este navegador.');
                return;
            }
            contexto.drawImage(video, 0, 0);
            lienzo.toBlob((blob) => {
                if (blob) seleccionarFoto(blob);
                else mostrarErrorFoto('No se pudo capturar la foto.');
            }, 'image/jpeg', .92);
        });

        botonDetener.addEventListener('click', detenerCamara);
        archivo.addEventListener('change', () => {
            const foto = archivo.files && archivo.files[0];
            if (foto) seleccionarFoto(foto);
        });
        consentimiento.addEventListener('change', actualizarBoton);
        botonGenerar.addEventListener('click', generarPrueba);
        botonCargarMas.addEventListener('click', () => {
            if (siguientePagina) cargarPlantillas(siguientePagina);
        });

        document.querySelectorAll('input[name="mode"]').forEach((radio) => {
            radio.addEventListener('change', () => {
                document.querySelectorAll('[data-panel]').forEach((panel) => {
                    const visible = panel.dataset.panel === modoSeleccionado();
                    panel.hidden = !visible;
                    panel.classList.toggle('hidden', !visible);
                });
                estadoPrueba.textContent = '';
                actualizarBoton();
            });
        });

        contenedorPlantillas.addEventListener('click', (evento) => {
            const boton = evento.target.closest('button[data-template-id]');
            if (!boton) return;

            plantillaSeleccionada = boton.dataset.templateId;
            contenedorPlantillas.querySelectorAll('button[data-template-id]').forEach((opcion) => {
                const seleccionada = opcion === boton;
                opcion.setAttribute('aria-pressed', seleccionada ? 'true' : 'false');
                opcion.classList.toggle('border-primary', seleccionada);
                opcion.classList.toggle('ring-2', seleccionada);
                opcion.classList.toggle('ring-primary', seleccionada);
            });
            actualizarBoton();
        });

        window.addEventListener('beforeunload', () => {
            detenerCamara();
            if (urlFoto) URL.revokeObjectURL(urlFoto);
        });

        actualizarBoton();
        cargarPlantillas();
    })();
</script>
@endpush
