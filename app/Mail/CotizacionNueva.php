<?php

namespace App\Mail;

use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Al negocio, cuando un cliente manda una cotización. Si el taller responde este correo,
 * la respuesta le llega directo al cliente (reply-to).
 */
class CotizacionNueva extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Quote $quote)
    {
    }

    public function envelope(): Envelope
    {
        $this->quote->loadMissing('user');

        return new Envelope(
            subject: "Nueva cotización {$this->quote->folio()} de {$this->quote->user->name}",
            replyTo: [new Address($this->quote->user->email, $this->quote->user->name)],
        );
    }

    public function content(): Content
    {
        $this->quote->loadMissing(['user', 'lines']);

        return new Content(
            view: 'mail.cotizacion-nueva',
            text: 'mail.texto.cotizacion-nueva',
            with: ['quote' => $this->quote, 'cliente' => $this->quote->user, 'nombre' => Str::before($this->quote->user->name, ' '), 'url' => route('admin.quotes.show', $this->quote)],
        );
    }
}
