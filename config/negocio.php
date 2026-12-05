<?php

/*
 * Datos del negocio en un solo lugar. El aviso naranja, el botón de WhatsApp,
 * el pie de página y el mapa leen de aquí. Reemplaza los valores provisionales.
 */

// Formato internacional, solo dígitos, sin "+" ni espacios (México: 52 + 10 dígitos).
$whatsapp = '520000000000';
$direccion = 'Dirección pendiente';
$mensajeWhatsapp = 'Hola, quiero asesoría para una cotización.';

return [
    'nombre' => 'ROME Vidrio y Aluminio',
    'eslogan' => 'Vidrio y aluminio hechos a tu medida',
    'horario' => 'Horario pendiente',

    'whatsapp' => $whatsapp,
    'direccion' => $direccion,

    'whatsapp_url' => 'https://wa.me/'.$whatsapp.'?text='.rawurlencode($mensajeWhatsapp),
    'maps_url' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($direccion),
    'maps_embed_url' => 'https://maps.google.com/maps?q='.rawurlencode($direccion).'&output=embed',
];
