<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class SocialAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        config([
            'services.google.client_id' => 'google-id',
            'services.google.client_secret' => 'google-secret',
            'services.google.redirect' => 'http://localhost:5173/auth/google/callback',
            'services.facebook.client_id' => null,
        ]);
    }

    private function fakeGoogleUser(string $id = 'g-123', string $email = 'ana@gmail.com'): void
    {
        $socialUser = (new SocialiteUser)->map([
            'id' => $id,
            'name' => 'Ana Google',
            'email' => $email,
            'avatar' => 'https://lh3.googleusercontent.com/ana.jpg',
        ])->setRaw(['email_verified' => true]);

        $provider = Mockery::mock();
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($socialUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_only_configured_providers_are_listed(): void
    {
        $this->getJson('/api/auth/social/providers')
            ->assertOk()
            ->assertExactJson(['providers' => ['google']]);
    }

    public function test_redirect_returns_google_authorization_url_with_state(): void
    {
        $url = $this->getJson('/api/auth/google/redirect?state=abc123')
            ->assertOk()
            ->json('url');

        $this->assertStringStartsWith('https://accounts.google.com/', $url);
        $this->assertStringContainsString('state=abc123', $url);
    }

    public function test_unconfigured_provider_is_not_available(): void
    {
        $this->getJson('/api/auth/facebook/redirect?state=abc')->assertNotFound();
    }

    public function test_google_callback_registers_a_client_without_password(): void
    {
        $this->fakeGoogleUser();

        $this->postJson('/api/auth/google/callback', ['code' => 'auth-code'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user'])
            ->assertJsonPath('user.email', 'ana@gmail.com')
            ->assertJsonPath('user.has_password', false);

        $user = User::where('email', 'ana@gmail.com')->firstOrFail();
        $this->assertNull($user->password);
        $this->assertTrue($user->hasRole('cliente'));
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'google', 'provider_id' => 'g-123']);
    }

    public function test_google_callback_logs_in_the_same_user_again(): void
    {
        $this->fakeGoogleUser();

        $this->postJson('/api/auth/google/callback', ['code' => 'one'])->assertOk();
        $this->postJson('/api/auth/google/callback', ['code' => 'two'])->assertOk();

        $this->assertSame(1, User::where('email', 'ana@gmail.com')->count());
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_google_callback_links_an_existing_password_account(): void
    {
        $existing = User::factory()->create(['email' => 'ana@gmail.com']);
        $this->fakeGoogleUser();

        $this->postJson('/api/auth/google/callback', ['code' => 'auth-code'])
            ->assertOk()
            ->assertJsonPath('user.id', $existing->id)
            ->assertJsonPath('user.has_password', true);
    }

    public function test_inactive_user_cannot_log_in_with_google(): void
    {
        User::factory()->create(['email' => 'ana@gmail.com', 'is_active' => false]);
        $this->fakeGoogleUser();

        $this->postJson('/api/auth/google/callback', ['code' => 'auth-code'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_social_user_cannot_change_password(): void
    {
        $user = User::factory()->create(['password' => null]);
        $user->assignRole('cliente');
        Sanctum::actingAs($user);

        $this->putJson('/api/users/profile/password', [
            'current_password' => 'x',
            'password' => 'nueva-clave-123',
            'password_confirmation' => 'nueva-clave-123',
        ])->assertStatus(422);

        $this->assertNull($user->fresh()->password);
    }

    public function test_social_user_cannot_log_in_with_password(): void
    {
        User::factory()->create(['email' => 'ana@gmail.com', 'password' => null]);

        $this->postJson('/api/auth/login', ['email' => 'ana@gmail.com', 'password' => ''])
            ->assertStatus(422);
        $this->postJson('/api/auth/login', ['email' => 'ana@gmail.com', 'password' => 'cualquiera'])
            ->assertStatus(422);
    }
}
