<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Material extends Model
{
    use HasFactory, SoftDeletes;

    public const UNIDADES = [
        'm²' => 'Metro cuadrado (m²)',
        'ml' => 'Metro lineal (ml)',
    ];

    protected $fillable = [
        'material_type_id', 'name', 'description',
        'thickness_mm', 'color', 'price', 'price_unit', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'thickness_mm' => 'decimal:2',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** Materiales que están disponibles para ofrecerse. Los eliminados ya los excluye SoftDeletes. */
    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Materiales con los que se puede calcular un precio automático: disponibles, con precio y por m². */
    public function scopeCotizables(Builder $query): Builder
    {
        return $query->disponibles()
            ->whereNotNull('price')
            ->where('price_unit', 'm²');
    }

    public function materialType(): BelongsTo
    {
        return $this->belongsTo(MaterialType::class);
    }

    public function quotes(): BelongsToMany
    {
        return $this->belongsToMany(Quote::class)
            ->withPivot(Quote::LINEA_COLUMNAS)
            ->withTimestamps();
    }

    public function images(): MorphMany
    {
        return $this->morphMany(Image::class, 'imageable');
    }
}