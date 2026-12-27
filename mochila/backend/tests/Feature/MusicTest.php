<?php

namespace Tests\Feature;

use App\Jobs\TranscodeToHls;
use App\Models\Collection;
use App\Models\Content;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MusicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Queue::fake();
        $this->seed(RoleSeeder::class);

        // ffprobe devuelve la duración en segundos, o los datos de un video de 480p
        // cuando se revisa la resolución de un videoclip; ffmpeg (thumbnail) no hace nada
        Process::fake(function (PendingProcess $process) {
            if (in_array('stream=codec_type,codec_name,height,bit_rate:format=duration,bit_rate', $process->command, true)) {
                return Process::result(json_encode([
                    'streams' => [['codec_type' => 'video', 'codec_name' => 'h264', 'height' => 480]],
                    'format' => ['duration' => '183.4'],
                ]));
            }

            return Process::result('183.4');
        });
    }

    private function actingAsRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        Sanctum::actingAs($user);

        return $user;
    }

    private function makeAlbum(): Content
    {
        return Content::create(['title' => 'Mi Álbum', 'slug' => 'mi-album', 'type' => 'album']);
    }

    private function makeSong(Content $album, int $number): Song
    {
        return Song::create([
            'content_id' => $album->id,
            'title' => "Tema {$number}",
            'artist' => 'Artista',
            'track_number' => $number,
            'duration' => 180,
        ]);
    }

    public function test_staff_creates_an_album_from_a_folder_with_its_cover(): void
    {
        $admin = $this->actingAsRole('administrador');
        $collection = Collection::create(['name' => 'Rock', 'slug' => 'rock', 'user_id' => $admin->id, 'content_types' => ['music']]);

        $this->post('/api/songs', [
            'title' => 'Grandes Éxitos',
            'collection_id' => $collection->id,
            'poster' => UploadedFile::fake()->image('cover.jpg'),
        ])->assertCreated()
            ->assertJsonPath('data.type', 'album')
            ->assertJsonPath('data.slug', 'grandes-exitos');

        $album = Content::where('slug', 'grandes-exitos')->first();
        $this->assertNotNull($album->poster_url);
        $this->assertEquals([$collection->id], $album->collections()->pluck('collections.id')->all());
    }

    public function test_staff_renames_an_album_and_replaces_its_poster(): void
    {
        $this->actingAsRole('administrador');
        $oldPath = UploadedFile::fake()->image('old.jpg')->store('posters', 'public');
        $album = Content::create([
            'title' => 'Viejo', 'slug' => 'viejo', 'type' => 'album',
            'poster_url' => Storage::disk('public')->url($oldPath),
        ]);

        $this->post("/api/songs/{$album->id}", [
            '_method' => 'PUT',
            'title' => 'Nuevo nombre',
            'poster' => UploadedFile::fake()->image('cover.png'),
        ])->assertOk()->assertJsonPath('data.title', 'Nuevo nombre');

        $album->refresh();
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists(Content::storagePathFromUrl($album->poster_url));
    }

    public function test_regular_users_cannot_upload_music(): void
    {
        $album = $this->makeAlbum();
        $this->actingAsRole('cliente');

        $this->postJson('/api/songs', ['title' => 'X'])->assertForbidden();
        $this->post("/api/songs/{$album->id}/tracks/upload", [
            'file' => UploadedFile::fake()->create('a.mp3', 100, 'audio/mpeg'),
        ])->assertForbidden();
    }

    public function test_uploading_an_mp3_creates_the_song_and_its_file(): void
    {
        $album = $this->makeAlbum();
        $this->actingAsRole('moderador');

        $this->post("/api/songs/{$album->id}/tracks/upload", [
            'file' => UploadedFile::fake()->create('01 Intro.mp3', 100, 'audio/mpeg'),
            'title' => 'Intro',
            'artist' => 'Banda',
        ])->assertCreated()
            ->assertJsonPath('data.track_number', 1)
            ->assertJsonPath('data.duration', 183)
            ->assertJsonPath('data.media_files.0.file_format', 'mp3');

        $song = Song::first();
        Storage::disk('public')->assertExists($song->mediaFiles->first()->file_path);
        $this->assertStringStartsWith("music/content_{$album->id}/", $song->mediaFiles->first()->file_path);
        Queue::assertNothingPushed();

        // La siguiente pista sin número va al final
        $this->post("/api/songs/{$album->id}/tracks/upload", [
            'file' => UploadedFile::fake()->create('02.mp3', 100, 'audio/mpeg'),
        ])->assertCreated()->assertJsonPath('data.track_number', 2);
    }

    public function test_uploading_a_music_video_queues_hls(): void
    {
        $album = $this->makeAlbum();
        $this->actingAsRole('administrador');

        $this->post("/api/songs/{$album->id}/tracks/upload", [
            'file' => UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4'),
        ])->assertCreated()
            ->assertJsonPath('data.media_files.0.codec', 'h264');

        Queue::assertPushed(TranscodeToHls::class);
    }

    public function test_tracks_reject_unsupported_files(): void
    {
        $album = $this->makeAlbum();
        $this->actingAsRole('administrador');

        $this->post("/api/songs/{$album->id}/tracks/upload", [
            'file' => UploadedFile::fake()->create('notas.txt', 1, 'text/plain'),
        ], ['Accept' => 'application/json'])->assertUnprocessable();
    }

    public function test_users_build_their_own_music_playlists(): void
    {
        $album = $this->makeAlbum();
        [$first, $second] = [$this->makeSong($album, 1), $this->makeSong($album, 2)];
        $this->actingAsRole('cliente');

        $playlistId = $this->postJson('/api/playlists', ['title' => 'Para correr', 'kind' => 'music'])
            ->assertCreated()
            ->assertJsonPath('data.kind', 'music')
            ->json('data.id');

        $this->postJson("/api/playlists/{$playlistId}/songs", ['song_id' => $first->id])->assertCreated();
        $this->postJson("/api/playlists/{$playlistId}/songs", ['song_id' => $second->id])->assertCreated();
        $this->postJson("/api/playlists/{$playlistId}/songs", ['song_id' => $first->id])->assertUnprocessable();

        $this->putJson("/api/playlists/{$playlistId}/songs/reorder", ['song_ids' => [$second->id, $first->id]])->assertOk();

        $this->getJson("/api/playlists/{$playlistId}")
            ->assertOk()
            ->assertJsonPath('data.songs.0.id', $second->id)
            ->assertJsonPath('data.songs.1.id', $first->id);

        $this->getJson('/api/playlists/my-playlists?kind=music')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.songs_count', 2);

        $this->deleteJson("/api/playlists/{$playlistId}/songs/{$second->id}")->assertOk();
        $this->assertDatabaseMissing('playlist_songs', ['playlist_id' => $playlistId, 'song_id' => $second->id]);
    }

    public function test_music_and_content_playlists_do_not_mix(): void
    {
        $album = $this->makeAlbum();
        $song = $this->makeSong($album, 1);
        $user = $this->actingAsRole('cliente');

        $contentList = Playlist::create(['user_id' => $user->id, 'title' => 'Pelis']);
        $musicList = Playlist::create(['user_id' => $user->id, 'title' => 'Temas', 'kind' => 'music']);

        $this->postJson("/api/playlists/{$contentList->id}/songs", ['song_id' => $song->id])->assertUnprocessable();
        $this->postJson("/api/playlists/{$musicList->id}/add-content", ['content_id' => $album->id])->assertUnprocessable();
    }

    public function test_only_the_owner_can_change_a_music_playlist(): void
    {
        $song = $this->makeSong($this->makeAlbum(), 1);
        $owner = User::factory()->create();
        $playlist = Playlist::create(['user_id' => $owner->id, 'title' => 'Mía', 'kind' => 'music']);

        $this->actingAsRole('cliente');

        $this->postJson("/api/playlists/{$playlist->id}/songs", ['song_id' => $song->id])->assertForbidden();
        $this->putJson("/api/playlists/{$playlist->id}/songs/reorder", ['song_ids' => [$song->id]])->assertForbidden();
    }
}
