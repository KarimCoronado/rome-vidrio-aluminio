{{--
    Foto de la categoría si existe en public/images/categorias/{slug}.jpg; si no, el icono de línea.
    Para agregar una foto basta con copiar el archivo con el nombre de la categoría (por ejemplo espejos.jpg).
--}}
@props(['slug', 'nombre', 'iconoClase' => 'size-20'])

@php
    $ruta = "images/categorias/{$slug}.jpg";
    $hayFoto = file_exists(public_path($ruta));
@endphp

@if ($hayFoto)
    <img src="{{ asset($ruta) }}" alt="{{ $nombre }}" loading="lazy"
        class="size-full object-cover transition duration-500 group-hover:scale-110">
@else
    <x-categoria-icono :slug="$slug" :class="$iconoClase.' transition duration-500 group-hover:scale-110'" />
@endif