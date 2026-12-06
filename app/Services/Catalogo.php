<?php

namespace App\Services;

use App\Models\Material;
use Illuminate\Support\Collection;

/**
 * Lectura del catálogo de productos (config/catalogo.php) y de los materiales con los que se
 * puede cotizar. Lo comparten el formulario de cotización, su validación y el cálculo del precio.
 */
class Catalogo
{
    /** @return array<string, array<string, mixed>> */
    public static function categorias(): array
    {
        return config('catalogo.categorias');
    }

    /**
     * Reglas de una categoría, o null si no existe. Se busca por clave del arreglo y no con
     * config("catalogo.categorias.{$slug}"): la notación de puntos dejaría entrar rutas como "espejos.nombre".
     *
     * @return array<string, mixed>|null
     */
    public static function categoria(string $slug): ?array
    {
        return self::categorias()[$slug] ?? null;
    }

    /** Categorías con precio automático: el Cotizador calcula el precio sugerido. */
    public static function esAutomatica(array $categoria): bool
    {
        return ($categoria['precio'] ?? 'manual') === 'automatico';
    }

    /**
     * Materiales con los que se puede cotizar ahora mismo (activos, con precio por m²), con su tipo
     * cargado, por id. Es una sola consulta para todas las categorías.
     *
     * @return Collection<int, Material>
     */
    public static function materialesCotizables(): Collection
    {
        return Material::cotizables()
            ->with('materialType')
            ->orderBy('name')
            ->orderBy('thickness_mm')
            ->get()
            ->keyBy('id');
    }

    /** ¿Este material se puede elegir en la categoría? Depende del tipo de material que admite. */
    public static function materialSirveParaCategoria(Material $material, array $categoria): bool
    {
        return in_array($material->materialType?->name, $categoria['tipos_material'] ?? [], true);
    }

    /**
     * Todo lo que necesita el formulario de cotización: categorías con sus reglas y sus materiales,
     * formas, tonos y líneas de marco. No incluye precios: el precio lo calcula el servidor.
     *
     * @return array<string, mixed>
     */
    public static function paraFormulario(): array
    {
        $materiales = self::materialesCotizables();
        $categorias = [];

        foreach (self::categorias() as $slug => $categoria) {
            $automatica = self::esAutomatica($categoria);

            $categorias[$slug] = [
                'nombre' => $categoria['nombre'],
                'automatico' => $automatica,
                'formas' => $categoria['formas'] ?? [],
                'marco' => $categoria['marco'] ?? 'no',
                'instalacion' => (bool) ($categoria['instalacion'] ?? false),
                'materiales' => $automatica
                    ? $materiales
                        ->filter(fn (Material $material) => self::materialSirveParaCategoria($material, $categoria))
                        ->map(fn (Material $material) => ['id' => $material->id, 'etiqueta' => $material->etiqueta()])
                        ->values()
                        ->all()
                    : [],
            ];
        }

        return [
            'categorias' => $categorias,
            'formas' => config('catalogo.formas'),
            'tonos' => config('catalogo.tonos_marco'),
            'marcos' => array_map(fn (array $linea) => $linea['nombre'], config('precios.marcos')),
            'medidas' => config('catalogo.medidas'),
            'instalacionPorM2' => (float) config('precios.instalacion_por_m2'),
            'formasDeUnaMedida' => Cotizador::FORMAS_DE_UNA_MEDIDA,
            'formasConMarco' => Cotizador::FORMAS_CON_MARCO,
        ];
    }
}
