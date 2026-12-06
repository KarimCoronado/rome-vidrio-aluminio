<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PublicController extends Controller
{
    /** Valores aceptados por el filtro ?precio= de la tienda. */
    private const FILTROS_PRECIO = ['automatico', 'manual'];

    public function inicio(): View
    {
        return view('inicio', [
            'categorias' => config('catalogo.categorias'),
        ]);
    }

    public function tienda(Request $request): View
    {
        // Lista blanca: cualquier otro valor (o un arreglo) se ignora y se muestran todas las categorías.
        $filtro = $request->query('precio');
        $filtro = in_array($filtro, self::FILTROS_PRECIO, true) ? $filtro : null;

        $categorias = collect(config('catalogo.categorias'))
            ->when($filtro !== null, fn (Collection $todas) => $todas->filter(
                fn (array $categoria) => ($categoria['precio'] ?? 'manual') === $filtro
            ));

        return view('tienda.index', [
            'categorias' => $categorias,
            'filtro' => $filtro,
        ]);
    }

    public function categoria(string $categoria): View
    {
        $categorias = config('catalogo.categorias');

        // Se busca por clave del arreglo y no con config("catalogo.categorias.$categoria"):
        // la notación de puntos dejaría entrar rutas como /tienda/espejos.nombre.
        abort_unless(array_key_exists($categoria, $categorias), 404);

        $datos = $categorias[$categoria];
        $tipos = $datos['tipos_material'] ?? [];

        // Solo los materiales que el cliente puede elegir al cotizar: activos, con precio por m².
        $materiales = $tipos === []
            ? collect()
            : Material::cotizables()
                ->whereHas('materialType', fn ($consulta) => $consulta->whereIn('name', $tipos))
                ->orderBy('name')
                ->orderBy('thickness_mm')
                ->get();

        return view('tienda.categoria', [
            'slug' => $categoria,
            'categoria' => $datos,
            'materiales' => $materiales,
            'medidas' => config('catalogo.medidas'),
            'formas' => config('catalogo.formas', []),
            'tonos' => config('catalogo.tonos_marco', []),
            'otras' => collect($categorias)->except($categoria)->take(4),
        ]);
    }
}
