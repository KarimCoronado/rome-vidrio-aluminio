<x-correo-base :titulo="'Restablece tu contraseña'">
    <p style="margin:0 0 16px 0;">Hola, {{ $nombre }}:</p>

    <p style="margin:0 0 16px 0;">Recibimos una solicitud para restablecer la contraseña de tu cuenta.</p>

    <x-correo-boton :url="$url">Elegir una contraseña nueva</x-correo-boton>

    <p style="margin:0 0 12px 0;font-size:14px;color:#4b5563;">
        El enlace vence en {{ $minutos }} minutos. Si no lo pediste, no hace falta que hagas nada: tu contraseña sigue igual.
    </p>
    <p style="margin:0;font-size:12px;color:#6b7280;word-break:break-all;">
        Si el botón no funciona, copia y pega este enlace en tu navegador:<br>{{ $url }}
    </p>
</x-correo-base>
