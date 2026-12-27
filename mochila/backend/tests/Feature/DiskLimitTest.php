<?php

namespace Tests\Feature;

use App\Mail\DiskLimitReached;
use App\Models\Content;
use App\Models\Genre;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DiskLimitTest extends TestCase
{
    use RefreshDatabase;

    private Content $movie;

    private User $admin;

    private User $moderator;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');
        $this->seed(RoleSeeder::class);

        // Se vigila una carpeta real (el disco de la máquina de tests); el
        // límite se fuerza por porcentaje: 0 = lleno, 101 = nunca se alcanza
        config(['disk_limit.paths' => [sys_get_temp_dir()]]);

        $this->admin = $this->userWithRole('administrador');
        $this->moderator = $this->userWithRole('moderador');

        $genre = Genre::create(['name' => 'Drama', 'slug' => 'drama']);
        $this->movie = Content::create([
            'genre_id' => $genre->id,
            'title' => 'Mi Película',
            'slug' => 'mi-pelicula',
            'type' => 'movie',
            'release_year' => 2024,
        ]);
    }

    private function userWithRole(string $role, bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);
        $user->assignRole($role);

        return $user;
    }

    private function uploadSubtitle()
    {
        return $this->post("/api/content/{$this->movie->id}/subtitles", [
            'language' => 'es',
            'subtitle' => UploadedFile::fake()->createWithContent('es.srt', "1\n00:00:01,000 --> 00:00:02,000\nHola\n"),
        ], ['Accept' => 'application/json']);
    }

    public function test_upload_is_rejected_and_staff_is_notified_when_disk_is_over_the_limit(): void
    {
        config(['disk_limit.percent' => 0]);
        $client = $this->userWithRole('cliente');
        $inactiveAdmin = $this->userWithRole('administrador', active: false);
        Sanctum::actingAs($this->moderator);

        $this->uploadSubtitle()
            ->assertStatus(507)
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'límite del 0%'));

        $this->assertDatabaseCount('subtitles', 0);
        $this->assertEmpty(Storage::disk('public')->allFiles());

        Mail::assertQueued(DiskLimitReached::class, 2);
        Mail::assertQueued(DiskLimitReached::class, fn ($mail) => $mail->hasTo($this->admin->email));
        Mail::assertQueued(DiskLimitReached::class, fn ($mail) => $mail->hasTo($this->moderator->email));
        Mail::assertNotQueued(DiskLimitReached::class, fn ($mail) => $mail->hasTo($client->email) || $mail->hasTo($inactiveAdmin->email));
    }

    public function test_notification_is_not_repeated_on_every_rejected_upload(): void
    {
        config(['disk_limit.percent' => 0]);
        Sanctum::actingAs($this->admin);

        $this->uploadSubtitle()->assertStatus(507);
        $this->uploadSubtitle()->assertStatus(507);

        Mail::assertQueued(DiskLimitReached::class, 2);
    }

    public function test_upload_works_while_there_is_space(): void
    {
        config(['disk_limit.percent' => 101]);
        Sanctum::actingAs($this->admin);

        $this->uploadSubtitle()->assertCreated();

        $this->assertDatabaseCount('subtitles', 1);
        Mail::assertNothingQueued();
    }

    public function test_requests_without_files_are_not_blocked(): void
    {
        config(['disk_limit.percent' => 0]);
        Sanctum::actingAs($this->admin);

        $this->putJson("/api/content/{$this->movie->id}", ['title' => 'Nuevo título'])->assertOk();

        Mail::assertNothingQueued();
    }

    public function test_check_command_notifies_staff(): void
    {
        config(['disk_limit.percent' => 0]);

        $this->artisan('disk:check')->assertFailed();

        Mail::assertQueued(DiskLimitReached::class, 2);
    }

    public function test_staff_can_see_disk_usage(): void
    {
        config(['disk_limit.percent' => 0]);
        Sanctum::actingAs($this->moderator);

        $this->getJson('/api/disk-usage')
            ->assertOk()
            ->assertJsonPath('data.limit_percent', 0)
            ->assertJsonPath('data.over_limit', true)
            ->assertJsonStructure(['data' => ['disks' => [['total', 'free', 'used', 'percent']]]])
            ->assertJsonMissingPath('data.disks.0.path');
    }

    public function test_clients_cannot_see_disk_usage(): void
    {
        Sanctum::actingAs($this->userWithRole('cliente'));

        $this->getJson('/api/disk-usage')->assertForbidden();
    }
}
