<?php

namespace App\Services;

/**
 * Cálculo de precios para rectángulos. No consulta la base de datos: recibe los precios
 * como parámetros, así se puede probar con valores conocidos de la tabla de presupuestos.
 * Todas las medidas van en centímetros y los montos en pesos, redondeados a 2 decimales.
 */
class Cotizador
{
    /** El "Marco" de la tabla lleva doble cristal. */
    private const FACTOR_DOBLE_CRISTAL = 2;

    public function __construct(
        private readonly float $instalacionPorM2,
        private readonly float $marcoPorMetro,
        private readonly float $sobranteMarcoPorLadoCm,
    ) {
    }

    public static function desdeConfig(): self
    {
        return new self(
            (float) config('precios.instalacion_por_m2'),
            (float) config('precios.marco_por_metro'),
            (float) config('precios.sobrante_marco_por_lado_cm'),
        );
    }

    public function areaM2(float $anchoCm, float $altoCm): float
    {
        return ($anchoCm / 100) * ($altoCm / 100);
    }

    /** Solo el cristal: área × precio por m². */
    public function cristal(float $anchoCm, float $altoCm, float $precioM2): float
    {
        return round($this->areaM2($anchoCm, $altoCm) * $precioM2, 2);
    }

    /** Cristal instalado: área × (precio por m² + recargo de instalación por m²). */
    public function cristalInstalado(float $anchoCm, float $altoCm, float $precioM2): float
    {
        return round($this->areaM2($anchoCm, $altoCm) * ($precioM2 + $this->instalacionPorM2), 2);
    }

    /** Marco económico: (perímetro + sobrante en los 4 lados) en metros × precio por metro. */
    public function marco(float $anchoCm, float $altoCm): float
    {
        $perimetroCm = (2 * $anchoCm) + (2 * $altoCm) + (4 * $this->sobranteMarcoPorLadoCm);

        return round(($perimetroCm / 100) * $this->marcoPorMetro, 2);
    }

    /** Espejo con marco: cristal del espejo + marco. */
    public function espejoConMarco(float $anchoCm, float $altoCm, float $precioM2Espejo): float
    {
        return round($this->cristal($anchoCm, $altoCm, $precioM2Espejo) + $this->marco($anchoCm, $altoCm), 2);
    }

    /** Marco con doble cristal: área × 2 × precio por m² + marco. */
    public function marcoDobleCristal(float $anchoCm, float $altoCm, float $precioM2): float
    {
        $cristales = $this->areaM2($anchoCm, $altoCm) * self::FACTOR_DOBLE_CRISTAL * $precioM2;

        return round($cristales + $this->marco($anchoCm, $altoCm), 2);
    }
}
