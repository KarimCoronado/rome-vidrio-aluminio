{{-- Etiqueta con el estado de una cotización: ámbar mientras está pendiente y verde cuando el taller la respondió. --}}
@props(['estado'])

<span @class([
    'rounded-full px-2.5 py-0.5 text-xs font-medium',
    'bg-amber-100 text-amber-900' => $estado === 'pendiente',
    'bg-emerald-100 text-emerald-900' => $estado !== 'pendiente',
])>{{ \App\Models\Quote::ESTADOS[$estado] ?? $estado }}</span>
