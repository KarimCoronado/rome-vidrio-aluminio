<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Materiales</h2>
            <a href="{{ route('admin.materials.create') }}"
                class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                Nuevo material
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded-md bg-green-50 p-4 text-sm text-green-800" role="status">
                    {{ session('status') }}
                </div>
            @endif

            <div class="overflow-x-auto bg-white shadow sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Nombre</th>
                            <th class="px-4 py-3">Tipo</th>
                            <th class="px-4 py-3">Espesor</th>
                            <th class="px-4 py-3">Color</th>
                            <th class="px-4 py-3">Precio</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($materials as $material)
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $material->name }}</td>
                                <td class="px-4 py-3">{{ $material->materialType->name }}</td>
                                <td class="px-4 py-3">{{ $material->thickness_mm ? $material->thickness_mm.' mm' : '—' }}</td>
                                <td class="px-4 py-3">{{ $material->color ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    {{ $material->price !== null ? '$'.number_format($material->price, 2).' / '.$material->price_unit : 'Sin precio' }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($material->is_active)
                                        <span class="rounded-full bg-green-100 px-2 py-1 text-xs text-green-800">Disponible</span>
                                    @else
                                        <span class="rounded-full bg-gray-200 px-2 py-1 text-xs text-gray-700">No disponible</span>
                                    @endif
                                </td>
                                <td class="space-x-3 px-4 py-3 text-right">
                                    <a href="{{ route('admin.materials.show', $material) }}" class="text-indigo-600 hover:underline">Ver</a>
                                    <a href="{{ route('admin.materials.edit', $material) }}" class="text-indigo-600 hover:underline">Editar</a>
                                    <form method="POST" action="{{ route('admin.materials.destroy', $material) }}" class="inline"
                                        onsubmit="return confirm('¿Eliminar este material?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-gray-500">Todavía no hay materiales.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $materials->links() }}</div>
        </div>
    </div>
</x-app-layout>