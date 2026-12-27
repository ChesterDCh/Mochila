<?php

namespace Tests\Feature;

use App\Models\RadioListenerSample;
use App\Models\RadioTrack;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RadioStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('radio');
        $this->seed(RoleSeeder::class);
    }

    private function fakeIcecast(int $listeners): void
    {
        Http::fake([
            '*/status-json.xsl' => Http::response(['icestats' => ['source' => [
                'listenurl' => 'http://localhost:8000/radio.ogg',
                'listeners' => $listeners,
                'artist' => 'Artista',
                'title' => 'Tema',
            ]]]),
        ]);
    }

    private function actingAsAdmin(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('administrador');
        Sanctum::actingAs($admin);
    }

    public function test_sample_command_stores_listeners_and_current_track(): void
    {
        $track = RadioTrack::create(['title' => 'Pista 1', 'filename' => 'track1.ogg']);
        Storage::disk('radio')->put('control/current', "/music/track1.ogg\n");
        $this->fakeIcecast(4);

        $this->artisan('radio:sample')->assertSuccessful();

        $sample = RadioListenerSample::sole();
        $this->assertSame(4, $sample->listeners);
        $this->assertSame($track->id, $sample->radio_track_id);
        $this->assertSame('Pista 1', $sample->title);
    }

    public function test_sample_command_falls_back_to_the_icecast_title(): void
    {
        $this->fakeIcecast(1);

        $this->artisan('radio:sample')->assertSuccessful();

        $this->assertSame('Artista - Tema', RadioListenerSample::sole()->title);
    }

    public function test_no_sample_is_stored_while_off_air(): void
    {
        Http::fake(['*' => Http::response(null, 500)]);

        $this->artisan('radio:sample')->assertSuccessful();

        $this->assertDatabaseCount('radio_listener_samples', 0);
    }

    public function test_admin_sees_radio_audience_stats(): void
    {
        $this->fakeIcecast(2);
        $today = now()->setTime(10, 0);

        foreach ([[0, 2, 'Pista A'], [1, 4, 'Pista A'], [2, 0, 'Pista B'], [3, 3, 'Pista B']] as [$minute, $listeners, $title]) {
            RadioListenerSample::create([
                'sampled_at' => $today->copy()->addMinutes($minute),
                'listeners' => $listeners,
                'title' => $title,
            ]);
        }
        // Fuera del rango por defecto (últimos 30 días)
        RadioListenerSample::create(['sampled_at' => now()->subDays(40), 'listeners' => 50, 'title' => 'Pista A']);

        $this->actingAsAdmin();

        $this->getJson('/api/radio-stats')
            ->assertOk()
            ->assertJsonPath('data.summary.live', true)
            ->assertJsonPath('data.summary.current_listeners', 2)
            ->assertJsonPath('data.summary.peak_listeners', 4)
            ->assertJsonPath('data.summary.avg_listeners', 2.3)
            ->assertJsonPath('data.summary.listening_seconds', 9 * 60)
            ->assertJsonPath('data.summary.on_air_seconds', 4 * 60)
            ->assertJsonCount(30, 'data.timeline')
            ->assertJsonPath('data.timeline.29', [
                'period' => $today->toDateString(),
                'listening_seconds' => 9 * 60,
                'peak_listeners' => 4,
            ])
            ->assertJsonCount(24, 'data.by_hour')
            ->assertJsonPath('data.by_hour.10', ['hour' => 10, 'avg_listeners' => 2.3])
            ->assertJsonPath('data.top_tracks.0', ['title' => 'Pista A', 'listening_seconds' => 6 * 60, 'peak_listeners' => 4])
            ->assertJsonPath('data.top_tracks.1', ['title' => 'Pista B', 'listening_seconds' => 3 * 60, 'peak_listeners' => 3]);
    }

    public function test_only_admin_can_see_radio_stats(): void
    {
        $user = User::factory()->create();
        $user->assignRole('moderador');
        Sanctum::actingAs($user);

        $this->getJson('/api/radio-stats')->assertForbidden();
    }
}
