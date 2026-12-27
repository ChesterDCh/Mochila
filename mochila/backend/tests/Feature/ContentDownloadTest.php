<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Content;
use App\Models\ContentDownload;
use App\Models\Genre;
use App\Models\MediaFile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SolvesProofOfWork;
use Tests\TestCase;

class ContentDownloadTest extends TestCase
{
    use RefreshDatabase, SolvesProofOfWork;

    private Content $movie;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::disk('public')->put('videos/content_1/film.mp4', 'video-bytes');

        $genre = Genre::create(['name' => 'Drama', 'slug' => 'drama']);

        $this->movie = Content::create([
            'genre_id' => $genre->id,
            'title' => 'Mi Película',
            'slug' => 'mi-pelicula',
            'type' => 'movie',
            'release_year' => 2024,
        ]);

        MediaFile::create([
            'content_id' => $this->movie->id,
            'file_path' => 'videos/content_1/film.mp4',
            'file_size' => 11,
            'file_format' => 'mp4',
            'quality' => 'original',
            'status' => 'completed',
        ]);
    }

    public function test_guest_cannot_get_a_download_link(): void
    {
        $this->getJson("/api/content/{$this->movie->id}/download")->assertUnauthorized();
        $this->assertDatabaseCount('content_downloads', 0);
    }

    public function test_authenticated_user_downloads_the_movie_and_it_is_recorded(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $url = $this->getJson("/api/content/{$this->movie->id}/download", $this->powHeader($user->id))
            ->assertOk()
            ->json('data.url');

        $this->assertDatabaseHas('content_downloads', [
            'user_id' => $user->id,
            'content_id' => $this->movie->id,
            'file_size' => 11,
        ]);

        $response = $this->get($url)->assertOk();
        $this->assertStringContainsString('mi-pelicula.mp4', $response->headers->get('content-disposition'));
    }

    public function test_download_without_valid_signature_is_rejected(): void
    {
        $mediaFile = $this->movie->mediaFiles()->first();

        $this->get("/api/media-files/{$mediaFile->id}/download")->assertForbidden();
    }

    public function test_admin_sees_downloads_in_stats(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        ContentDownload::create([
            'user_id' => $user->id,
            'content_id' => $this->movie->id,
            'file_size' => 11,
            'downloaded_at' => now(),
        ]);

        $collection = Collection::create(['name' => 'Clásicos', 'slug' => 'clasicos', 'user_id' => $user->id]);
        $collection->contents()->attach($this->movie->id, ['position' => 1]);

        $admin = User::factory()->create();
        $admin->assignRole('administrador');
        Sanctum::actingAs($admin);

        $this->getJson('/api/download-stats')
            ->assertOk()
            ->assertJsonPath('data.summary.downloads', 1)
            ->assertJsonPath('data.summary.unique_users', 1)
            ->assertJsonPath('data.top_content.0.title', 'Mi Película')
            ->assertJsonPath('data.by_genre.0.name', 'Drama')
            ->assertJsonPath('data.by_collection.0.name', 'Clásicos')
            ->assertJsonPath('data.top_users.0.id', $user->id);

        Sanctum::actingAs($user);
        $this->getJson('/api/download-stats')->assertForbidden();
    }

    public function test_content_limit_controls_the_content_ranking_size(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();

        foreach (range(1, 12) as $i) {
            $content = Content::create([
                'genre_id' => $this->movie->genre_id,
                'title' => "Película {$i}",
                'slug' => "pelicula-{$i}",
                'type' => 'movie',
                'release_year' => 2024,
            ]);
            ContentDownload::create([
                'user_id' => $user->id,
                'content_id' => $content->id,
                'file_size' => 100,
                'downloaded_at' => now(),
            ]);
        }

        $admin = User::factory()->create();
        $admin->assignRole('administrador');
        Sanctum::actingAs($admin);

        $this->getJson('/api/download-stats')->assertOk()->assertJsonCount(10, 'data.top_content');

        $this->getJson('/api/download-stats?content_limit=1000')
            ->assertOk()
            ->assertJsonCount(12, 'data.top_content')
            ->assertJsonPath('data.top_content.0.bytes', 100);

        $this->getJson('/api/download-stats?content_limit=5000')->assertUnprocessable();
    }

    public function test_document_downloads_can_be_filtered_and_are_broken_down_by_type(): void
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $document = Content::create([
            'title' => 'Manual',
            'slug' => 'manual',
            'type' => 'document',
            'release_year' => 2024,
        ]);

        foreach ([[$this->movie, 11], [$document, 500], [$document, 500]] as [$content, $size]) {
            ContentDownload::create([
                'user_id' => $user->id,
                'content_id' => $content->id,
                'file_size' => $size,
                'downloaded_at' => now(),
            ]);
        }

        $admin = User::factory()->create();
        $admin->assignRole('administrador');
        Sanctum::actingAs($admin);

        $this->getJson('/api/download-stats')
            ->assertOk()
            ->assertJsonPath('data.summary.downloads', 3)
            ->assertJsonPath('data.by_type.0', ['type' => 'document', 'downloads' => 2, 'bytes' => 1000])
            ->assertJsonPath('data.by_type.1', ['type' => 'movie', 'downloads' => 1, 'bytes' => 11]);

        $this->getJson('/api/download-stats?type=document')
            ->assertOk()
            ->assertJsonPath('data.summary.downloads', 2)
            ->assertJsonPath('data.top_content.0.title', 'Manual');

        $this->getJson('/api/download-stats/downloads?type=document')
            ->assertOk()
            ->assertJsonPath('data.total', 2);
    }
}
