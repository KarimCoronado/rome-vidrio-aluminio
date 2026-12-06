<?php

namespace App\Http\Requests;

use App\Models\MaterialType;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaterialTypeRequest extends FormRequest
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
        $tipo = $this->route('materialType');
        $tipo = $tipo instanceof MaterialType ? $tipo : null;

        return [
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('material_types', 'name')->ignore($tipo),
                // El cotizador busca los tipos protegidos por su nombre: cambiarlo lo dejaría sin materiales.
                function (string $atributo, mixed $valor, Closure $fallar) use ($tipo) {
                    if ($tipo?->esProtegido() && $valor !== $tipo->name) {
                        $fallar('El cotizador usa este tipo por su nombre, así que no se puede renombrar.');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'name.string' => 'El nombre no es válido.',
            'name.max' => 'El nombre no puede pasar de 80 caracteres.',
            'name.unique' => 'Ya existe un tipo de material con ese nombre.',
            'description.string' => 'La descripción no es válida.',
            'description.max' => 'La descripción no puede pasar de 1000 caracteres.',
        ];
    }
}
