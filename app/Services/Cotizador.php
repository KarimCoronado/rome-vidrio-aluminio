<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Cálculo de precios para el taller. No consulta la base de datos: recibe los precios
 * como parámetros, así se puede probar con valores conocidos de la tabla de presupuestos.
 * Todas las medidas van en centímetros y los montos en pesos, redondeados a 2 decimales.
 * Los montos de una línea se suman en centavos enteros para que subtotales y totales cuadren.
 */
class Cotizador
{
    /** El "Marco" de la tabla lleva doble cristal. */
    private const FACTOR_DOBLE_CRISTAL = 2;

    private const FORMAS = ['cuadrado', 'rectangulo', 'media_luna', 'circulo'];

    /** Los marcos solo van en superficies rectas. */
    private const FORMAS_CON_MARCO = ['cuadrado', 'rectangulo'];

    /** Estas formas se capturan con una sola medida (lado o diámetro). */
    private const FORMAS_DE_UNA_MEDIDA = ['cuadrado', 'circulo'];

    private const METODOS = ['espejo', 'marco_doble_cristal'];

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

    /** Recargo de instalación: área instalada × recargo por m². Se cobra una sola vez por línea. */
    public function instalacion(float $anchoCm, float $altoCm): float
    {
        return round($this->areaM2($anchoCm, $altoCm) * $this->instalacionPorM2, 2);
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

    /**
     * Precio sugerido de una línea de cotización.
     *
     * Todas las formas se cobran por el rectángulo que las contiene (ancho × alto), porque la
     * merma de cortar un círculo o una media luna también se paga. Cuadrado y círculo usan
     * una sola medida. La instalación se cobra una sola vez, aunque el marco lleve doble cristal.
     *
     * @return array{forma: string, ancho_cm: float, alto_cm: float, area_m2: float, cristal: float, instalacion: float, marco: float, total: float}
     *
     * @throws InvalidArgumentException si el método o la forma no existen, si las medidas no son
     *                                  positivas o si se pide marco en una superficie curva.
     */
    public function cotizarLinea(
        string $metodo,
        string $forma,
        float $anchoCm,
        float $altoCm,
        float $precioM2,
        bool $instalado = false,
        bool $conMarco = false,
    ): array {
        if (! in_array($metodo, self::METODOS, true)) {
            throw new InvalidArgumentException("Método de cálculo no válido: {$metodo}.");
        }

        if (! in_array($forma, self::FORMAS, true)) {
            throw new InvalidArgumentException("Forma no válida: {$forma}.");
        }

        if (in_array($forma, self::FORMAS_DE_UNA_MEDIDA, true)) {
            $altoCm = $anchoCm;
        }

        if ($anchoCm <= 0 || $altoCm <= 0 || $precioM2 < 0) {
            throw new InvalidArgumentException('Las medidas deben ser positivas y el precio no puede ser negativo.');
        }

        $conMarco = $conMarco || $metodo === 'marco_doble_cristal';

        if ($conMarco && ! in_array($forma, self::FORMAS_CON_MARCO, true)) {
            throw new InvalidArgumentException('Los marcos solo se pueden usar en superficies rectas.');
        }

        $factor = $metodo === 'marco_doble_cristal' ? self::FACTOR_DOBLE_CRISTAL : 1;

        $cristal = $this->aCentavos($this->cristal($anchoCm, $altoCm, $precioM2 * $factor));
        $instalacion = $instalado ? $this->aCentavos($this->instalacion($anchoCm, $altoCm)) : 0;
        $marco = $conMarco ? $this->aCentavos($this->marco($anchoCm, $altoCm)) : 0;

        return [
            'forma' => $forma,
            'ancho_cm' => $anchoCm,
            'alto_cm' => $altoCm,
            'area_m2' => round($this->areaM2($anchoCm, $altoCm), 4),
            'cristal' => $this->aPesos($cristal),
            'instalacion' => $this->aPesos($instalacion),
            'marco' => $this->aPesos($marco),
            'total' => $this->aPesos($cristal + $instalacion + $marco),
        ];
    }

    /** Subtotal de una línea: precio unitario × cantidad, en centavos enteros. */
    public function subtotal(float $precioUnitario, int $cantidad): float
    {
        return $this->aPesos($this->aCentavos($precioUnitario) * $cantidad);
    }

    /**
     * Total de una cotización: suma de subtotales en centavos enteros.
     *
     * @param  array<int, float|string>  $subtotales
     */
    public function total(array $subtotales): float
    {
        $centavos = 0;

        foreach ($subtotales as $subtotal) {
            $centavos += $this->aCentavos((float) $subtotal);
        }

        return $this->aPesos($centavos);
    }

    private function aCentavos(float $pesos): int
    {
        return (int) round($pesos * 100);
    }

    private function aPesos(int $centavos): float
    {
        return round($centavos / 100, 2);
    }
}