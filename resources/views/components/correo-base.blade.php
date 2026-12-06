{{--
    Marco de todos los correos del sitio: franja azul con el nombre del negocio, el mensaje y un pie con
    cómo contactar al taller. Es HTML de tablas con estilos en línea porque los programas de correo no
    entienden CSS externo. Colores de la marca: azul #2C3B4D, noche #1B2632, crema #EEE9DF, arena #C9C1B1.
--}}
@props(['titulo'])

<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $titulo }}</title>
</head>
<body style="margin:0;padding:0;background-color:#EEE9DF;font-family:Arial,Helvetica,sans-serif;color:#374151;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#EEE9DF;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;">
                    <tr>
                        <td style="background-color:#2C3B4D;padding:20px 24px;border-radius:8px 8px 0 0;color:#ffffff;font-size:20px;font-weight:bold;">
                            {{ config('negocio.nombre') }}
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#ffffff;padding:28px 24px;font-size:15px;line-height:1.6;color:#374151;">
                            {{ $slot }}
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#1B2632;padding:18px 24px;border-radius:0 0 8px 8px;font-size:12px;line-height:1.7;color:#C9C1B1;">
                            {{ config('negocio.nombre') }}<br>
                            {{ config('negocio.direccion') }}<br>
                            WhatsApp: {{ config('negocio.telefono') }} ·
                            <a href="mailto:{{ config('negocio.correo') }}" style="color:#FFB162;">{{ config('negocio.correo') }}</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
