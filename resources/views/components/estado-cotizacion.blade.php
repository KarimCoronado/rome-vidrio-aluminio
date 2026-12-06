{{-- Etiqueta con el estado de una cotización: ámbar mientras está pendiente, verde cuando el taller la respondió y gris si el cliente la canceló. --}}
@props(['estado'])

<span @class([
    'rounded-full px-2.5 py-0.5 text-xs font-medium',
    'bg-amber-100 text-amber-900' => $estado === 'pendiente',
    'bg-emerald-100 text-emerald-900' => $estado === 'respondida',
    'bg-gray-200 text-gray-800' => ! in_array($estado, ['pendiente', 'respondida'], true),
])>{{ \App\Models\Quote::ESTADOS[$estado] ?? $estado }}</span>
