<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Panel de administración
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <a href="{{ route('admin.materials.index') }}" class="block rounded-lg bg-white p-6 shadow transition hover:shadow-md">
                    <h3 class="font-semibold text-gray-900">Materiales</h3>
                    <p class="mt-1 text-sm text-gray-600">Alta, baja y precios de los materiales del catálogo.</p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>