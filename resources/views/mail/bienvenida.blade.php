<x-correo-base :titulo="'Bienvenido a '.config('negocio.nombre')">
    <p style="margin:0 0 16px 0;">Hola, {{ $nombre }}:</p>

    <p style="margin:0 0 16px 0;">Tu correo quedó confirmado y tu cuenta ya está lista. Desde ella puedes:</p>

    <ul style="margin:0 0 16px 0;padding-left:20px;">
        <li style="margin-bottom:6px;">Cotizar espejos, marcos con doble cristal y policarbonato, con un precio sugerido al momento.</li>
        <li style="margin-bottom:6px;">Pedir mosquiteros, puertas y canceles de baño y ventanas: el taller te asesora y te da el precio.</li>
        <li style="margin-bottom:6px;">Ver el estado de tus cotizaciones y la respuesta del taller.</li>
    </ul>

    <x-correo-boton :url="$url">Pedir una cotización</x-correo-boton>

    <p style="margin:0;font-size:14px;color:#4b5563;">
        ¿Dudas? Escríbenos por WhatsApp y un empleado del taller te ayuda.
        <a href="{{ config('negocio.whatsapp_url') }}" style="color:#2C3B4D;">Abrir WhatsApp</a>
    </p>
</x-correo-base>
