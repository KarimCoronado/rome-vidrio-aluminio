<?php

namespace App\Mail;

use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/** Al cliente, en cuanto manda su cotización: confirma que el taller la recibió y resume lo pedido. */
class CotizacionRecibida extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Quote $quote)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Recibimos tu cotización {$this->quote->folio()}");
    }

    public function content(): Content
    {
        $this->quote->loadMissing(['user', 'lines']);

        return new Content(
            view: 'mail.cotizacion-recibida',
            text: 'mail.texto.cotizacion-recibida',
            with: ['quote' => $this->quote, 'cliente' => $this->quote->user, 'nombre' => Str::before($this->quote->user->name, ' '), 'url' => route('quotes.show', $this->quote)],
        );
    }
}
