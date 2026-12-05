@php
    $campo = 'mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm';
@endphp

<div>
    <x-input-label for="material_type_id" value="Tipo de material" />
    <select id="material_type_id" name="material_type_id" required class="{{ $campo }}">
        <option value="">Selecciona un tipo</option>
        @foreach ($types as $type)
            <option value="{{ $type->id }}" @selected((string) old('material_type_id', $material->material_type_id) === (string) $type->id)>
                {{ $type->name }}
            </option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('material_type_id')" class="mt-2" />
</div>

<div>
    <x-input-label for="name" value="Nombre" />
    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
        :value="old('name', $material->name)" required maxlength="120" />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div>
    <x-input-label for="description" value="Descripción" />
    <textarea id="description" name="description" rows="3" maxlength="1000"
        class="{{ $campo }}">{{ old('description', $material->description) }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

<div class="grid gap-6 sm:grid-cols-2">
    <div>
        <x-input-label for="thickness_mm" value="Espesor (mm)" />
        <x-text-input id="thickness_mm" name="thickness_mm" type="number" step="0.01" min="0.1" max="100"
            class="mt-1 block w-full" :value="old('thickness_mm', $material->thickness_mm)" />
        <x-input-error :messages="$errors->get('thickness_mm')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="color" value="Color" />
        <x-text-input id="color" name="color" type="text" class="mt-1 block w-full"
            :value="old('color', $material->color)" maxlength="60" />
        <x-input-error :messages="$errors->get('color')" class="mt-2" />
    </div>
</div>

<div class="grid gap-6 sm:grid-cols-2">
    <div>
        <x-input-label for="price" value="Precio (sin IVA)" />
        <x-text-input id="price" name="price" type="number" step="0.01" min="0" max="1000000"
            class="mt-1 block w-full" :value="old('price', $material->price)" />
        <x-input-error :messages="$errors->get('price')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="price_unit" value="Unidad del precio" />
        <select id="price_unit" name="price_unit" class="{{ $campo }}">
            <option value="">—</option>
            @foreach (\App\Models\Material::UNIDADES as $valor => $etiqueta)
                <option value="{{ $valor }}" @selected(old('price_unit', $material->price_unit) === $valor)>
                    {{ $etiqueta }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('price_unit')" class="mt-2" />
    </div>
</div>

<div class="flex items-center gap-2">
    <input type="hidden" name="is_active" value="0">
    <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $material->is_active))
        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
    <label for="is_active" class="text-sm text-gray-700">Disponible (aparece para cotizar)</label>
</div>
<x-input-error :messages="$errors->get('is_active')" class="mt-2" />