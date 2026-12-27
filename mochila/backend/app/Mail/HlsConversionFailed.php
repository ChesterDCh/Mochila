<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Se envía sin cola desde TranscodeToHls: ya corre en el worker, y encolado
 * esperaría detrás de las conversiones pendientes.
 */
class HlsConversionFailed extends Mailable
{
    public function __construct(
        public string $recipientName,
        public string $title,
        public string $fileFormat,
        public string $reason,
        public int $mediaFileId,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'No se pudo convertir el video "'.$this->title.'" en Mochila',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.hls-conversion-failed',
        );
    }
}
