<?php

return [
    // Medida mínima y máxima de una pieza. Las hojas de cristal y espejo miden 180 × 300 cm:
    // el lado corto no pasa de 180 y el largo no pasa de 300, en cualquier orientación.
    'medidas' => [
        'minimo_cm' => 10,
        'lado_corto_maximo_cm' => 180,
        'lado_largo_maximo_cm' => 300,
    ],

    'formas' => [
        'cuadrado' => 'Cuadrado',
        'rectangulo' => 'Rectángulo',
        'media_luna' => 'Media luna',
        'circulo' => 'Círculo',
    ],

    // Tonos del marco: los tres cuestan lo mismo.
    'tonos_marco' => [
        'natural' => 'Natural',
        'blanco' => 'Blanco',
        'negro' => 'Negro',
    ],

    /*
     * Reglas por categoría. Para agregar una categoría basta con añadir un elemento.
     *
     * - precio: "automatico" calcula un precio sugerido; "manual" se solicita y el admin pone el precio.
     * - metodo: fórmula del Cotizador ("espejo", "marco_doble_cristal" o "policarbonato").
     * - formas: formas que admite la categoría.
     * - marco: "obligatorio", "opcional" o "no".
     * - instalacion: si se puede cotizar con instalación ($150 por m²).
     * - tipos_material: tipos de material (tabla material_types) que se pueden elegir.
     */
    'categorias' => [
        'marcos' => [
            'nombre' => 'Marcos',
            'precio' => 'automatico',
            'metodo' => 'marco_doble_cristal',
            'formas' => ['cuadrado', 'rectangulo'],
            'marco' => 'obligatorio',
            'instalacion' => false,
            'tipos_material' => ['Vidrio'],
        ],
        'espejos' => [
            'nombre' => 'Espejos',
            'precio' => 'automatico',
            'metodo' => 'espejo',
            'formas' => ['cuadrado', 'rectangulo', 'media_luna', 'circulo'],
            'marco' => 'opcional',
            'instalacion' => true,
            'tipos_material' => ['Espejo'],
        ],
        'policarbonato' => [
            'nombre' => 'Policarbonato',
            'descripcion' => 'Láminas de policarbonato de unos 3 mm en los colores básicos. Si necesitas otro color, se pide al proveedor: elige «Otro color» y escríbelo en las notas.',
            'precio' => 'automatico',
            'metodo' => 'policarbonato',
            'formas' => ['cuadrado', 'rectangulo', 'media_luna', 'circulo'],
            'marco' => 'no',
            'instalacion' => true,
            'tipos_material' => ['Policarbonato'],
        ],
        'mosquiteros' => ['nombre' => 'Mosquiteros', 'precio' => 'manual'],
        'puertas-de-bano' => ['nombre' => 'Puertas de baño', 'precio' => 'manual'],
        'canceles-de-bano' => ['nombre' => 'Canceles de baño', 'precio' => 'manual'],
        'ventanas' => ['nombre' => 'Ventanas', 'precio' => 'manual'],
    ],
];
