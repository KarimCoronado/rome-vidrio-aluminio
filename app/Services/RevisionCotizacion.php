<?php

namespace App\Services;

use App\Models\Quote;

/**
 * Lo que hace el taller al revisar una cotización: confirmar o corregir el precio de cada
 * producto, escribir su respuesta y cambiar el estado.
 *
 * Los montos se calculan aquí con el Cotizador (en centavos enteros, igual que al cotizar),
 * nunca en el navegador: el total de la cotización siempre sale de los subtotales guardados.
 */
class RevisionCotizacion
{
    public function __construct(private readonly Cotizador $cotizador)
    {
    }

    /**
     * @param  array{status: string, response?: string|null, lines?: array<int|string, array{confirmed_price?: string|float|int|null}>|null}  $datos  Ya validados por UpdateQuoteRequest.
     */
    public function aplicar(Quote $quote, array $datos): Quote
    {
        $quote->loadMissing('lines');
        $precios = $datos['lines'] ?? [];

        $quote->getConnection()->transaction(function () use ($quote, $datos, $precios) {
            // Solo se recorren las líneas de ESTA cotización: un identificador ajeno en el formulario se ignora.
            foreach ($quote->lines as $linea) {
                if (! array_key_exists($linea->id, $precios)) {
                    continue;
                }

                $confirmado = $this->monto($precios[$linea->id]['confirmed_price'] ?? null);
                $vigente = $confirmado ?? ($linea->auto_price !== null ? (float) $linea->auto_price : null);

                $linea->update([
                    'confirmed_price' => $confirmado,
                    'subtotal' => $vigente === null ? null : $this->cotizador->subtotal($vigente, (int) $linea->quantity),
                ]);
            }

            // Si falta el precio de algún producto, el total sigue "por confirmar".
            $subtotales = $quote->lines->map(fn ($linea) => $linea->subtotal)->all();

            $quote->status = $datos['status'];
            $quote->response = $this->texto($datos['response'] ?? null);
            $quote->total = in_array(null, $subtotales, true) ? null : $this->cotizador->total($subtotales);
            $quote->save();
        });

        return $quote;
    }

    private function monto(mixed $valor): ?float
    {
        return $valor === null || $valor === '' ? null : round((float) $valor, 2);
    }

    private function texto(?string $valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }
}
