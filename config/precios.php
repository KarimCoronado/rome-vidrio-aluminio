<?php

/*
 * Reglas de precio del taller, tomadas de la tabla de presupuestos y confirmadas por el negocio.
 * Los precios por m² de cada cristal NO van aquí: viven en la tabla de materiales.
 */

return [
    // Recargo por instalación, por cada m² instalado. Aplica igual a todos los cristales. Sin IVA.
    'instalacion_por_m2' => 150.0,

    // Marco económico: precio por metro lineal (las 3 tonalidades cuestan lo mismo).
    'marco_por_metro' => 90.0,

    // Centímetros que se suman a cada lado del marco (12 cm en total en el perímetro).
    'sobrante_marco_por_lado_cm' => 3.0,
];
