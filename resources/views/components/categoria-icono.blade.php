{{--
    Ilustración de línea para cada categoría. Se usa mientras el taller entrega fotos reales.
    Hereda el color del texto (currentColor); el tamaño se pasa con class="size-20".
--}}
@props(['slug'])

@php
    $trazos = [
        'marcos' => '<rect x="8" y="8" width="32" height="32"/><rect x="15" y="15" width="18" height="18"/>',
        'espejos' => '<circle cx="24" cy="20" r="12"/><path d="M24 32v10M17 42h14M17 16a8 8 0 0 1 5-5"/>',
        'policarbonato' => '<rect x="6" y="10" width="36" height="28" rx="2"/><path d="M6 18q4.5-5 9 0t9 0t9 0t9 0M6 25q4.5-5 9 0t9 0t9 0t9 0M6 32q4.5-5 9 0t9 0t9 0t9 0"/>',
        'mosquiteros' => '<rect x="8" y="8" width="32" height="32"/><path d="M16 8v32M24 8v32M32 8v32M8 16h32M8 24h32M8 32h32"/>',
        'puertas-de-bano' => '<rect x="13" y="6" width="22" height="36"/><rect x="18" y="11" width="12" height="16"/><circle cx="31" cy="34" r="1"/>',
        'canceles-de-bano' => '<rect x="7" y="8" width="15" height="32"/><rect x="26" y="8" width="15" height="32"/><path d="M19 22v8M29 22v8"/>',
        'ventanas' => '<rect x="8" y="8" width="32" height="32"/><path d="M24 8v32M8 24h32"/>',
    ][$slug] ?? '<rect x="8" y="8" width="32" height="32"/>';
@endphp

<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.5"
    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'size-16']) }}>
    {!! $trazos !!}
</svg>
