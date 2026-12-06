<?php

/*
 * Datos y textos del negocio en un solo lugar. La portada, el pie de página, el aviso naranja
 * y los botones de WhatsApp y mapa leen de aquí: para cambiar un texto basta con editar este archivo.
 */

// WhatsApp en formato internacional, solo dígitos y sin "+" (México: 52 + 10 dígitos).
$whatsapp = '523322548379';
$direccion = 'Av. Plutarco Elías Calles 265A, San Andrés, 44750 Guadalajara, Jal., México';
$mensajeWhatsapp = 'Hola, quiero asesoría para una cotización.';

return [
    'nombre' => 'ROME Vidrio y Aluminio',
    'eslogan' => 'Convierte un espacio en una experiencia',
    'descripcion_corta' => 'Personal capacitado con más de 20 años de experiencia. Todo se fabrica bajo pedido, a la medida de tu espacio y de tu presupuesto.',

    'descripcion' => [
        'En ROME Vidrio y Aluminio transformamos tus ideas en soluciones a la medida. Nos especializamos en el diseño, fabricación e instalación de soluciones para el hogar y los negocios, combinando calidad, funcionalidad y diseño en cada proyecto.',
        'Contamos con personal capacitado y más de 20 años de experiencia, ofreciendo atención personalizada y soluciones que se adaptan a las necesidades, espacios y presupuestos de cada cliente.',
    ],

    'publico' => 'Trabajamos para el hogar y para los negocios: espacios residenciales, comerciales y proyectos especiales, desde un espejo sencillo hasta un proyecto arquitectónico de gran dimensión.',

    'frases' => [
        'Personal capacitado con más de 20 años de experiencia.',
        'Nos ajustamos a tu espacio y a tu presupuesto.',
        'Transformamos tus ideas en soluciones a la medida.',
        'Calidad, funcionalidad y diseño en cada proyecto.',
    ],

    'destacado' => [
        'titulo' => 'Desde un espejo hasta un proyecto arquitectónico, hacemos realidad tus ideas.',
        'texto' => 'En ROME Vidrio y Aluminio, el límite de nuestros proyectos está en lo que imaginas. Diseñamos, fabricamos e instalamos soluciones a la medida de cada espacio.',
    ],

    'servicios' => [
        'Cristal y vidrio' => [
            'Espejos sencillos y decorativos a la medida',
            'Canceles de baño',
            'Puertas de cristal',
            'Divisiones de cristal',
            'Barandales de cristal',
            'Pasamanos',
            'Domos de cristal',
            'Fachadas de cristal',
            'Ventanales',
            'Cristales fijos y móviles',
        ],
        'Aluminio' => [
            'Ventanas de aluminio',
            'Puertas de aluminio',
            'Puertas corredizas',
            'Puertas abatibles',
            'Canceles de aluminio',
            'Ventanales de aluminio',
            'Divisiones de aluminio',
            'Estructuras y soluciones personalizadas',
        ],
        'Proyectos especiales' => [
            'Domos a la medida',
            'Fachadas arquitectónicas',
            'Combinaciones de vidrio y aluminio',
            'Diseños especiales para hogares y negocios',
            'Fabricación e instalación de proyectos personalizados',
        ],
    ],

    'frase_contacto' => '¿Tienes un proyecto en mente? En ROME estamos listos para ayudarte a hacerlo realidad. Contáctanos y solicita tu cotización.',

    // Pendiente: mientras sea null, las vistas no muestran el horario.
    'horario' => null,

    'telefono' => '33 2254 8379',
    'correo' => 'rome.proyectos@gmail.com',
    'whatsapp' => $whatsapp,
    'direccion' => $direccion,

    'instagram_usuario' => '@rome.proyectos',
    'instagram_url' => 'https://www.instagram.com/rome.proyectos/',
    'facebook_url' => 'https://www.facebook.com/profile.php?id=61592634142222',

    'whatsapp_url' => 'https://wa.me/'.$whatsapp.'?text='.rawurlencode($mensajeWhatsapp),
    'maps_url' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($direccion),
    'maps_embed_url' => 'https://maps.google.com/maps?q='.rawurlencode($direccion).'&output=embed',

    // Avisos que acompañan a las cotizaciones (formulario, detalle y correos).
    'cotizacion' => [
        'aviso_precios' => 'Los precios no incluyen IVA y son sugeridos: el taller los confirma antes de fabricar.',
        'aviso_whatsapp' => '¿Dudas con los precios? Escríbenos por WhatsApp y un empleado del taller te asesora.',
    ],

    /*
     * Proveedores que se mencionan bajo los botones de la portada, en texto pequeño y gris.
     * Escribe un nombre por línea; mientras la lista esté vacía no se muestra nada.
     * Ejemplo: 'proveedores' => ['Nombre uno', 'Nombre dos'],
     */
    'proveedores' => [],

    /*
     * Logotipos (archivos en public/images/logo). Son negros con fondo transparente; en modo oscuro
     * las vistas los invierten a blanco. "encabezado" va junto al nombre en la barra superior y
     * "portada" arriba del lema de la página de inicio. Si cambias un archivo, actualiza ancho y alto.
     */
    'logos' => [
        'encabezado' => [
            'archivo' => 'images/logo/rome-encabezado.png',
            'alt' => 'Logotipo de ROME Diseño y Arquitectura',
            'ancho' => 320,
            'alto' => 146,
        ],
        'portada' => [
            'archivo' => 'images/logo/rome-portada.png',
            'alt' => 'Logotipo de ROME Diseño y Arquitectura',
            'ancho' => 400,
            'alto' => 566,
        ],
    ],
];
