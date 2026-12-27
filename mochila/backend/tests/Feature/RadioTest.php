<?php

namespace Tests\Feature;

use App\Models\RadioSetting;
use App\Models\RadioTrack;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RadioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('radio');
        $this->seed(RoleSeeder::class);

        // ffmpeg "convierte" escribiendo el archivo de salida; ffprobe
        // devuelve etiquetas y duración como lo haría con un MP3 real.
        Process::fake(function (PendingProcess $process) {
            $command = $process->command;
            if ($command[0] === 'ffmpeg') {
                file_put_contents(end($command), 'ogg-bytes');

                return Process::result();
            }

            return Process::result(json_encode([
                'format' => ['duration' => '183.4', 'tags' => ['title' => 'Tema ID3', 'artist' => 'Artista ID3']],
            ]));
        });
    }

    private function actingAsRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        Sanctum::actingAs($user);

        return $user;
    }

    private function makeTrack(array $attributes = []): RadioTrack
    {
        static $n = 0;
        $n++;
        Storage::disk('radio')->put("music/track{$n}.ogg", 'ogg-bytes');

        return RadioTrack::create(array_merge([
            'title' => "Pista {$n}",
            'filename' => "track{$n}.ogg",
            'position' => $n,
        ], $attributes));
    }

    public function test_regular_users_cannot_manage_the_radio(): void
    {
        $this->actingAsRole('cliente');

        $this->getJson('/api/radio/tracks')->assertForbidden();
        $this->postJson('/api/radio/skip')->assertForbidden();
    }

    public function test_moderator_uploads_a_track_that_is_converted_and_added_to_the_playlist(): void
    {
        $this->actingAsRole('moderador');

        $response = $this->post('/api/radio/tracks', [
            'file' => UploadedFile::fake()->create('cancion.mp3', 500, 'audio/mpeg'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Tema ID3')
            ->assertJsonPath('data.artist', 'Artista ID3')
            ->assertJsonPath('data.duration', 183)
            ->assertJsonPath('data.original_name', 'cancion.mp3');

        $track = RadioTrack::firstOrFail();
        Storage::disk('radio')->assertExists('music/'.$track->filename);
        $this->assertStringEndsWith('.ogg', $track->filename);
        $this->assertSame("/music/{$track->filename}\n", Storage::disk('radio')->get('control/playlist.txt'));
        Process::assertRan(fn (PendingProcess $p) => $p->command[0] === 'ffmpeg' && in_array('libvorbis', $p->command, true));
    }

    public function test_upload_rejects_non_audio_files(): void
    {
        $this->actingAsRole('administrador');

        $this->post('/api/radio/tracks', [
            'file' => UploadedFile::fake()->create('virus.exe', 10),
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        $this->assertDatabaseCount('radio_tracks', 0);
    }

    public function test_inactive_tracks_are_left_out_of_the_playlist_in_order(): void
    {
        $this->actingAsRole('administrador');
        $a = $this->makeTrack();
        $b = $this->makeTrack();
        $c = $this->makeTrack();

        $this->putJson("/api/radio/tracks/{$b->id}", ['is_active' => false])->assertOk();
        $this->putJson('/api/radio/tracks/reorder', ['ids' => [$c->id, $b->id, $a->id]])
            ->assertOk()
            ->assertJsonPath('data.0.id', $c->id);

        $this->assertSame(
            "/music/{$c->filename}\n/music/{$a->filename}\n",
            Storage::disk('radio')->get('control/playlist.txt'),
        );
    }

    public function test_renaming_a_track_rewrites_its_tags(): void
    {
        $this->actingAsRole('administrador');
        $track = $this->makeTrack();

        $this->putJson("/api/radio/tracks/{$track->id}", ['title' => 'Nuevo título', 'artist' => 'Nueva artista'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Nuevo título');

        Process::assertRan(fn (PendingProcess $p) => $p->command[0] === 'ffmpeg'
            && in_array('title=Nuevo título', $p->command, true)
            && in_array('copy', $p->command, true));
    }

    public function test_deleting_a_track_removes_its_file(): void
    {
        $this->actingAsRole('administrador');
        $track = $this->makeTrack();

        $this->deleteJson("/api/radio/tracks/{$track->id}")->assertOk();

        $this->assertModelMissing($track);
        Storage::disk('radio')->assertMissing('music/'.$track->filename);
        $this->assertSame('', Storage::disk('radio')->get('control/playlist.txt'));
    }

    public function test_settings_are_written_to_the_state_file(): void
    {
        $this->actingAsRole('administrador');

        $this->putJson('/api/radio/settings', ['on_air' => false, 'shuffle' => false])
            ->assertOk()
            ->assertJsonPath('data.on_air', false);

        $this->assertSame("on_air=0\nshuffle=0\n", Storage::disk('radio')->get('control/state'));
    }

    public function test_skip_leaves_a_flag_for_ices_only_when_on_air(): void
    {
        $this->actingAsRole('administrador');

        $this->postJson('/api/radio/skip')->assertOk();
        Storage::disk('radio')->assertExists('control/skip');

        Storage::disk('radio')->delete('control/skip');
        RadioSetting::current()->update(['on_air' => false]);

        $this->postJson('/api/radio/skip')->assertUnprocessable();
        Storage::disk('radio')->assertMissing('control/skip');
    }

    public function test_status_combines_icecast_data_with_the_current_track(): void
    {
        $this->actingAsRole('administrador');
        $track = $this->makeTrack();
        Storage::disk('radio')->put('control/current', "/music/{$track->filename}\n");

        Http::fake([
            '*/status-json.xsl' => Http::response(['icestats' => ['source' => [
                'listenurl' => 'http://localhost:8000/radio.ogg',
                'listeners' => 3,
                'title' => 'Pista 1',
            ]]]),
        ]);

        $this->getJson('/api/radio/status')
            ->assertOk()
            ->assertJsonPath('data.live', true)
            ->assertJsonPath('data.listeners', 3)
            ->assertJsonPath('data.current_track_id', $track->id);
    }

    public function test_status_reports_off_air_when_icecast_is_down(): void
    {
        $this->actingAsRole('administrador');
        Http::fake(['*' => Http::response(null, 500)]);

        $this->getJson('/api/radio/status')
            ->assertOk()
            ->assertJsonPath('data.live', false)
            ->assertJsonPath('data.current_track_id', null);
    }
}
