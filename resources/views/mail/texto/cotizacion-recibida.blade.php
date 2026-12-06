Hola, {!! $nombre !!}:

Recibimos tu cotización {{ $quote->folio() }}. El taller la revisará y te responderá. Mientras tanto puedes ver su estado en tu cuenta.

@include('mail.texto._lineas')
@if ($quote->notes)

Tus notas: {!! $quote->notes !!}
@endif

Ver mi cotización: {{ $url }}

{{ config('negocio.cotizacion.aviso_whatsapp') }} {{ config('negocio.whatsapp_url') }}
