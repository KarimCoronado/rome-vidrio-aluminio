<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $material->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow sm:rounded-lg">
                <dl class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="font-medium text-gray-500">Tipo</dt>
                        <dd class="text-gray-900">{{ $material->materialType->name }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-gray-500">Estado</dt>
                        <dd class="text-gray-900">{{ $material->is_active ? 'Disponible' : 'No disponible' }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-gray-500">Espesor</dt>
                        <dd class="text-gray-900">{{ $material->thickness_mm ? $material->thickness_mm.' mm' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-gray-500">Color</dt>
                        <dd class="text-gray-900">{{ $material->color ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-gray-500">Precio (sin IVA)</dt>
                        <dd class="text-gray-900">
                            {{ $material->price !== null ? '$'.number_format($material->price, 2).' / '.$material->price_unit : 'Sin precio' }}
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="font-medium text-gray-500">Descripción</dt>
                        <dd class="text-gray-900">{{ $material->description ?? '—' }}</dd>
                    </div>
                </dl>

                <div class="mt-6 flex items-center gap-4">
                    <a href="{{ route('admin.materials.edit', $material) }}"
                        class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                        Editar
                    </a>
                    <a href="{{ route('admin.materials.index') }}" class="text-sm text-gray-600 hover:underline">Volver al listado</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>