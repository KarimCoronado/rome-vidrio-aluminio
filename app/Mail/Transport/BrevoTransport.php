<?php

namespace App\Mail\Transport;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Envía el correo por la API HTTPS de Brevo en lugar de SMTP, porque Railway bloquea los puertos SMTP.
 * Usa el cliente HTTP que ya trae Laravel: no agrega ninguna dependencia. Se activa con MAIL_MAILER=brevo
 * y BREVO_API_KEY (ver config/mail.php y AppServiceProvider).
 *
 * Las imágenes incrustadas por CID no se admiten en la API de Brevo y viajarían como adjuntos normales;
 * los correos de ROME no incrustan imágenes, así que no afecta.
 */
class BrevoTransport extends AbstractTransport
{
    public const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    public function __construct(private readonly string $apiKey, private readonly int $timeoutEnSegundos = 10)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $correo = MessageConverter::toEmail($message->getOriginalMessage());

        try {
            // El tiempo de espera es corto a propósito: con la cola en "sync" el correo se envía dentro de la
            // petición del usuario, y un Brevo lento no debe dejarlo esperando mucho.
            $respuesta = Http::withHeaders(['api-key' => $this->apiKey])
                ->acceptJson()
                ->asJson()
                ->timeout($this->timeoutEnSegundos)
                ->post(self::ENDPOINT, $this->carga($correo));
        } catch (ConnectionException $error) {
            throw new TransportException('No se pudo conectar con Brevo: '.$error->getMessage(), 0, $error);
        }

        if ($respuesta->failed()) {
            $motivo = $respuesta->json('message') ?? Str::limit($respuesta->body(), 300);

            throw new TransportException(sprintf('Brevo rechazó el correo (HTTP %d): %s', $respuesta->status(), $motivo));
        }

        if (is_string($identificador = $respuesta->json('messageId'))) {
            $message->setMessageId($identificador);
        }
    }

    /**
     * El cuerpo que pide POST /v3/smtp/email.
     *
     * @return array<string, mixed>
     */
    private function carga(Email $correo): array
    {
        $remitente = $correo->getFrom()[0] ?? throw new TransportException('El correo no tiene remitente.');

        if ($correo->getTo() === []) {
            throw new TransportException('Brevo necesita al menos un destinatario en "para".');
        }

        $carga = [
            'sender' => $this->direccion($remitente),
            'to' => array_map($this->direccion(...), $correo->getTo()),
            'subject' => (string) $correo->getSubject(),
        ];

        if ($correo->getCc() !== []) {
            $carga['cc'] = array_map($this->direccion(...), $correo->getCc());
        }

        if ($correo->getBcc() !== []) {
            $carga['bcc'] = array_map($this->direccion(...), $correo->getBcc());
        }

        if (($responderA = $correo->getReplyTo()[0] ?? null) !== null) {
            $carga['replyTo'] = $this->direccion($responderA);
        }

        if (($html = $this->contenido($correo->getHtmlBody())) !== null) {
            $carga['htmlContent'] = $html;
        }

        if (($texto = $this->contenido($correo->getTextBody())) !== null) {
            $carga['textContent'] = $texto;
        }

        foreach ($correo->getAttachments() as $adjunto) {
            $carga['attachment'][] = [
                'name' => $adjunto->getFilename() ?? 'archivo',
                'content' => base64_encode($adjunto->getBody()),
            ];
        }

        return $carga;
    }

    /** @return array{email: string, name?: string} */
    private function direccion(Address $direccion): array
    {
        return $direccion->getName() === ''
            ? ['email' => $direccion->getAddress()]
            : ['email' => $direccion->getAddress(), 'name' => $direccion->getName()];
    }

    /** Symfony guarda el cuerpo como texto o como recurso; la API necesita siempre texto. */
    private function contenido(mixed $cuerpo): ?string
    {
        if (is_resource($cuerpo)) {
            $cuerpo = stream_get_contents($cuerpo);
        }

        return is_string($cuerpo) && $cuerpo !== '' ? $cuerpo : null;
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
