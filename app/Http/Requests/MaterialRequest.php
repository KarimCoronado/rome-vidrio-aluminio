<?php

namespace App\Http\Requests;

use App\Models\Material;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-catalog') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'material_type_id' => ['required', 'exists:material_types,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'thickness_mm' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'color' => ['nullable', 'string', 'max:60'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'price_unit' => ['nullable', 'required_with:price', Rule::in(array_keys(Material::UNIDADES))],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'material_type_id.required' => 'Elige el tipo de material.',
            'material_type_id.exists' => 'El tipo de material elegido no existe.',
            'name.required' => 'El nombre es obligatorio.',
            'name.max' => 'El nombre no puede pasar de 120 caracteres.',
            'description.max' => 'La descripción no puede pasar de 1000 caracteres.',
            'thickness_mm.numeric' => 'El espesor debe ser un número.',
            'thickness_mm.min' => 'El espesor mínimo es 0.1 mm.',
            'thickness_mm.max' => 'El espesor máximo es 100 mm.',
            'color.max' => 'El color no puede pasar de 60 caracteres.',
            'price.numeric' => 'El precio debe ser un número.',
            'price.min' => 'El precio no puede ser negativo.',
            'price.max' => 'El precio es demasiado alto.',
            'price_unit.required_with' => 'Indica la unidad en que se cobra el precio.',
            'price_unit.in' => 'La unidad elegida no es válida.',
            'is_active.boolean' => 'El estado no es válido.',
        ];
    }
}
