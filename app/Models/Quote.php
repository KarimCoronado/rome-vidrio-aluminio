<?php

namespace App\Models;

use Database\Factories\QuoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Quote extends Model
{
    /** @use HasFactory<QuoteFactory> */
    use HasFactory;

    /**
     * Solo lo que captura el cliente. user_id, status, total y response los asigna
     * el servidor para que no puedan forzarse desde un formulario.
     */
    protected $fillable = ['notes'];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function materials(): BelongsToMany
    {
        return $this->belongsToMany(Material::class)
            ->withPivot(self::LINEA_COLUMNAS)
            ->withTimestamps();
    }

    public function images(): MorphMany
    {
        return $this->morphMany(Image::class, 'imageable');
    }

    /** Columnas del pivote material_quote que forman una línea de cotización. */
    public const LINEA_COLUMNAS = [
        'width_cm', 'height_cm', 'quantity', 'notes',
        'category', 'shape', 'frame_tone', 'installed',
        'material_name', 'unit_price', 'price_unit', 'calculation_method',
        'auto_price', 'confirmed_price', 'subtotal',
    ];
}
