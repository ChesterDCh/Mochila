<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DiskLimitReached extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  array{path: string, total: int, free: int, used: int, percent: float}  $disk
     */
    public function __construct(
        public string $recipientName,
        public array $disk,
        public int $limit,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Urgente - Límite de capacidad del disco de Mochila ('.$this->limit.'%)',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.disk-limit-reached',
        );
    }
}
