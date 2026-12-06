<?php

namespace App\Models;

use Database\Factories\QuoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quote extends Model
{
    /** @use HasFactory<QuoteFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Solo lo que captura el cliente. user_id, status, total y response los asigna
     * el servidor para que no puedan forzarse desde un formulario.
     */
    protected $fillable = ['notes'];

    /** Estados que el taller puede elegir al revisar una cotización: pendiente hasta que la responde. */
    public const ESTADOS_DE_REVISION = [
        'pendiente' => 'Pendiente',
        'respondida' => 'Respondida',
    ];

    /**
     * Todos los estados que puede tener una cotización. "Cancelada" no se elige: es lo que queda
     * cuando el cliente borra su cotización (ver cancelar()).
     */
    public const ESTADOS = self::ESTADOS_DE_REVISION + ['cancelada' => 'Cancelada'];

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

    /**
     * El cliente borra su cotización: desaparece de su cuenta, pero el taller la conserva con estado
     * "cancelada" (borrado lógico) para tener el registro de lo que se pidió. Las líneas y las fotos se quedan.
     */
    public function cancelar(): void
    {
        $this->getConnection()->transaction(function () {
            // El estado se guarda antes: el borrado lógico solo escribe la fecha de borrado.
            $this->forceFill(['status' => 'cancelada'])->save();
            $this->delete();
        });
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
