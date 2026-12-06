<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialType extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description'];

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    /**
     * Nombres de tipo que el cotizador busca tal cual (config/catalogo.php, "tipos_material"):
     * es lo que decide qué materiales se ofrecen en espejos, marcos y policarbonato.
     *
     * @return list<string>
     */
    public static function nombresProtegidos(): array
    {
        return collect(config('catalogo.categorias'))
            ->pluck('tipos_material')
            ->filter()
            ->flatten()
            ->unique()
            ->values()
            ->all();
    }

    /** Un tipo protegido no se renombra ni se elimina: si cambiara su nombre, el cotizador dejaría de encontrar sus materiales. */
    public function esProtegido(): bool
    {
        return in_array($this->name, self::nombresProtegidos(), true);
    }

    /**
     * Por qué este tipo no se puede eliminar, o null si se puede. También cuentan los materiales ya
     * eliminados (borrado lógico): siguen en la base de datos y en el historial de cotizaciones.
     */
    public function motivoParaNoEliminar(): ?string
    {
        if ($this->esProtegido()) {
            return 'El cotizador usa este tipo por su nombre, así que no se puede eliminar.';
        }

        if ($this->materials()->withTrashed()->exists()) {
            return 'Este tipo tiene materiales, y también cuentan los eliminados porque siguen en el historial. Cambia o elimina primero sus materiales.';
        }

        return null;
    }
}
