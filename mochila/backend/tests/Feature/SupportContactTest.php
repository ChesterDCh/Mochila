<?php

namespace Tests\Feature;

use App\Mail\SupportRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SupportContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_send_support_request(): void
    {
        Mail::fake();
        config(['services.support.address' => 'soporte@mochila.test']);

        $this->postJson('/api/support/contact', [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'message' => '¿Cómo cambio el idioma del reproductor?',
            'conversation' => [
                ['from' => 'user', 'text' => '¿Cómo cambio el idioma del reproductor?'],
                ['from' => 'bot', 'text' => 'No encontré una respuesta.'],
            ],
        ])->assertCreated();

        Mail::assertSent(SupportRequest::class, function (SupportRequest $mail) {
            return $mail->hasTo('soporte@mochila.test')
                && $mail->hasReplyTo('ana@example.com')
                && count($mail->conversation) === 2;
        });
    }

    public function test_support_request_is_validated(): void
    {
        Mail::fake();

        $this->postJson('/api/support/contact', ['name' => '', 'email' => 'no-es-correo', 'message' => 'hi'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'message']);

        Mail::assertNothingSent();
    }

    public function test_returns_503_when_no_support_address_is_configured(): void
    {
        Mail::fake();
        config(['services.support.address' => null]);

        $this->postJson('/api/support/contact', [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'message' => 'Necesito ayuda con mi cuenta',
        ])->assertStatus(503);

        Mail::assertNothingSent();
    }
}
