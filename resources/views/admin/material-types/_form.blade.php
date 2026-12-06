@php
    $campo = 'mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm';
    // El cotizador busca estos tipos por su nombre, así que en ellos el nombre solo se puede leer.
    $protegido = $type->exists && $type->esProtegido();
@endphp

<div>
    <x-input-label for="name" value="Nombre" />
    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
        :value="old('name', $type->name)" required maxlength="80" :readonly="$protegido" />
    @if ($protegido)
        <p class="mt-1 text-sm text-gray-500">El cotizador usa este tipo por su nombre, así que no se puede cambiar.</p>
    @endif
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div>
    <x-input-label for="description" value="Descripción" />
    <textarea id="description" name="description" rows="3" maxlength="1000"
        class="{{ $campo }}">{{ old('description', $type->description) }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>
