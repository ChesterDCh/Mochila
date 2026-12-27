<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Genre;
use App\Models\MediaFile;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SolvesProofOfWork;
use Tests\TestCase;
use ZipArchive;

class AlbumDownloadTest extends TestCase
{
    use RefreshDatabase, SolvesProofOfWork;

    private Content $album;

    /** @var array<int, Song> */
    private array $songs = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $genre = Genre::create(['name' => 'Rock', 'slug' => 'rock']);

        $this->album = Content::create([
            'genre_id' => $genre->id,
            'title' => 'Mi Album',
            'slug' => 'mi-album',
            'type' => 'album',
            'release_year' => 2024,
        ]);

        foreach ([1 => 'Intro', 2 => 'La Segunda'] as $number => $title) {
            $song = Song::create(['content_id' => $this->album->id, 'title' => $title, 'artist' => 'Banda', 'track_number' => $number]);
            $path = "music/content_{$this->album->id}/track{$number}.mp3";
            Storage::disk('public')->put($path, "audio-{$number}");

            MediaFile::create([
                'song_id' => $song->id,
                'file_path' => $path,
                'file_size' => 7,
                'file_format' => 'mp3',
                'quality' => 'original',
                'status' => 'completed',
            ]);
            $this->songs[$number] = $song;
        }
    }

    public function test_guest_cannot_get_album_or_song_download_links(): void
    {
        $this->getJson("/api/albums/{$this->album->id}/download-link")->assertUnauthorized();
        $this->getJson("/api/tracks/{$this->songs[1]->id}/download-link")->assertUnauthorized();
        $this->assertDatabaseCount('content_downloads', 0);
    }

    public function test_authenticated_user_downloads_the_album_as_zip_and_it_is_recorded(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $url = $this->getJson("/api/albums/{$this->album->id}/download-link", $this->powHeader($user->id))
            ->assertOk()
            ->json('data.url');

        $this->assertDatabaseHas('content_downloads', [
            'user_id' => $user->id,
            'content_id' => $this->album->id,
            'media_file_id' => null,
            'file_size' => 14,
        ]);

        $response = $this->get($url)->assertOk();
        $this->assertSame('application/zip', $response->headers->get('content-type'));
        $this->assertStringContainsString('mi-album.zip', $response->headers->get('content-disposition'));

        $zipPath = tempnam(sys_get_temp_dir(), 'album');
        file_put_contents($zipPath, $response->streamedContent());

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);
        $this->assertSame(2, $zip->numFiles);
        $this->assertSame('audio-1', $zip->getFromName('01 - intro.mp3'));
        $this->assertSame('audio-2', $zip->getFromName('02 - la-segunda.mp3'));
        $zip->close();
        unlink($zipPath);
    }

    public function test_authenticated_user_downloads_a_single_song(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $song = $this->songs[2];

        $url = $this->getJson("/api/tracks/{$song->id}/download-link", $this->powHeader($user->id))
            ->assertOk()
            ->json('data.url');

        $this->assertDatabaseHas('content_downloads', [
            'user_id' => $user->id,
            'content_id' => $this->album->id,
            'media_file_id' => $song->mediaFiles()->first()->id,
            'file_size' => 7,
        ]);

        $response = $this->get($url)->assertOk();
        $this->assertStringContainsString('la-segunda.mp3', $response->headers->get('content-disposition'));
        $this->assertSame('audio-2', $response->streamedContent());
    }

    public function test_album_and_song_without_files_return_not_found(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $empty = Content::create(['genre_id' => $this->album->genre_id, 'title' => 'Vacio', 'slug' => 'vacio', 'type' => 'album']);
        $song = Song::create(['content_id' => $empty->id, 'title' => 'Sin archivo', 'artist' => 'Banda', 'track_number' => 1]);

        $this->getJson("/api/albums/{$empty->id}/download-link", $this->powHeader($user->id))->assertNotFound();
        $this->getJson("/api/tracks/{$song->id}/download-link", $this->powHeader($user->id))->assertNotFound();
        $this->assertDatabaseCount('content_downloads', 0);
    }

    public function test_album_download_link_rejects_non_music_content(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $movie = Content::create(['genre_id' => $this->album->genre_id, 'title' => 'Peli', 'slug' => 'peli', 'type' => 'movie']);

        $this->getJson("/api/albums/{$movie->id}/download-link", $this->powHeader($user->id))->assertNotFound();
    }

    public function test_album_download_without_valid_signature_is_rejected(): void
    {
        $this->get("/api/albums/{$this->album->id}/download")->assertForbidden();
    }
}
