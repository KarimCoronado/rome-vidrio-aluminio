<x-correo-base :titulo="'Nueva cotización '.$quote->folio()">
    <p style="margin:0 0 16px 0;">
        <strong>{{ $cliente->name }}</strong>
        (<a href="mailto:{{ $cliente->email }}" style="color:#2C3B4D;">{{ $cliente->email }}</a>)
        mandó la cotización <strong>{{ $quote->folio() }}</strong>.
    </p>

    <x-correo-lineas :quote="$quote" />

    @if ($quote->notes)
        <p style="margin:0 0 8px 0;font-size:14px;"><strong>Notas del cliente:</strong> {{ $quote->notes }}</p>
    @endif

    <x-correo-boton :url="$url">Revisar en el panel</x-correo-boton>

    <p style="margin:0;font-size:14px;color:#4b5563;">Si respondes este correo, tu respuesta le llega directo al cliente.</p>
</x-correo-base>
