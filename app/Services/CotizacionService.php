<?php

namespace App\Services;

use App\Models\Material;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Convierte lo que captura el cliente en una cotización guardada.
 *
 * Los precios se calculan aquí, con el Cotizador y los precios vigentes del catálogo: del formulario
 * solo se leen producto, forma, medidas, material, marco, instalación y piezas, nunca un precio.
 * Cada línea guarda una copia de lo cotizado, así que no cambia si el catálogo cambia después.
 */
class CotizacionService
{
    public function __construct(private readonly Cotizador $cotizador)
    {
    }

    /**
     * @param  array{notes?: string|null, lines: array<int|string, array<string, mixed>>}  $datos  Datos ya validados por StoreQuoteRequest.
     *
     * @throws ValidationException si un material dejó de estar disponible entre la validación y el guardado.
     */
    public function crear(User $user, array $datos): Quote
    {
        $lineas = array_values($datos['lines']);

        $ids = collect($lineas)->pluck('material_id')->filter()->map(fn ($id) => (int) $id)->all();
        $materiales = $ids === [] ? collect() : Material::cotizables()->whereIn('id', $ids)->get()->keyBy('id');

        $filas = array_map(fn (array $linea) => $this->armarLinea($linea, $materiales), $lineas);

        // Si alguna línea es de un producto con asesor, el total queda sin definir hasta que el taller la cotice.
        $subtotales = array_map(fn (array $fila) => $fila['subtotal'], $filas);
        $total = in_array(null, $subtotales, true) ? null : $this->cotizador->total($subtotales);

        $quote = new Quote(['notes' => $this->texto($datos['notes'] ?? null)]);
        $quote->user()->associate($user);
        $quote->status = 'pendiente';
        $quote->total = $total;

        // O se guarda la cotización completa o no se guarda nada: nunca una cotización sin líneas.
        $quote->getConnection()->transaction(function () use ($quote, $filas) {
            $quote->save();
            $quote->lines()->createMany($filas);
        });

        return $quote;
    }

    /** @return array<string, mixed> */
    private function armarLinea(array $linea, Collection $materiales): array
    {
        $slug = (string) $linea['category'];
        $categoria = Catalogo::categoria($slug);

        $base = [
            'category' => $slug,
            'quantity' => (int) $linea['quantity'],
            'notes' => $this->texto($linea['notes'] ?? null),
        ];

        // Productos con asesor: se piden sin material ni precio, con medidas aproximadas si el cliente las sabe.
        if (! Catalogo::esAutomatica($categoria)) {
            return $base + [
                'material_id' => null,
                'width_cm' => $this->entero($linea['width_cm'] ?? null),
                'height_cm' => $this->entero($linea['height_cm'] ?? null),
                'installed' => false,
                'calculation_method' => 'manual',
                'auto_price' => null,
                'subtotal' => null,
            ];
        }

        $material = $materiales->get((int) $linea['material_id']);

        if ($material === null) {
            throw ValidationException::withMessages([
                'lines' => 'Uno de los materiales ya no está disponible. Revisa tu cotización y vuelve a elegirlo.',
            ]);
        }

        $forma = (string) $linea['shape'];
        $ancho = (float) $linea['width_cm'];
        $alto = in_array($forma, Cotizador::FORMAS_DE_UNA_MEDIDA, true) ? $ancho : (float) $linea['height_cm'];

        $lineaMarco = ($categoria['marco'] ?? 'no') !== 'no' ? ($linea['frame_line'] ?? null) : null;
        $instalado = ($categoria['instalacion'] ?? false) && filter_var($linea['installed'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $calculo = $this->cotizador->cotizarLinea(
            $categoria['metodo'],
            $forma,
            $ancho,
            $alto,
            (float) $material->price,
            $instalado,
            $lineaMarco,
        );

        return $base + [
            'material_id' => $material->id,
            'width_cm' => (int) $ancho,
            'height_cm' => (int) $alto,
            'shape' => $forma,
            'frame_line' => $lineaMarco,
            'frame_tone' => $lineaMarco !== null ? ($linea['frame_tone'] ?? null) : null,
            'installed' => $instalado,
            'material_name' => $material->etiqueta(),
            'unit_price' => $material->price,
            'price_unit' => $material->price_unit,
            'calculation_method' => $categoria['metodo'],
            'auto_price' => $calculo['total'],
            'subtotal' => $this->cotizador->subtotal($calculo['total'], (int) $linea['quantity']),
        ];
    }

    private function texto(mixed $valor): ?string
    {
        $valor = is_string($valor) ? trim($valor) : '';

        return $valor === '' ? null : $valor;
    }

    private function entero(mixed $valor): ?int
    {
        return is_numeric($valor) ? (int) $valor : null;
    }
}
