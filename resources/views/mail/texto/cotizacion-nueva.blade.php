{!! $cliente->name !!} ({{ $cliente->email }}) mandó la cotización {{ $quote->folio() }}.

@include('mail.texto._lineas')
@if ($quote->notes)

Notas del cliente: {!! $quote->notes !!}
@endif

Revisar en el panel: {{ $url }}

Si respondes este correo, tu respuesta le llega directo al cliente.
