<x-correo-base :titulo="'Recibimos tu cotización '.$quote->folio()">
    <p style="margin:0 0 16px 0;">Hola, {{ $nombre }}:</p>

    <p style="margin:0 0 16px 0;">
        Recibimos tu cotización <strong>{{ $quote->folio() }}</strong>. El taller la revisará y te responderá.
        Mientras tanto puedes ver su estado en tu cuenta.
    </p>

    <x-correo-lineas :quote="$quote" />

    @if ($quote->notes)
        <p style="margin:0 0 8px 0;font-size:14px;"><strong>Tus notas:</strong> {{ $quote->notes }}</p>
    @endif

    <x-correo-boton :url="$url">Ver mi cotización</x-correo-boton>

    <p style="margin:0;font-size:14px;color:#4b5563;">
        {{ config('negocio.cotizacion.aviso_whatsapp') }}
        <a href="{{ config('negocio.whatsapp_url') }}" style="color:#2C3B4D;">Abrir WhatsApp</a>
    </p>
</x-correo-base>
