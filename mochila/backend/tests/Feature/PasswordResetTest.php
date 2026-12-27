<?php

namespace Tests\Feature;

use App\Mail\PasswordResetLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['app.frontend_url' => 'http://localhost:5173']);
    }

    public function test_forgot_password_sends_a_link_to_the_spa(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/auth/forgot-password', ['email' => 'ana@example.com'])->assertOk();

        Mail::assertSent(PasswordResetLink::class, function (PasswordResetLink $mail) use ($user) {
            return $mail->hasTo('ana@example.com')
                && $mail->user->is($user)
                && str_starts_with($mail->url, 'http://localhost:5173/restablecer-contrasena?token=')
                && str_contains($mail->url, 'email=ana%40example.com');
        });
    }

    public function test_unknown_email_gets_the_same_response_without_mail(): void
    {
        $known = User::factory()->create(['email' => 'ana@example.com']);

        $knownMessage = $this->postJson('/api/auth/forgot-password', ['email' => $known->email])->json('message');

        $this->postJson('/api/auth/forgot-password', ['email' => 'nadie@example.com'])
            ->assertOk()
            ->assertJsonPath('message', $knownMessage);

        Mail::assertSentCount(1);
    }

    public function test_mail_failure_returns_a_clean_503(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);
        Mail::shouldReceive('to')->andThrow(new TransportException('SMTP caído'));

        $this->postJson('/api/auth/forgot-password', ['email' => 'ana@example.com'])
            ->assertStatus(503)
            ->assertJsonMissingPath('exception');
    }

    public function test_reset_changes_the_password_and_revokes_tokens(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $user->createToken('auth_token');
        $token = Password::createToken($user);

        $this->postJson('/api/auth/reset-password', [
            'token' => $token,
            'email' => 'ana@example.com',
            'password' => 'nueva-clave-123',
            'password_confirmation' => 'nueva-clave-123',
        ])->assertOk();

        $this->assertTrue(Hash::check('nueva-clave-123', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());

        $this->postJson('/api/auth/login', ['email' => 'ana@example.com', 'password' => 'nueva-clave-123'])
            ->assertOk();
    }

    public function test_reset_link_works_only_once(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $payload = [
            'token' => Password::createToken($user),
            'email' => 'ana@example.com',
            'password' => 'nueva-clave-123',
            'password_confirmation' => 'nueva-clave-123',
        ];

        $this->postJson('/api/auth/reset-password', $payload)->assertOk();
        $this->postJson('/api/auth/reset-password', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);

        $this->postJson('/api/auth/reset-password', [
            'token' => 'inventado',
            'email' => 'ana@example.com',
            'password' => 'nueva-clave-123',
            'password_confirmation' => 'nueva-clave-123',
        ])->assertStatus(422);

        $this->assertFalse(Hash::check('nueva-clave-123', $user->fresh()->password));
    }

    public function test_social_account_can_set_its_first_password(): void
    {
        $user = User::factory()->create(['email' => 'ana@gmail.com', 'password' => null]);

        $this->postJson('/api/auth/forgot-password', ['email' => 'ana@gmail.com'])->assertOk();
        Mail::assertSent(PasswordResetLink::class);

        $this->postJson('/api/auth/reset-password', [
            'token' => Password::createToken($user),
            'email' => 'ana@gmail.com',
            'password' => 'nueva-clave-123',
            'password_confirmation' => 'nueva-clave-123',
        ])->assertOk();

        $this->assertTrue($user->fresh()->has_password);
    }
}
