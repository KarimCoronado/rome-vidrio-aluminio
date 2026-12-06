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

    private const METODOS = ['espejo', 'marco_doble_cristal', 'policarbonato'];

    /** El policarbonato se vende en lámina, sin marco. */
    private const METODOS_SIN_MARCO = ['policarbonato'];

    /**
     * @param  array<string, float>  $preciosMarcoPorMetro  Precio por metro lineal de cada línea de marco, por clave.
     * @param  float  $precioMinimo  Ninguna línea baja de este monto (en pesos).
     */
    public function __construct(
        private readonly float $instalacionPorM2,
        private readonly array $preciosMarcoPorMetro,
        private readonly float $sobranteMarcoPorLadoCm,
        private readonly float $precioMinimo,
    ) {
    }

    public static function desdeConfig(): self
    {
        return new self(
            (float) config('precios.instalacion_por_m2'),
            array_map(fn (array $linea) => (float) $linea['precio_por_metro'], config('precios.marcos')),
            (float) config('precios.sobrante_marco_por_lado_cm'),
            (float) config('precios.precio_minimo'),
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

    /**
     * Marco: (perímetro + sobrante en los 4 lados) en metros × precio por metro de la línea elegida.
     * El sobrante ya cubre el desperdicio, así que el marco se cobra completo según el tamaño.
     *
     * @throws InvalidArgumentException si la línea de marco no existe.
     */
    public function marco(float $anchoCm, float $altoCm, string $lineaMarco): float
    {
        $precioPorMetro = $this->preciosMarcoPorMetro[$lineaMarco]
            ?? throw new InvalidArgumentException("Línea de marco no válida: {$lineaMarco}.");

        $perimetroCm = (2 * $anchoCm) + (2 * $altoCm) + (4 * $this->sobranteMarcoPorLadoCm);

        return round(($perimetroCm / 100) * $precioPorMetro, 2);
    }

    /**
     * Precio sugerido de una línea de cotización.
     *
     * Todas las formas se cobran por el rectángulo que las contiene (ancho × alto), porque la
     * merma de cortar un círculo o una media luna también se paga. Cuadrado y círculo usan
     * una sola medida. La instalación se cobra una sola vez, aunque el marco lleve doble cristal.
     *
     * Precio mínimo: si lo calculado (cristal + instalación + marco) no llega al mínimo, la línea
     * se cobra al mínimo; si lo rebasa, se cobra el precio real. "calculado" es lo que dio la
     * fórmula y "total" es lo que se cobra por pieza (antes de multiplicar por la cantidad).
     *
     * @param  string|null  $lineaMarco  Clave de la línea de marco; null si la pieza va sin marco.
     * @return array{forma: string, ancho_cm: float, alto_cm: float, area_m2: float, cristal: float, instalacion: float, marco: float, calculado: float, minimo_aplicado: bool, total: float}
     *
     * @throws InvalidArgumentException si el método o la forma no existen, si las medidas no son
     *                                  positivas, si se pide marco en una superficie curva o en un producto
     *                                  que no lleva marco (policarbonato), si falta la línea de marco en un
     *                                  marco con doble cristal o si esa línea no existe.
     */
    public function cotizarLinea(
        string $metodo,
        string $forma,
        float $anchoCm,
        float $altoCm,
        float $precioM2,
        bool $instalado = false,
        ?string $lineaMarco = null,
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

        if ($metodo === 'marco_doble_cristal' && $lineaMarco === null) {
            throw new InvalidArgumentException('Un marco con doble cristal necesita elegir la línea de marco.');
        }

        if ($lineaMarco !== null && in_array($metodo, self::METODOS_SIN_MARCO, true)) {
            throw new InvalidArgumentException('Este producto no lleva marco.');
        }

        if ($lineaMarco !== null && ! in_array($forma, self::FORMAS_CON_MARCO, true)) {
            throw new InvalidArgumentException('Los marcos solo se pueden usar en superficies rectas.');
        }

        $factor = $metodo === 'marco_doble_cristal' ? self::FACTOR_DOBLE_CRISTAL : 1;

        $cristal = $this->aCentavos($this->cristal($anchoCm, $altoCm, $precioM2 * $factor));
        $instalacion = $instalado ? $this->aCentavos($this->instalacion($anchoCm, $altoCm)) : 0;
        $marco = $lineaMarco !== null ? $this->aCentavos($this->marco($anchoCm, $altoCm, $lineaMarco)) : 0;

        $calculado = $cristal + $instalacion + $marco;
        $minimo = $this->aCentavos($this->precioMinimo);

        return [
            'forma' => $forma,
            'ancho_cm' => $anchoCm,
            'alto_cm' => $altoCm,
            'area_m2' => round($this->areaM2($anchoCm, $altoCm), 4),
            'cristal' => $this->aPesos($cristal),
            'instalacion' => $this->aPesos($instalacion),
            'marco' => $this->aPesos($marco),
            'calculado' => $this->aPesos($calculado),
            'minimo_aplicado' => $calculado < $minimo,
            'total' => $this->aPesos(max($calculado, $minimo)),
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
