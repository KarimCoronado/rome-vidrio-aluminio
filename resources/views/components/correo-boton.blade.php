{{-- Botón de los correos: un enlace con aspecto de botón. --}}
@props(['url'])

<p style="margin:24px 0;">
    <a href="{{ $url }}" style="display:inline-block;background-color:#2C3B4D;color:#ffffff;padding:12px 24px;border-radius:6px;font-weight:bold;font-size:15px;text-decoration:none;">{{ $slot }}</a>
</p>
