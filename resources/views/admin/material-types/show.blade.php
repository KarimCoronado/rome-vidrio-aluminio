<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $type->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow sm:rounded-lg">
                <dl class="grid gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="font-medium text-gray-500">Materiales de este tipo</dt>
                        <dd class="text-gray-900">{{ $type->materials->count() }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-gray-500">Cotizador</dt>
                        <dd class="text-gray-900">{{ $type->esProtegido() ? 'Lo usa por su nombre (no se renombra ni se elimina)' : 'No depende de este tipo' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="font-medium text-gray-500">Descripción</dt>
                        <dd class="text-gray-900">{{ $type->description ?? '—' }}</dd>
                    </div>
                </dl>

                <h3 class="mt-6 text-sm font-semibold text-gray-800">Materiales</h3>
                <ul class="mt-2 divide-y divide-gray-100 text-sm">
                    @forelse ($type->materials as $material)
                        <li class="py-2">
                            <a href="{{ route('admin.materials.show', $material) }}" class="text-indigo-600 hover:underline">{{ $material->name }}</a>
                            @if (! $material->is_active)
                                <span class="ms-2 rounded-full bg-gray-200 px-2 py-1 text-xs text-gray-700">No disponible</span>
                            @endif
                        </li>
                    @empty
                        <li class="py-2 text-gray-500">Este tipo todavía no tiene materiales.</li>
                    @endforelse
                </ul>

                <div class="mt-6 flex items-center gap-4">
                    <a href="{{ route('admin.material-types.edit', $type) }}"
                        class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                        Editar
                    </a>
                    <a href="{{ route('admin.material-types.index') }}" class="text-sm text-gray-600 hover:underline">Volver al listado</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
