<?php

namespace App\Models;

use Database\Factories\QuoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    /** Estados de una cotización: pendiente hasta que el taller la responde. */
    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'respondida' => 'Respondida',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
        ];
    }

    /** Número con el que el cliente y el taller se refieren a la cotización: COT-0012. */
    public function folio(): string
    {
        return 'COT-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Las líneas de la cotización, incluidas las que no tienen material del catálogo. */
    public function lines(): HasMany
    {
        return $this->hasMany(QuoteLine::class)->orderBy('id');
    }

    /** Solo las líneas con material del catálogo (relación muchos a muchos con datos en el pivote). */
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
        'category', 'shape', 'frame_line', 'frame_tone', 'installed',
        'material_name', 'unit_price', 'price_unit', 'calculation_method',
        'auto_price', 'confirmed_price', 'subtotal',
    ];
}
