<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tipos de material</h2>
            <a href="{{ route('admin.material-types.create') }}"
                class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                Nuevo tipo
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

            @if (session('error'))
                <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-800" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <div class="overflow-x-auto bg-white shadow sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Nombre</th>
                            <th class="px-4 py-3">Descripción</th>
                            <th class="px-4 py-3">Materiales</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($types as $type)
                            @php
                                // El cotizador usa los tipos protegidos por su nombre; con materiales (incluso eliminados) tampoco se borra.
                                $protegido = $type->esProtegido();
                                $enUso = $protegido || $type->materiales_totales > 0;
                            @endphp
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900">
                                    {{ $type->name }}
                                    @if ($protegido)
                                        <span class="ms-2 rounded-full bg-indigo-100 px-2 py-1 text-xs font-normal text-indigo-800">Lo usa el cotizador</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ \Illuminate\Support\Str::limit((string) $type->description, 80) ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $type->materials_count }}</td>
                                <td class="space-x-3 px-4 py-3 text-right">
                                    <a href="{{ route('admin.material-types.show', $type) }}" class="text-indigo-600 hover:underline">Ver</a>
                                    <a href="{{ route('admin.material-types.edit', $type) }}" class="text-indigo-600 hover:underline">Editar</a>
                                    @if ($enUso)
                                        <span class="text-gray-400" title="No se puede eliminar: el cotizador lo usa o tiene materiales.">En uso</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.material-types.destroy', $type) }}" class="inline"
                                            onsubmit="return confirm('¿Eliminar este tipo de material?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:underline">Eliminar</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-gray-500">Todavía no hay tipos de material.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $types->links() }}</div>
        </div>
    </div>
</x-app-layout>
