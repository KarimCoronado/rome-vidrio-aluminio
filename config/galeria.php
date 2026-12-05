<?php

/*
 * Fotos reales del taller. Para agregar un trabajo a la galería de una categoría:
 *   1. Copia la foto grande (unos 1200 px de lado largo) y su miniatura (unos 520 px) a
 *      public/images/trabajos/{categoria}/.
 *   2. Agrega un elemento a la lista de esa categoría con su texto 'alt': describe lo que se ve,
 *      porque es lo que lee un lector de pantalla y lo que se muestra si la foto no carga.
 *   3. 'ancho' y 'alto' son los de la miniatura; el navegador los usa para reservar el espacio
 *      mientras carga y la página no "salta". GaleriaTest comprueba que coincidan con el archivo.
 * Las portadas de categoría son archivos sueltos: public/images/categorias/{categoria}.jpg.
 */

return [
    'trabajos' => [
        'espejos' => [
            [
                'mini' => 'images/trabajos/espejos/01-mini.jpg',
                'grande' => 'images/trabajos/espejos/01.jpg',
                'alt' => 'Espejo grande a la medida con iluminación LED morada en todo el contorno',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/espejos/02-mini.jpg',
                'grande' => 'images/trabajos/espejos/02.jpg',
                'alt' => 'Espejos circulares de distintos tamaños en una composición decorativa sobre la pared',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/espejos/03-mini.jpg',
                'grande' => 'images/trabajos/espejos/03.jpg',
                'alt' => 'Espejo cuadrado con marco plateado de molduras',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/espejos/04-mini.jpg',
                'grande' => 'images/trabajos/espejos/04.jpg',
                'alt' => 'Espejo sin marco con canto pulido colgado en la pared',
                'ancho' => 390,
                'alto' => 520,
            ],
        ],
        'marcos' => [
            [
                'mini' => 'images/trabajos/marcos/01-mini.jpg',
                'grande' => 'images/trabajos/marcos/01.jpg',
                'alt' => 'Marco negro con vidrio para diploma, trabajo terminado',
                'ancho' => 520,
                'alto' => 390,
            ],
            [
                'mini' => 'images/trabajos/marcos/02-mini.jpg',
                'grande' => 'images/trabajos/marcos/02.jpg',
                'alt' => 'Otro ángulo del marco negro con vidrio para diploma',
                'ancho' => 390,
                'alto' => 520,
            ],
        ],
        'mosquiteros' => [
            [
                'mini' => 'images/trabajos/mosquiteros/01-mini.jpg',
                'grande' => 'images/trabajos/mosquiteros/01.jpg',
                'alt' => 'Mosquitero con marco de aluminio negro y malla fina',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/mosquiteros/02-mini.jpg',
                'grande' => 'images/trabajos/mosquiteros/02.jpg',
                'alt' => 'Bastidor de mosquitero en aluminio negro con malla',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/mosquiteros/03-mini.jpg',
                'grande' => 'images/trabajos/mosquiteros/03.jpg',
                'alt' => 'Detalle de la malla y de la esquina de un mosquitero de aluminio negro',
                'ancho' => 390,
                'alto' => 520,
            ],
        ],
        'puertas-de-bano' => [
            [
                'mini' => 'images/trabajos/puertas-de-bano/01-mini.jpg',
                'grande' => 'images/trabajos/puertas-de-bano/01.jpg',
                'alt' => 'Puerta de aluminio blanco con vidrio esmerilado decorado y panel inferior de lamas',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/puertas-de-bano/02-mini.jpg',
                'grande' => 'images/trabajos/puertas-de-bano/02.jpg',
                'alt' => 'Puerta de aluminio blanco con vidrio esmerilado vista en ángulo',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/puertas-de-bano/03-mini.jpg',
                'grande' => 'images/trabajos/puertas-de-bano/03.jpg',
                'alt' => 'Puerta de aluminio blanco con vidrio esmerilado junto a un integrante del taller para apreciar su tamaño',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/puertas-de-bano/04-mini.jpg',
                'grande' => 'images/trabajos/puertas-de-bano/04.jpg',
                'alt' => 'Puerta abatible de aluminio negro con vidrio esmerilado',
                'ancho' => 390,
                'alto' => 520,
            ],
        ],
        'canceles-de-bano' => [
            [
                'mini' => 'images/trabajos/canceles-de-bano/01-mini.jpg',
                'grande' => 'images/trabajos/canceles-de-bano/01.jpg',
                'alt' => 'Cancel de baño corredizo con marco de aluminio y vidrio esmerilado',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/canceles-de-bano/02-mini.jpg',
                'grande' => 'images/trabajos/canceles-de-bano/02.jpg',
                'alt' => 'Cancel de baño corredizo con marco de aluminio negro y vidrio esmerilado',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/canceles-de-bano/03-mini.jpg',
                'grande' => 'images/trabajos/canceles-de-bano/03.jpg',
                'alt' => 'Cancel de baño corredizo con vidrio esmerilado decorado y marco de aluminio natural',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/canceles-de-bano/04-mini.jpg',
                'grande' => 'images/trabajos/canceles-de-bano/04.jpg',
                'alt' => 'Cancel de baño de tres secciones con paneles de vidrio esmerilado y bronce',
                'ancho' => 520,
                'alto' => 390,
            ],
            [
                'mini' => 'images/trabajos/canceles-de-bano/05-mini.jpg',
                'grande' => 'images/trabajos/canceles-de-bano/05.jpg',
                'alt' => 'Cancel de baño con vidrio esmerilado decorado instalado en un baño pequeño',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/canceles-de-bano/06-mini.jpg',
                'grande' => 'images/trabajos/canceles-de-bano/06.jpg',
                'alt' => 'Cancel de baño de dos hojas con vidrio esmerilado instalado junto al lavabo',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/canceles-de-bano/07-mini.jpg',
                'grande' => 'images/trabajos/canceles-de-bano/07.jpg',
                'alt' => 'Cancel de baño de aluminio blanco con vidrio esmerilado liso',
                'ancho' => 390,
                'alto' => 520,
            ],
        ],
        'ventanas' => [
            [
                'mini' => 'images/trabajos/ventanas/01-mini.jpg',
                'grande' => 'images/trabajos/ventanas/01.jpg',
                'alt' => 'Puerta corrediza de aluminio negro con vidrio templado hacia un balcón',
                'ancho' => 520,
                'alto' => 390,
            ],
            [
                'mini' => 'images/trabajos/ventanas/02-mini.jpg',
                'grande' => 'images/trabajos/ventanas/02.jpg',
                'alt' => 'Ventana corrediza de aluminio blanco con vidrio esmerilado y claro',
                'ancho' => 390,
                'alto' => 520,
            ],
            [
                'mini' => 'images/trabajos/ventanas/03-mini.jpg',
                'grande' => 'images/trabajos/ventanas/03.jpg',
                'alt' => 'Ventana corrediza de aluminio natural recién instalada',
                'ancho' => 520,
                'alto' => 390,
            ],
            [
                'mini' => 'images/trabajos/ventanas/04-mini.jpg',
                'grande' => 'images/trabajos/ventanas/04.jpg',
                'alt' => 'Aparador y puerta de aluminio blanco con vidrio fijo para un local comercial',
                'ancho' => 390,
                'alto' => 520,
            ],
        ],
    ],
    'fachada' => [
        'archivo' => 'images/local/fachada.jpg',
        'alt' => 'Fachada de ROME Vidrio y Aluminio con la manta del negocio y las banderas publicitarias',
        'ancho' => 1200,
        'alto' => 900,
    ],
];
