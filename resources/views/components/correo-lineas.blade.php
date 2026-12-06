{{--
    Productos de una cotización y su total, para los correos. Cada producto trae lo que se pidió
    y su precio: "confirmado por el taller" si ya lo fijó, "sugerido" si es el calculado por el sistema,
    o el aviso de que el taller lo dará los productos que no tienen precio automático.
--}}
@props(['quote'])

@php
    $dinero = fn ($monto) => '$'.number_format((float) $monto, 2);
@endphp

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0;">
    @foreach ($quote->lines as $linea)
        <tr>
            <td style="padding:14px 0;border-top:1px solid #e5e7eb;">
                <p style="margin:0;font-weight:bold;color:#111827;">
                    {{ $linea->producto() }}
                    <span style="font-weight:normal;color:#6b7280;"> · {{ $linea->quantity }} {{ (int) $linea->quantity === 1 ? 'pieza' : 'piezas' }}</span>
                </p>
                @foreach ($linea->detalles() as $detalle)
                    <p style="margin:2px 0 0 0;font-size:14px;color:#4b5563;">{{ $detalle }}</p>
                @endforeach
                @if ($linea->notes)
                    <p style="margin:6px 0 0 0;font-size:14px;color:#374151;"><em>{{ $linea->notes }}</em></p>
                @endif
                @if ($linea->tienePrecio())
                    <p style="margin:8px 0 0 0;font-size:14px;color:#111827;">
                        {{ $dinero($linea->precioUnitario()) }} por pieza {{ $linea->confirmed_price !== null ? '(confirmado por el taller)' : '(precio sugerido)' }}
                        · <strong>{{ $dinero($linea->subtotal) }}</strong>
                    </p>
                @else
                    <p style="margin:8px 0 0 0;font-size:14px;color:#6b7280;">El taller te dará el precio de este producto.</p>
                @endif
            </td>
        </tr>
    @endforeach
    <tr>
        <td style="padding:14px 0;border-top:2px solid #2C3B4D;">
            <p style="margin:0;font-size:16px;font-weight:bold;color:#111827;">
                Total:
                @if ($quote->total !== null)
                    {{ $dinero($quote->total) }}
                @else
                    <span style="font-weight:normal;color:#6b7280;">por confirmar (falta el precio de algún producto)</span>
                @endif
            </p>
            <p style="margin:6px 0 0 0;font-size:12px;color:#6b7280;">
                {{ config('negocio.cotizacion.aviso_precios') }} Ninguna pieza cuesta menos de ${{ number_format((float) config('precios.precio_minimo'), 0) }}.
            </p>
        </td>
    </tr>
</table>
