<?php

namespace Tests\Feature;

use App\Mail\PasswordResetLink;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminUserPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['app.frontend_url' => 'http://localhost:5173']);

        $this->seed(RoleSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('administrador');
    }

    public function test_admin_sends_a_reset_link_without_changing_the_password(): void
    {
        $user = User::factory()->create(['password' => 'clave-original']);
        Sanctum::actingAs($this->admin);

        $this->postJson("/api/users/{$user->id}/reset-password")->assertOk();

        Mail::assertSent(PasswordResetLink::class, fn (PasswordResetLink $mail) => $mail->hasTo($user->email)
            && str_starts_with($mail->url, 'http://localhost:5173/restablecer-contrasena?token='));
        $this->assertTrue(Hash::check('clave-original', $user->fresh()->password));
    }

    public function test_social_account_without_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => null]);
        Sanctum::actingAs($this->admin);

        $this->postJson("/api/users/{$user->id}/reset-password")->assertStatus(422);

        Mail::assertNothingSent();
        $this->assertNull($user->fresh()->password);
    }

    public function test_second_link_within_a_minute_is_throttled(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($this->admin);

        $this->postJson("/api/users/{$user->id}/reset-password")->assertOk();
        $this->postJson("/api/users/{$user->id}/reset-password")->assertStatus(429);

        Mail::assertSentCount(1);
    }

    public function test_non_admin_cannot_send_reset_links(): void
    {
        $moderator = User::factory()->create();
        $moderator->assignRole('moderador');
        $user = User::factory()->create();
        Sanctum::actingAs($moderator);

        $this->postJson("/api/users/{$user->id}/reset-password")->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_user_list_shows_how_each_user_registered(): void
    {
        $google = User::factory()->create(['password' => null]);
        $google->socialAccounts()->create(['provider' => 'google', 'provider_id' => '123']);
        Sanctum::actingAs($this->admin);

        $users = collect($this->getJson('/api/users')->assertOk()->json('data.data'))->keyBy('id');

        $this->assertFalse($users[$google->id]['has_password']);
        $this->assertSame('google', $users[$google->id]['social_accounts'][0]['provider']);
        $this->assertTrue($users[$this->admin->id]['has_password']);
        $this->assertSame([], $users[$this->admin->id]['social_accounts']);
    }
}
