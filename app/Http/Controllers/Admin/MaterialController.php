<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MaterialRequest;
use App\Models\Material;
use App\Models\MaterialType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function index(): View
    {
        $materials = Material::with('materialType')
            ->orderBy('name')
            ->paginate(10);

        return view('admin.materials.index', ['materials' => $materials]);
    }

    public function create(): View
    {
        return view('admin.materials.create', [
            'material' => new Material(['is_active' => true]),
            'types' => MaterialType::orderBy('name')->get(),
        ]);
    }

    public function store(MaterialRequest $request): RedirectResponse
    {
        $material = Material::create($request->validated());

        return redirect()
            ->route('admin.materials.index')
            ->with('status', "Material «{$material->name}» creado.");
    }

    public function show(Material $material): View
    {
        return view('admin.materials.show', [
            'material' => $material->load('materialType'),
        ]);
    }

    public function edit(Material $material): View
    {
        return view('admin.materials.edit', [
            'material' => $material,
            'types' => MaterialType::orderBy('name')->get(),
        ]);
    }

    public function update(MaterialRequest $request, Material $material): RedirectResponse
    {
        $material->update($request->validated());

        return redirect()
            ->route('admin.materials.index')
            ->with('status', "Material «{$material->name}» actualizado.");
    }

    public function destroy(Material $material): RedirectResponse
    {
        $material->delete();

        return redirect()
            ->route('admin.materials.index')
            ->with('status', "Material «{$material->name}» eliminado.");
    }
}
