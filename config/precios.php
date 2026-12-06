<?php

/*
 * Reglas de precio del taller, tomadas de la tabla de presupuestos y confirmadas por el negocio.
 * Los precios por m² de cada cristal NO van aquí: viven en la tabla de materiales.
 * Todos los precios son en pesos y no incluyen IVA.
 */

return [
    // Recargo por instalación, por cada m² instalado. Aplica igual a todos los cristales y al policarbonato.
    'instalacion_por_m2' => 150.0,

    /*
     * Líneas de marco, con su precio por metro lineal. Las tres tonalidades (config/catalogo.php,
     * "tonos_marco") cuestan lo mismo. Para agregar una línea basta con añadir un elemento.
     */
    'marcos' => [
        'economico' => ['nombre' => 'Económico', 'precio_por_metro' => 90.0],
        'semi_lujo' => ['nombre' => 'Semi de lujo', 'precio_por_metro' => 130.0],
    ],

    // Centímetros que se suman a cada lado del marco (12 cm en total en el perímetro).
    // Ya cubren sobrantes y desperdicio, por eso el marco siempre se cobra completo según el tamaño.
    'sobrante_marco_por_lado_cm' => 3.0,

    // Ninguna línea de una cotización baja de este monto: lo que calcule menos se cobra como $50.
    // Si el cálculo ya pasa de $50, se cobra el precio real.
    'precio_minimo' => 50.0,
];
