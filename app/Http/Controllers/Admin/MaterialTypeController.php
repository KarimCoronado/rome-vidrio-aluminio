<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MaterialTypeRequest;
use App\Models\MaterialType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Tipos de material (Vidrio, Espejo, Policarbonato...). Las rutas ya exigen ser administrador (can:manage-catalog).
 * Los tipos que usa el cotizador no se renombran ni se eliminan, y un tipo con materiales tampoco se elimina.
 */
class MaterialTypeController extends Controller
{
    public function index(): View
    {
        $tipos = MaterialType::query()
            ->withCount([
                'materials',
                // Con los eliminados incluidos: es lo que decide si el tipo se puede eliminar.
                'materials as materiales_totales' => fn ($consulta) => $consulta->withTrashed(),
            ])
            ->orderBy('name')
            ->paginate(10);

        return view('admin.material-types.index', ['types' => $tipos]);
    }

    public function create(): View
    {
        return view('admin.material-types.create', ['type' => new MaterialType]);
    }

    public function store(MaterialTypeRequest $request): RedirectResponse
    {
        $tipo = MaterialType::create($request->validated());

        return redirect()
            ->route('admin.material-types.index')
            ->with('status', "Tipo «{$tipo->name}» creado.");
    }

    public function show(MaterialType $materialType): View
    {
        $materialType->load(['materials' => fn ($consulta) => $consulta->orderBy('name')]);

        return view('admin.material-types.show', ['type' => $materialType]);
    }

    public function edit(MaterialType $materialType): View
    {
        return view('admin.material-types.edit', ['type' => $materialType]);
    }

    public function update(MaterialTypeRequest $request, MaterialType $materialType): RedirectResponse
    {
        $materialType->update($request->validated());

        return redirect()
            ->route('admin.material-types.index')
            ->with('status', "Tipo «{$materialType->name}» actualizado.");
    }

    public function destroy(MaterialType $materialType): RedirectResponse
    {
        if ($motivo = $materialType->motivoParaNoEliminar()) {
            return redirect()
                ->route('admin.material-types.index')
                ->with('error', $motivo);
        }

        $materialType->delete();

        return redirect()
            ->route('admin.material-types.index')
            ->with('status', "Tipo «{$materialType->name}» eliminado.");
    }
}
