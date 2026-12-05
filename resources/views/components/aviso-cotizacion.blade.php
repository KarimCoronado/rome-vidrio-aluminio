<div role="alert" class="rounded-lg border border-orange-300 bg-orange-50 p-4 text-orange-900 dark:border-marca-naranja/50 dark:bg-marca-azul dark:text-marca-crema">
    <p class="text-sm font-semibold">Para saber más detalles de la cotización escribir a este número de WhatsApp</p>
    <p class="mt-1 text-lg font-bold">{{ config('negocio.telefono') }}</p>
    <p class="mt-2 text-sm">Los tiempos de espera dependen de la cantidad de trabajo y del tamaño del proyecto.</p>

    <div class="mt-3 flex flex-wrap gap-3">
        <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener"
            class="rounded-md bg-green-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-green-800">Abrir WhatsApp</a>
        <a href="{{ config('negocio.maps_url') }}" target="_blank" rel="noopener"
            class="rounded-md border border-orange-400 px-4 py-2 text-sm font-medium text-orange-900 transition hover:bg-orange-100 dark:border-marca-naranja/60 dark:text-marca-crema dark:hover:bg-marca-naranja/20">Ver en Google Maps</a>
    </div>
</div>
