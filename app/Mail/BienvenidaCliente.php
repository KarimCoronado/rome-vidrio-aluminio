<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/** Al cliente, cuando confirma su correo: la cuenta ya está lista y puede pedir su primera cotización. */
class BienvenidaCliente extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public User $user)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bienvenido a '.config('negocio.nombre'));
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.bienvenida',
            text: 'mail.texto.bienvenida',
            with: ['cliente' => $this->user, 'nombre' => Str::before($this->user->name, ' '), 'url' => route('quotes.create')],
        );
    }
}
