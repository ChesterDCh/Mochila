<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\DownloadBasketItem;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\MediaFile;
use App\Models\Season;
use App\Models\Series;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SolvesProofOfWork;
use Tests\TestCase;
use ZipArchive;

class BasketSelectionDownloadTest extends TestCase
{
    use RefreshDatabase, SolvesProofOfWork;

    private User $user;

    /** @var array<string, DownloadBasketItem> */
    private array $items = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        $genre = Genre::create(['name' => 'Varios', 'slug' => 'varios']);
        $this->user = User::factory()->create();

        $movie = Content::create(['genre_id' => $genre->id, 'title' => 'Mi Peli', 'slug' => 'mi-peli', 'type' => 'movie']);
        $this->addFile(['content_id' => $movie->id], 'videos/peli.mp4', 'pelicula', 'mp4');

        $archive = Content::create(['genre_id' => $genre->id, 'title' => 'Paquete', 'slug' => 'paquete', 'type' => 'archive', 'archive_password' => 'secreto']);
        $this->addFile(['content_id' => $archive->id, 'disk' => 'local'], 'documents/paquete.zip', 'zipdata', 'zip', 'local');

        $album = Content::create(['genre_id' => $genre->id, 'title' => 'Mi Disco', 'slug' => 'mi-disco', 'type' => 'album']);
        $song = Song::create(['content_id' => $album->id, 'title' => 'Tema Uno', 'artist' => 'Banda', 'track_number' => 3]);
        $this->addFile(['song_id' => $song->id], 'music/tema.mp3', 'audio', 'mp3');

        $show = Content::create(['genre_id' => $genre->id, 'title' => 'Mi Serie', 'slug' => 'mi-serie', 'type' => 'series']);
        $series = Series::create(['content_id' => $show->id, 'total_seasons' => 1, 'total_episodes' => 1]);
        $season = Season::create(['series_id' => $series->id, 'season_number' => 1, 'title' => 'Temporada 1']);
        $episode = Episode::create(['season_id' => $season->id, 'episode_number' => 1, 'title' => 'Piloto', 'duration' => 1]);
        $this->addFile(['episode_id' => $episode->id], 'videos/ep1.mp4', 'episodio', 'mp4');
        $episode2 = Episode::create(['season_id' => $season->id, 'episode_number' => 2, 'title' => 'Final', 'duration' => 1]);
        $this->addFile(['episode_id' => $episode2->id], 'videos/ep2.mp4', 'episodio2', 'mp4');

        $empty = Content::create(['genre_id' => $genre->id, 'title' => 'Sin archivo', 'slug' => 'sin-archivo', 'type' => 'movie']);

        $this->items = [
            'movie' => DownloadBasketItem::create(['user_id' => $this->user->id, 'content_id' => $movie->id]),
            'archive' => DownloadBasketItem::create(['user_id' => $this->user->id, 'content_id' => $archive->id]),
            'song' => DownloadBasketItem::create(['user_id' => $this->user->id, 'content_id' => $album->id, 'song_id' => $song->id]),
            'season' => DownloadBasketItem::create(['user_id' => $this->user->id, 'content_id' => $show->id, 'season_id' => $season->id]),
            'episode' => DownloadBasketItem::create(['user_id' => $this->user->id, 'content_id' => $show->id, 'episode_id' => $episode2->id]),
            'empty' => DownloadBasketItem::create(['user_id' => $this->user->id, 'content_id' => $empty->id]),
        ];
    }

    private function addFile(array $owner, string $path, string $body, string $format, string $disk = 'public'): void
    {
        Storage::disk($disk)->put($path, $body);
        MediaFile::create([
            ...$owner,
            'file_path' => $path,
            'file_size' => strlen($body),
            'file_format' => $format,
            'quality' => 'original',
            'status' => 'completed',
        ]);
    }

    private function linkUrl(array $ids): string
    {
        return '/api/users/me/download-basket/download-link?'.http_build_query(['items' => $ids]);
    }

    public function test_guest_cannot_download_a_selection(): void
    {
        $this->getJson($this->linkUrl([$this->items['movie']->id]))->assertUnauthorized();
    }

    public function test_selected_items_download_in_a_single_zip(): void
    {
        Sanctum::actingAs($this->user);
        $ids = collect($this->items)->only(['movie', 'archive', 'song', 'season', 'episode', 'empty'])->pluck('id')->all();

        $response = $this->getJson($this->linkUrl($ids), $this->powHeader($this->user->id))
            ->assertOk()
            ->assertJsonPath('data.items_count', 5)
            ->assertJsonPath('data.archive_passwords.0.password', 'secreto');

        // Una descarga registrada por elemento con archivos (el vacío no cuenta)
        $this->assertDatabaseCount('content_downloads', 5);

        $download = $this->get($response->json('data.url'))->assertOk();
        $this->assertStringContainsString('cesta-de-descargas.zip', $download->headers->get('content-disposition'));

        $zipPath = tempnam(sys_get_temp_dir(), 'basket');
        file_put_contents($zipPath, $download->streamedContent());

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);
        // El episodio suelto ya viene en su temporada: el ZIP no lo repite
        $this->assertSame(5, $zip->numFiles);
        $this->assertSame('pelicula', $zip->getFromName('mi-peli.mp4'));
        $this->assertSame('zipdata', $zip->getFromName('paquete.zip'));
        $this->assertSame('audio', $zip->getFromName('mi-disco/03 - tema-uno.mp3'));
        $this->assertSame('episodio', $zip->getFromName('mi-serie/S01E01 - piloto.mp4'));
        $this->assertSame('episodio2', $zip->getFromName('mi-serie/S01E02 - final.mp4'));
        $zip->close();
        unlink($zipPath);
    }

    public function test_items_from_another_user_are_ignored(): void
    {
        $other = User::factory()->create();
        Sanctum::actingAs($other);

        $this->getJson($this->linkUrl([$this->items['movie']->id]), $this->powHeader($other->id))->assertNotFound();
        $this->assertDatabaseCount('content_downloads', 0);
    }

    public function test_selection_is_required(): void
    {
        Sanctum::actingAs($this->user);

        $this->getJson('/api/users/me/download-basket/download-link', $this->powHeader($this->user->id))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');
    }

    public function test_selection_download_without_valid_signature_is_rejected(): void
    {
        $this->get("/api/download-basket/download?user={$this->user->id}&items={$this->items['movie']->id}")->assertForbidden();
    }
}
