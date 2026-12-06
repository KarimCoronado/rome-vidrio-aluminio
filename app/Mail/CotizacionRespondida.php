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

/** Al cliente, cuando el taller marca su cotización como respondida: trae el mensaje y los precios confirmados. */
class CotizacionRespondida extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Quote $quote)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "El taller respondió tu cotización {$this->quote->folio()}");
    }

    public function content(): Content
    {
        $this->quote->loadMissing(['user', 'lines']);

        return new Content(
            view: 'mail.cotizacion-respondida',
            text: 'mail.texto.cotizacion-respondida',
            with: ['quote' => $this->quote, 'cliente' => $this->quote->user, 'nombre' => Str::before($this->quote->user->name, ' '), 'url' => route('quotes.show', $this->quote)],
        );
    }
}
