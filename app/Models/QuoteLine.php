<?php

namespace App\Models;

use Database\Factories\QuoteLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una línea de cotización: una pieza (o varias iguales) que pide el cliente.
 *
 * Vive en la misma tabla que el pivote material_quote, pero como modelo propio porque hay
 * líneas sin material del catálogo (mosquiteros, canceles, ventanas...) y la relación
 * muchos a muchos Quote::materials() no las lista: une con la tabla de materiales.
 * Todo lo que se cotizó se guarda copiado en la línea, así que no cambia si el catálogo cambia.
 */
class QuoteLine extends Model
{
    /** @use HasFactory<QuoteLineFactory> */
    use HasFactory;

    protected $table = 'material_quote';

    /**
     * Lo asigna el servidor (CotizacionService) y nunca viene de un formulario: los precios
     * se calculan con el Cotizador, no se aceptan de quien cotiza.
     */
    protected $fillable = [
        'material_id', 'width_cm', 'height_cm', 'quantity', 'notes',
        'category', 'shape', 'frame_line', 'frame_tone', 'installed',
        'material_name', 'unit_price', 'price_unit', 'calculation_method',
        'auto_price', 'confirmed_price', 'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'installed' => 'boolean',
            'unit_price' => 'decimal:2',
            'auto_price' => 'decimal:2',
            'confirmed_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    /** Material del catálogo; null en los productos sin precio automático. Puede estar eliminado. */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class)->withTrashed();
    }

    /** Precio por pieza: el que confirmó el taller o, mientras no lo confirme, el sugerido. Null si no hay ninguno. */
    public function precioUnitario(): ?string
    {
        return $this->confirmed_price ?? $this->auto_price;
    }

    /** Las líneas de productos con asesor no traen precio hasta que el taller lo ponga. */
    public function tienePrecio(): bool
    {
        return $this->precioUnitario() !== null;
    }
}
