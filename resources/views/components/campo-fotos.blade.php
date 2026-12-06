{{-- Campo para elegir fotos de una cotización: JPG o PNG, con tope de piezas y de peso. El navegador avisa antes de enviar; el servidor vuelve a validar todo. --}}
@props(['max' => \App\Services\FotosDeCotizacion::MAX_FOTOS, 'id' => 'fotos', 'obligatorio' => false, 'etiqueta' => 'Fotos de referencia (opcional)'])

@php
    $pesoMaximoKb = \App\Services\FotosDeCotizacion::MAX_KB;
@endphp

<div>
    <label for="{{ $id }}" class="block text-sm font-medium text-tinta">{{ $etiqueta }}</label>
    <p id="{{ $id }}-ayuda" class="mt-1 text-xs text-suave">
        JPG o PNG, hasta {{ $pesoMaximoKb / 1024 }} MB cada una. Puedes adjuntar hasta {{ $max }} {{ $max === 1 ? 'foto' : 'fotos' }}.
    </p>
    <input id="{{ $id }}" type="file" name="photos[]" multiple accept="image/jpeg,image/png" @required($obligatorio)
        aria-describedby="{{ $id }}-ayuda {{ $id }}-error"
        data-campo-fotos data-max="{{ $max }}" data-max-bytes="{{ $pesoMaximoKb * 1024 }}"
        class="mt-2 block w-full text-sm text-cuerpo file:mr-4 file:rounded-md file:border-0 file:bg-realce file:px-4 file:py-2 file:text-sm file:font-medium file:text-tinta hover:file:bg-bloque">
    <p id="{{ $id }}-error" role="alert" aria-live="polite" class="mt-1 text-sm text-red-700">{{ $errors->first('photos') ?: $errors->first('photos.*') }}</p>
</div>

@once
    <script>
        // Revisión en el navegador al elegir las fotos: cantidad, tipo y peso. No sustituye a la del servidor.
        document.addEventListener('change', function (evento) {
            var campo = evento.target;
            if (!campo.hasAttribute || !campo.hasAttribute('data-campo-fotos')) { return; }

            var maximo = Number(campo.getAttribute('data-max'));
            var pesoMaximo = Number(campo.getAttribute('data-max-bytes'));
            var archivos = Array.prototype.slice.call(campo.files);
            var mensaje = '';

            if (archivos.length > maximo) {
                mensaje = 'Elige hasta ' + maximo + (maximo === 1 ? ' foto.' : ' fotos.');
            } else if (archivos.some(function (a) { return a.type !== 'image/jpeg' && a.type !== 'image/png'; })) {
                mensaje = 'Solo se aceptan fotos JPG o PNG.';
            } else if (archivos.some(function (a) { return a.size > pesoMaximo; })) {
                mensaje = 'Cada foto puede pesar hasta ' + (pesoMaximo / 1048576) + ' MB.';
            }

            // setCustomValidity impide enviar el formulario mientras haya un problema, y el aviso se ve en la página.
            campo.setCustomValidity(mensaje);
            document.getElementById(campo.id + '-error').textContent = mensaje;
        });
    </script>
@endonce
