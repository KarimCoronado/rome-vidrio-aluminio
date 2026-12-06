Hola, {!! $nombre !!}:

El taller respondió tu cotización {{ $quote->folio() }}.
@if ($quote->response)

Mensaje del taller:
{!! $quote->response !!}
@endif

@include('mail.texto._lineas')

Ver mi cotización: {{ $url }}

{{ config('negocio.cotizacion.aviso_whatsapp') }} {{ config('negocio.whatsapp_url') }}
