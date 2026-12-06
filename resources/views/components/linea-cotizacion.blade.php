{{--
    Una línea del formulario de cotización: un producto con sus medidas y opciones.

    Se pinta completa desde el servidor (también las líneas que vuelven con errores de validación), y el
    script de quotes/create la ajusta según el producto elegido: muestra solo los campos que ese producto
    necesita y apaga los demás, para que no viajen en el formulario. Sin JavaScript se ven todos los campos
    y el servidor valida igual.

    $i es el índice de la línea en el arreglo "lines" ("__I__" en la plantilla que el script clona).
--}}
@props(['i', 'valores' => [], 'catalogo'])

@php
    $v = fn (string $campo) => (string) ($valores[$campo] ?? '');
    $error = fn (string $campo) => $errors->first('lines.'.$i.'.'.$campo);
    $entrada = 'mt-1 block w-full rounded-md border border-linea-fuerte bg-lienzo px-3 py-2 text-sm text-tinta shadow-sm focus:border-enfasis focus:outline-none focus:ring-1 focus:ring-enfasis';
    $etiqueta = 'block text-sm font-medium text-tinta';
    $mensaje = 'mt-1 text-sm text-red-700';
    $medidas = $catalogo['medidas'];
@endphp

<section data-linea data-indice="{{ $i }}" class="rounded-lg border border-linea bg-lienzo p-5 shadow-sm">
    <div class="flex items-center justify-between gap-3">
        <h2 data-titulo class="font-semibold text-tinta">Producto</h2>
        <button type="button" data-quitar class="text-sm text-suave underline transition hover:text-tinta">Quitar</button>
    </div>

    <div class="mt-4 space-y-4">
        <div>
            <label for="linea-{{ $i }}-category" class="{{ $etiqueta }}">Producto</label>
            <select id="linea-{{ $i }}-category" name="lines[{{ $i }}][category]" data-campo="category" data-obligatorio required class="{{ $entrada }}">
                <option value="">Elige un producto</option>
                <optgroup label="Con precio sugerido al momento">
                    @foreach ($catalogo['categorias'] as $slug => $categoria)
                        @if ($categoria['automatico'])
                            <option value="{{ $slug }}" {{ $v('category') === $slug ? 'selected' : '' }}>{{ $categoria['nombre'] }}</option>
                        @endif
                    @endforeach
                </optgroup>
                <optgroup label="El taller te da el precio">
                    @foreach ($catalogo['categorias'] as $slug => $categoria)
                        @if (! $categoria['automatico'])
                            <option value="{{ $slug }}" {{ $v('category') === $slug ? 'selected' : '' }}>{{ $categoria['nombre'] }}</option>
                        @endif
                    @endforeach
                </optgroup>
            </select>
            <p class="{{ $mensaje }}">{{ $error('category') }}</p>
        </div>

        {{-- Solo para productos con precio automático: espejos, marcos y policarbonato. --}}
        <div data-grupo="auto">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="linea-{{ $i }}-shape" class="{{ $etiqueta }}">Forma</label>
                    <select id="linea-{{ $i }}-shape" name="lines[{{ $i }}][shape]" data-campo="shape" data-obligatorio required class="{{ $entrada }}">
                        <option value="">Elige la forma</option>
                        @foreach ($catalogo['formas'] as $clave => $nombre)
                            <option value="{{ $clave }}" {{ $v('shape') === $clave ? 'selected' : '' }}>{{ $nombre }}</option>
                        @endforeach
                    </select>
                    <p class="{{ $mensaje }}">{{ $error('shape') }}</p>
                </div>

                <div>
                    <label for="linea-{{ $i }}-material_id" class="{{ $etiqueta }}">Material</label>
                    <select id="linea-{{ $i }}-material_id" name="lines[{{ $i }}][material_id]" data-campo="material_id" data-obligatorio required class="{{ $entrada }}">
                        <option value="">Elige el material</option>
                        @foreach ($catalogo['categorias'] as $slug => $categoria)
                            @if ($categoria['automatico'])
                                <optgroup label="{{ $categoria['nombre'] }}">
                                    @foreach ($categoria['materiales'] as $material)
                                        <option value="{{ $material['id'] }}" {{ $v('material_id') === (string) $material['id'] ? 'selected' : '' }}>{{ $material['etiqueta'] }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                    <p class="{{ $mensaje }}">{{ $error('material_id') }}</p>
                </div>
            </div>
        </div>

        {{-- Medidas: obligatorias con precio automático y aproximadas (opcionales) con asesor. --}}
        <div data-grupo="medidas">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="linea-{{ $i }}-width_cm" class="{{ $etiqueta }}"><span data-etiqueta-ancho>Ancho (cm)</span></label>
                    <input id="linea-{{ $i }}-width_cm" name="lines[{{ $i }}][width_cm]" type="number" inputmode="numeric" step="1"
                        min="{{ $medidas['minimo_cm'] }}" max="{{ $medidas['lado_largo_maximo_cm'] }}" value="{{ $v('width_cm') }}"
                        data-campo="width_cm" class="{{ $entrada }}">
                    <p class="{{ $mensaje }}">{{ $error('width_cm') }}</p>
                </div>

                <div data-grupo="alto">
                    <label for="linea-{{ $i }}-height_cm" class="{{ $etiqueta }}">Alto (cm)</label>
                    <input id="linea-{{ $i }}-height_cm" name="lines[{{ $i }}][height_cm]" type="number" inputmode="numeric" step="1"
                        min="{{ $medidas['minimo_cm'] }}" max="{{ $medidas['lado_largo_maximo_cm'] }}" value="{{ $v('height_cm') }}"
                        data-campo="height_cm" class="{{ $entrada }}">
                    <p class="{{ $mensaje }}">{{ $error('height_cm') }}</p>
                </div>
            </div>
            <p data-ayuda-medidas class="mt-2 text-xs text-suave">
                Desde {{ $medidas['minimo_cm'] }} × {{ $medidas['minimo_cm'] }} cm hasta {{ $medidas['lado_corto_maximo_cm'] }} × {{ $medidas['lado_largo_maximo_cm'] }} cm.
            </p>
        </div>

        {{-- Marco: obligatorio en marcos, opcional en espejos y no aplica en policarbonato. --}}
        <div data-grupo="marco">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="linea-{{ $i }}-frame_line" class="{{ $etiqueta }}">Marco</label>
                    <select id="linea-{{ $i }}-frame_line" name="lines[{{ $i }}][frame_line]" data-campo="frame_line" class="{{ $entrada }}">
                        <option value="" data-vacia>Sin marco</option>
                        @foreach ($catalogo['marcos'] as $clave => $nombre)
                            <option value="{{ $clave }}" {{ $v('frame_line') === $clave ? 'selected' : '' }}>{{ $nombre }}</option>
                        @endforeach
                    </select>
                    <p class="{{ $mensaje }}">{{ $error('frame_line') }}</p>
                </div>

                <div data-grupo="tono">
                    <label for="linea-{{ $i }}-frame_tone" class="{{ $etiqueta }}">Tono del marco</label>
                    <select id="linea-{{ $i }}-frame_tone" name="lines[{{ $i }}][frame_tone]" data-campo="frame_tone" class="{{ $entrada }}">
                        <option value="">Elige el tono</option>
                        @foreach ($catalogo['tonos'] as $clave => $nombre)
                            <option value="{{ $clave }}" {{ $v('frame_tone') === $clave ? 'selected' : '' }}>{{ $nombre }}</option>
                        @endforeach
                    </select>
                    <p class="{{ $mensaje }}">{{ $error('frame_tone') }}</p>
                </div>
            </div>
        </div>

        <div data-grupo="instalacion">
            <label class="flex items-center gap-2 text-sm text-cuerpo">
                <input type="checkbox" name="lines[{{ $i }}][installed]" value="1" data-campo="installed" {{ $v('installed') === '1' ? 'checked' : '' }}
                    class="size-4 rounded border-linea-fuerte text-enfasis focus:ring-enfasis">
                Con instalación (${{ number_format($catalogo['instalacionPorM2'], 0) }} por m²)
            </label>
            <p class="{{ $mensaje }}">{{ $error('installed') }}</p>
        </div>

        <div data-grupo="detalles">
            <div class="grid gap-4 sm:grid-cols-4">
                <div>
                    <label for="linea-{{ $i }}-quantity" class="{{ $etiqueta }}">Piezas</label>
                    <input id="linea-{{ $i }}-quantity" name="lines[{{ $i }}][quantity]" type="number" inputmode="numeric" step="1" min="1" max="99"
                        value="{{ $v('quantity') !== '' ? $v('quantity') : '1' }}" data-campo="quantity" data-obligatorio required class="{{ $entrada }}">
                    <p class="{{ $mensaje }}">{{ $error('quantity') }}</p>
                </div>

                <div class="sm:col-span-3">
                    <label for="linea-{{ $i }}-notes" class="{{ $etiqueta }}"><span data-etiqueta-notas>Notas (opcional)</span></label>
                    <textarea id="linea-{{ $i }}-notes" name="lines[{{ $i }}][notes]" rows="2" maxlength="255" data-campo="notes"
                        class="{{ $entrada }}">{{ $v('notes') }}</textarea>
                    <p class="{{ $mensaje }}">{{ $error('notes') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>
