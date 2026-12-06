<x-app-layout title="Mi panel">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold text-tinta sm:text-3xl">Hola, {{ auth()->user()->name }}</h1>
        <p class="mt-2 max-w-2xl text-cuerpo">
            Desde aquí pides tu cotización y, en cuanto el taller la revise, la consultas y la contestas.
        </p>

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <section class="flex flex-col rounded-lg bg-lienzo p-6 shadow-sm">
                <h2 class="font-semibold text-tinta">Pedir una cotización</h2>
                <p class="mt-1 flex-1 text-sm text-suave">Elige el producto, captura las medidas y mira el precio sugerido al momento.</p>
                <a href="{{ route('tienda') }}"
                    class="mt-4 inline-block self-start rounded-md bg-boton px-4 py-2 text-sm font-semibold text-boton-texto transition hover:bg-boton-hover">Ver productos</a>
            </section>

            <section class="flex flex-col rounded-lg bg-lienzo p-6 shadow-sm">
                <h2 class="font-semibold text-tinta">¿Dudas con los precios?</h2>
                <p class="mt-1 flex-1 text-sm text-suave">Un empleado del taller te asesora por WhatsApp.</p>
                <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener"
                    class="mt-4 inline-block self-start rounded-md border-2 border-enfasis px-4 py-1.5 text-sm font-semibold text-enfasis transition hover:bg-enfasis hover:text-boton-texto">Escribir por WhatsApp</a>
            </section>

            @can('manage-catalog')
                <section class="flex flex-col rounded-lg bg-lienzo p-6 shadow-sm">
                    <h2 class="font-semibold text-tinta">Administración</h2>
                    <p class="mt-1 flex-1 text-sm text-suave">Materiales, precios y todo lo que el taller gestiona desde el sitio.</p>
                    <a href="{{ route('admin.index') }}"
                        class="mt-4 inline-block self-start rounded-md border-2 border-enfasis px-4 py-1.5 text-sm font-semibold text-enfasis transition hover:bg-enfasis hover:text-boton-texto">Ir al panel</a>
                </section>
            @endcan
        </div>
    </div>
</x-app-layout>
