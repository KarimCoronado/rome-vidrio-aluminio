<?php

namespace App\Http\Requests;

use App\Models\Quote;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Revisión de una cotización por el taller: precios confirmados, respuesta y estado.
 * Solo el administrador puede enviarla (QuotePolicy::update).
 */
class UpdateQuoteRequest extends FormRequest
{
    public const MAX_RESPUESTA = 2000;

    public function authorize(): bool
    {
        $quote = $this->route('quote');

        return $quote instanceof Quote && ($this->user()?->can('update', $quote) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $minimo = (float) config('precios.precio_minimo');

        return [
            'status' => ['required', 'string', 'in:'.implode(',', array_keys(Quote::ESTADOS_DE_REVISION))],
            'response' => ['nullable', 'string', 'max:'.self::MAX_RESPUESTA, 'required_if:status,respondida'],
            'lines' => ['nullable', 'array'],
            'lines.*' => ['array'],
            // Vacío = sin precio confirmado: queda el sugerido (o ninguno en los productos con asesor).
            'lines.*.confirmed_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:'.$minimo, 'max:999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $minimo = number_format((float) config('precios.precio_minimo'), 0);

        return [
            'status.required' => 'Elige el estado de la cotización.',
            'status.in' => 'El estado elegido no es válido.',
            'response.required_if' => 'Escribe la respuesta para el cliente antes de marcar la cotización como respondida.',
            'response.max' => 'La respuesta no puede pasar de '.self::MAX_RESPUESTA.' caracteres.',
            'lines.*.confirmed_price.numeric' => 'El precio debe ser un número.',
            'lines.*.confirmed_price.decimal' => 'El precio admite hasta 2 decimales.',
            'lines.*.confirmed_price.min' => "El precio mínimo por pieza es \${$minimo}.",
            'lines.*.confirmed_price.max' => 'El precio es demasiado alto.',
        ];
    }
}
