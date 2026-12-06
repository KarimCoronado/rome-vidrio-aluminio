<?php

namespace App\Services;

use App\Mail\CotizacionNueva;
use App\Mail\CotizacionRecibida;
use App\Mail\CotizacionRespondida;
use App\Models\Quote;
use Illuminate\Support\Facades\Mail;

/**
 * Los correos que acompañan a una cotización. Van a la cola y, si el correo falla, el error se reporta
 * pero no se interrumpe lo que el cliente o el taller estaba haciendo: la cotización ya quedó guardada.
 */
class AvisosDeCotizacion
{
    /** El cliente acaba de mandar su cotización: confirmación para él y aviso para el taller. */
    public function recibida(Quote $quote): void
    {
        $quote->loadMissing('user');

        rescue(fn () => Mail::to($quote->user)->queue(new CotizacionRecibida($quote)), report: true);
        rescue(fn () => Mail::to(config('negocio.correo'))->queue(new CotizacionNueva($quote)), report: true);
    }

    /** El taller respondió la cotización. */
    public function respondida(Quote $quote): void
    {
        $quote->loadMissing('user');

        rescue(fn () => Mail::to($quote->user)->queue(new CotizacionRespondida($quote)), report: true);
    }
}
