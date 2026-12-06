<x-app-layout title="Nueva cotización">
    <x-slot name="header">
        <h1 class="text-2xl font-semibold text-tinta sm:text-3xl">Nueva cotización</h1>
        <p class="mt-2 max-w-2xl text-sm text-suave">
            Agrega los productos que necesitas. Si algo no tiene precio al momento, el taller te lo da después de revisar tu pedido.
            {{ config('negocio.cotizacion.aviso_precios') }}
        </p>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-900">
                Revisa los campos marcados en rojo para poder enviar tu cotización.
            </div>
        @endif

        <form method="POST" action="{{ route('quotes.store') }}" id="form-cotizacion" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div id="lineas" class="space-y-4" data-max="{{ $maxLineas }}">
                @foreach ($lineas as $i => $valores)
                    <x-linea-cotizacion :i="$i" :valores="$valores" :catalogo="$catalogo" />
                @endforeach
            </div>

            <p class="text-sm text-red-700">{{ $errors->first('lines') }}</p>

            <template id="plantilla-linea">
                <x-linea-cotizacion i="__I__" :catalogo="$catalogo" />
            </template>

            <button type="button" id="agregar-linea"
                class="rounded-md border-2 border-enfasis px-4 py-2 text-sm font-semibold text-enfasis transition hover:bg-enfasis hover:text-boton-texto">
                + Agregar otro producto
            </button>

            <div>
                <label for="notes" class="block text-sm font-medium text-tinta">Notas para el taller (opcional)</label>
                <textarea id="notes" name="notes" rows="3" maxlength="1000"
                    class="mt-1 block w-full rounded-md border border-linea-fuerte bg-lienzo px-3 py-2 text-sm text-tinta shadow-sm focus:border-enfasis focus:outline-none focus:ring-1 focus:ring-enfasis">{{ $notas }}</textarea>
                <p class="mt-1 text-sm text-red-700">{{ $errors->first('notes') }}</p>
            </div>

            <div>
                <x-campo-fotos />
                @if ($errors->any())
                    <p class="mt-1 text-xs text-suave">Si volviste a este formulario por un error, elige otra vez tus fotos: el navegador no las conserva por seguridad.</p>
                @endif
            </div>

            <p class="text-sm text-suave">
                {{ config('negocio.cotizacion.aviso_whatsapp') }}
                <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener" class="text-enfasis underline">Abrir WhatsApp</a>
            </p>

            <div class="flex flex-wrap gap-3">
                <button type="submit"
                    class="rounded-md bg-boton px-6 py-3 text-sm font-semibold text-boton-texto transition hover:bg-boton-hover">Enviar cotización</button>
                <a href="{{ route('quotes.index') }}"
                    class="rounded-md border border-linea-fuerte px-6 py-3 text-sm font-medium text-cuerpo transition hover:bg-realce">Cancelar</a>
            </div>
        </form>
    </div>

    <script type="application/json" id="catalogo-cotizacion">{!! json_encode($catalogo, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <script>
        (function () {
            var datos = JSON.parse(document.getElementById('catalogo-cotizacion').textContent);
            var contenedor = document.getElementById('lineas');
            var plantilla = document.getElementById('plantilla-linea');
            var botonAgregar = document.getElementById('agregar-linea');
            var maximo = Number(contenedor.getAttribute('data-max'));
            var siguiente = 0;

            function lineas() { return Array.prototype.slice.call(contenedor.querySelectorAll('[data-linea]')); }
            function campo(linea, nombre) { return linea.querySelector('[data-campo="' + nombre + '"]'); }
            function grupo(linea, nombre) { return linea.querySelector('[data-grupo="' + nombre + '"]'); }

            // Muestra u oculta un grupo de campos. Los campos de un grupo oculto se apagan: no se validan ni se envían.
            function mostrar(elemento, visible) {
                elemento.hidden = !visible;
                Array.prototype.forEach.call(elemento.querySelectorAll('input, select, textarea'), function (control) {
                    control.disabled = !visible;
                    control.required = visible && control.hasAttribute('data-obligatorio');
                });
            }

            function actualizar(linea) {
                var slug = campo(linea, 'category').value;
                var categoria = datos.categorias[slug];
                var automatico = Boolean(categoria) && categoria.automatico;

                mostrar(grupo(linea, 'auto'), automatico);
                mostrar(grupo(linea, 'medidas'), Boolean(categoria));
                mostrar(grupo(linea, 'marco'), automatico && categoria.marco !== 'no');
                mostrar(grupo(linea, 'instalacion'), automatico && categoria.instalacion);
                mostrar(grupo(linea, 'detalles'), Boolean(categoria));

                if (!categoria) { return; }

                // Notas: con asesor son lo único que el taller tiene para cotizar, así que son obligatorias.
                var notas = campo(linea, 'notes');
                notas.required = !automatico;
                linea.querySelector('[data-etiqueta-notas]').textContent = automatico
                    ? 'Notas (opcional)'
                    : '¿Qué necesitas? Cuéntanos tipo, color o lo que tengas claro';

                var ancho = campo(linea, 'width_cm');
                var alto = campo(linea, 'height_cm');
                var etiquetaAncho = linea.querySelector('[data-etiqueta-ancho]');
                var ayuda = linea.querySelector('[data-ayuda-medidas]');

                if (!automatico) {
                    // Medidas aproximadas, opcionales; si se escribe una hay que escribir la otra.
                    ancho.required = alto.required = false;
                    ancho.max = alto.max = datos.medidas.lado_largo_maximo_cm;
                    etiquetaAncho.textContent = 'Ancho aproximado (cm, opcional)';
                    ayuda.hidden = true;
                    mostrar(grupo(linea, 'alto'), true);
                    alto.required = ancho.value !== '';
                    ancho.required = alto.value !== '';
                    return;
                }

                ayuda.hidden = false;

                // Forma: solo las que admite el producto.
                var forma = campo(linea, 'shape');
                Array.prototype.forEach.call(forma.options, function (opcion) {
                    var permitida = opcion.value === '' || categoria.formas.indexOf(opcion.value) !== -1;
                    opcion.hidden = opcion.disabled = !permitida;
                });
                if (categoria.formas.indexOf(forma.value) === -1) {
                    forma.value = categoria.formas.length === 1 ? categoria.formas[0] : '';
                }

                // Material: solo los de este producto.
                var material = campo(linea, 'material_id');
                var elegido = material.value;
                material.innerHTML = '';
                material.appendChild(new Option('Elige el material', ''));
                categoria.materiales.forEach(function (m) { material.appendChild(new Option(m.etiqueta, String(m.id))); });
                material.value = categoria.materiales.some(function (m) { return String(m.id) === elegido; }) ? elegido : '';

                // Medidas: cuadrado y círculo llevan una sola.
                var unaMedida = datos.formasDeUnaMedida.indexOf(forma.value) !== -1;
                etiquetaAncho.textContent = forma.value === 'cuadrado' ? 'Lado (cm)'
                    : forma.value === 'circulo' ? 'Diámetro (cm)' : 'Ancho (cm)';
                ancho.max = unaMedida ? datos.medidas.lado_corto_maximo_cm : datos.medidas.lado_largo_maximo_cm;
                mostrar(grupo(linea, 'alto'), !unaMedida);
                alto.required = !unaMedida;
                ancho.required = true;

                // Marco: solo en formas rectas; obligatorio en marcos y opcional en espejos.
                var recta = forma.value === '' || datos.formasConMarco.indexOf(forma.value) !== -1;
                var lineaMarco = campo(linea, 'frame_line');
                if (categoria.marco !== 'no') {
                    mostrar(grupo(linea, 'marco'), recta);
                    lineaMarco.required = recta && categoria.marco === 'obligatorio';
                    var sinMarco = lineaMarco.querySelector('[data-vacia]');
                    sinMarco.textContent = categoria.marco === 'obligatorio' ? 'Elige la línea de marco' : 'Sin marco';
                    var conMarco = recta && lineaMarco.value !== '';
                    mostrar(grupo(linea, 'tono'), conMarco);
                    campo(linea, 'frame_tone').required = conMarco;
                }
            }

            function numerar() {
                var todas = lineas();
                todas.forEach(function (linea, posicion) {
                    linea.querySelector('[data-titulo]').textContent = 'Producto ' + (posicion + 1);
                    linea.querySelector('[data-quitar]').hidden = todas.length === 1;
                });
                botonAgregar.hidden = todas.length >= maximo;
            }

            function agregar() {
                if (lineas().length >= maximo) { return; }
                var nueva = document.createElement('div');
                nueva.innerHTML = plantilla.innerHTML.split('__I__').join(String(siguiente++));
                var linea = nueva.firstElementChild;
                contenedor.appendChild(linea);
                actualizar(linea);
                numerar();
                campo(linea, 'category').focus();
            }

            contenedor.addEventListener('change', function (evento) {
                var linea = evento.target.closest('[data-linea]');
                if (linea) { actualizar(linea); }
            });

            // Con asesor las medidas van juntas o ninguna: al escribir una, la otra pasa a ser obligatoria.
            contenedor.addEventListener('input', function (evento) {
                var linea = evento.target.closest('[data-linea]');
                var nombre = evento.target.getAttribute('data-campo');
                if (!linea || (nombre !== 'width_cm' && nombre !== 'height_cm')) { return; }
                var categoria = datos.categorias[campo(linea, 'category').value];
                if (categoria && !categoria.automatico) { actualizar(linea); }
            });

            contenedor.addEventListener('click', function (evento) {
                var quitar = evento.target.closest('[data-quitar]');
                if (!quitar || lineas().length === 1) { return; }
                quitar.closest('[data-linea]').remove();
                numerar();
            });

            botonAgregar.addEventListener('click', agregar);

            // Los índices ya usados (líneas que vuelven con errores) no se repiten en las nuevas.
            lineas().forEach(function (linea) {
                var indice = Number(linea.getAttribute('data-indice'));
                if (!isNaN(indice) && indice >= siguiente) { siguiente = indice + 1; }
                actualizar(linea);
            });
            numerar();
        })();
    </script>
</x-app-layout>
