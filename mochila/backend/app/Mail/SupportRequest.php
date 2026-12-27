<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SupportRequest extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{from: string, text: string}>  $conversation
     */
    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public string $userMessage,
        public array $conversation = [],
        public ?int $userId = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            // Responder desde el cliente de correo va directo al visitante
            replyTo: [new Address($this->senderEmail, $this->senderName)],
            subject: 'Consulta de soporte desde el chatbot: '.$this->senderName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.support-request',
        );
    }
}
