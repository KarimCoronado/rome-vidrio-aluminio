<x-correo-base :titulo="'El taller respondió tu cotización '.$quote->folio()">
    <p style="margin:0 0 16px 0;">Hola, {{ $nombre }}:</p>

    <p style="margin:0 0 16px 0;">El taller respondió tu cotización <strong>{{ $quote->folio() }}</strong>.</p>

    @if ($quote->response)
        <div style="margin:0 0 16px 0;padding:14px 16px;background-color:#EEE9DF;border-left:4px solid #2C3B4D;border-radius:4px;color:#111827;">
            <p style="margin:0 0 6px 0;font-size:13px;font-weight:bold;color:#2C3B4D;">Mensaje del taller</p>
            <p style="margin:0;">{!! nl2br(e($quote->response)) !!}</p>
        </div>
    @endif

    <x-correo-lineas :quote="$quote" />

    <x-correo-boton :url="$url">Ver mi cotización</x-correo-boton>

    <p style="margin:0;font-size:14px;color:#4b5563;">
        {{ config('negocio.cotizacion.aviso_whatsapp') }}
        <a href="{{ config('negocio.whatsapp_url') }}" style="color:#2C3B4D;">Abrir WhatsApp</a>
    </p>
</x-correo-base>
