<x-app-layout title="Mi panel">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold text-tinta sm:text-3xl">Hola, {{ auth()->user()->name }}</h1>

        @can('manage-catalog')
            {{-- El taller es quien atiende las cotizaciones y el WhatsApp, así que no se le ofrece pedir una cotización. --}}
            <p class="mt-2 max-w-2xl text-cuerpo">
                Desde aquí gestionas lo que llega al taller: cotizaciones de clientes, materiales y precios.
            </p>

            <div class="mt-8">
                <x-admin-tarjetas />
            </div>
        @else
            <p class="mt-2 max-w-2xl text-cuerpo">
                Desde aquí pides tu cotización y, en cuanto el taller la revise, la consultas y la contestas.
            </p>

            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <section class="flex flex-col rounded-lg bg-lienzo p-6 shadow-sm">
                    <h2 class="font-semibold text-tinta">Pedir una cotización</h2>
                    <p class="mt-1 flex-1 text-sm text-suave">Elige tus productos, captura las medidas y mira el precio sugerido al momento.</p>
                    <a href="{{ route('quotes.create') }}"
                        class="mt-4 inline-block self-start rounded-md bg-boton px-4 py-2 text-sm font-semibold text-boton-texto transition hover:bg-boton-hover">Nueva cotización</a>
                </section>

                <section class="flex flex-col rounded-lg bg-lienzo p-6 shadow-sm">
                    <h2 class="font-semibold text-tinta">Mis cotizaciones</h2>
                    <p class="mt-1 flex-1 text-sm text-suave">Consulta lo que has pedido y lo que respondió el taller.</p>
                    <a href="{{ route('quotes.index') }}"
                        class="mt-4 inline-block self-start rounded-md border-2 border-enfasis px-4 py-1.5 text-sm font-semibold text-enfasis transition hover:bg-enfasis hover:text-boton-texto">Ver mis cotizaciones</a>
                </section>

                <section class="flex flex-col rounded-lg bg-lienzo p-6 shadow-sm">
                    <h2 class="font-semibold text-tinta">¿Dudas con los precios?</h2>
                    <p class="mt-1 flex-1 text-sm text-suave">Un empleado del taller te asesora por WhatsApp.</p>
                    <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener"
                        class="mt-4 inline-block self-start rounded-md border-2 border-enfasis px-4 py-1.5 text-sm font-semibold text-enfasis transition hover:bg-enfasis hover:text-boton-texto">Escribir por WhatsApp</a>
                </section>
            </div>
        @endcan
    </div>
</x-app-layout>
