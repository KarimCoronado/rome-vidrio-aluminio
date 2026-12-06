<x-correo-base :titulo="'Confirma tu correo'">
    <p style="margin:0 0 16px 0;">Hola, {{ $nombre }}:</p>

    <p style="margin:0 0 16px 0;">
        Gracias por crear tu cuenta en {{ config('negocio.nombre') }}. Confirma tu correo para poder pedir cotizaciones.
    </p>

    <x-correo-boton :url="$url">Confirmar mi correo</x-correo-boton>

    <p style="margin:0 0 12px 0;font-size:14px;color:#4b5563;">
        El enlace vence en {{ $minutos }} minutos. Si no creaste esta cuenta, puedes ignorar este mensaje.
    </p>
    <p style="margin:0;font-size:12px;color:#6b7280;word-break:break-all;">
        Si el botón no funciona, copia y pega este enlace en tu navegador:<br>{{ $url }}
    </p>
</x-correo-base>
