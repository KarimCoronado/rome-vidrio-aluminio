@foreach ($quote->lines as $linea)
- {!! $linea->producto() !!} ({{ $linea->quantity }} {{ (int) $linea->quantity === 1 ? 'pieza' : 'piezas' }})
@foreach ($linea->detalles() as $detalle)
  {!! $detalle !!}
@endforeach
@if ($linea->notes)
  Nota: {!! $linea->notes !!}
@endif
@if ($linea->tienePrecio())
  ${{ number_format((float) $linea->precioUnitario(), 2) }} por pieza {{ $linea->confirmed_price !== null ? '(confirmado por el taller)' : '(precio sugerido)' }} - subtotal ${{ number_format((float) $linea->subtotal, 2) }}
@else
  El taller te dará el precio de este producto.
@endif

@endforeach
Total: {{ $quote->total !== null ? '$'.number_format((float) $quote->total, 2) : 'por confirmar (falta el precio de algún producto)' }}
{{ config('negocio.cotizacion.aviso_precios') }} Ninguna pieza cuesta menos de ${{ number_format((float) config('precios.precio_minimo'), 0) }}.
