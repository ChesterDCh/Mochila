<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\MediaFile;
use App\Models\Season;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SolvesProofOfWork;
use Tests\TestCase;
use ZipArchive;

class SeasonDownloadTest extends TestCase
{
    use RefreshDatabase, SolvesProofOfWork;

    private Content $show;

    private Season $season;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $genre = Genre::create(['name' => 'Drama', 'slug' => 'drama']);

        $this->show = Content::create([
            'genre_id' => $genre->id,
            'title' => 'Mi Serie',
            'slug' => 'mi-serie',
            'type' => 'series',
            'release_year' => 2024,
        ]);

        $series = Series::create(['content_id' => $this->show->id, 'total_seasons' => 1, 'total_episodes' => 2]);
        $this->season = Season::create(['series_id' => $series->id, 'season_number' => 1, 'title' => 'Temporada 1']);

        foreach ([1 => 'Piloto', 2 => 'El regreso'] as $number => $title) {
            $episode = Episode::create(['season_id' => $this->season->id, 'episode_number' => $number, 'title' => $title, 'duration' => 1]);
            $path = "videos/episode_{$episode->id}/ep.mp4";
            Storage::disk('public')->put($path, "video-{$number}");

            MediaFile::create([
                'episode_id' => $episode->id,
                'file_path' => $path,
                'file_size' => 7,
                'file_format' => 'mp4',
                'quality' => 'original',
                'status' => 'completed',
            ]);
        }
    }

    public function test_guest_cannot_get_a_season_download_link(): void
    {
        $this->getJson("/api/seasons/{$this->season->id}/download-link")->assertUnauthorized();
        $this->assertDatabaseCount('content_downloads', 0);
    }

    public function test_authenticated_user_downloads_the_season_as_zip_and_it_is_recorded(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $url = $this->getJson("/api/seasons/{$this->season->id}/download-link", $this->powHeader($user->id))
            ->assertOk()
            ->json('data.url');

        $this->assertDatabaseHas('content_downloads', [
            'user_id' => $user->id,
            'content_id' => $this->show->id,
            'file_size' => 14,
        ]);

        $response = $this->get($url)->assertOk();
        $this->assertSame('application/zip', $response->headers->get('content-type'));
        $this->assertStringContainsString('mi-serie-temporada-1.zip', $response->headers->get('content-disposition'));

        $zipPath = tempnam(sys_get_temp_dir(), 'season');
        file_put_contents($zipPath, $response->streamedContent());

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);
        $this->assertSame(2, $zip->numFiles);
        $this->assertSame('video-1', $zip->getFromName('S01E01 - piloto.mp4'));
        $this->assertSame('video-2', $zip->getFromName('S01E02 - el-regreso.mp4'));
        $zip->close();
        unlink($zipPath);
    }

    public function test_season_without_videos_returns_not_found(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $empty = Season::create(['series_id' => $this->season->series_id, 'season_number' => 2, 'title' => 'Temporada 2']);

        $this->getJson("/api/seasons/{$empty->id}/download-link", $this->powHeader($user->id))->assertNotFound();
        $this->assertDatabaseCount('content_downloads', 0);
    }

    public function test_guest_cannot_get_an_episode_download_link(): void
    {
        $episode = $this->season->episodes()->first();

        $this->getJson("/api/episodes/{$episode->id}/download-link")->assertUnauthorized();
    }

    public function test_authenticated_user_downloads_a_single_episode_and_it_is_recorded(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $episode = $this->season->episodes()->where('episode_number', 2)->first();

        $url = $this->getJson("/api/episodes/{$episode->id}/download-link", $this->powHeader($user->id))
            ->assertOk()
            ->assertJsonPath('data.file_size', 7)
            ->json('data.url');

        $this->assertDatabaseHas('content_downloads', [
            'user_id' => $user->id,
            'content_id' => $this->show->id,
            'media_file_id' => $episode->mediaFiles()->first()->id,
        ]);

        $response = $this->get($url)->assertOk();
        $this->assertStringContainsString('mi-serie-s01e02-el-regreso.mp4', $response->headers->get('content-disposition'));
    }

    public function test_episode_download_without_proof_of_work_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $episode = $this->season->episodes()->first();

        $this->getJson("/api/episodes/{$episode->id}/download-link")
            ->assertForbidden()
            ->assertJsonPath('code', 'pow_required');
        $this->assertDatabaseCount('content_downloads', 0);
    }

    public function test_episode_without_video_returns_not_found(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $episode = Episode::create(['season_id' => $this->season->id, 'episode_number' => 3, 'title' => 'Sin video', 'duration' => 1]);

        $this->getJson("/api/episodes/{$episode->id}/download-link", $this->powHeader($user->id))->assertNotFound();
        $this->assertDatabaseCount('content_downloads', 0);
    }

    public function test_season_download_without_valid_signature_is_rejected(): void
    {
        $this->get("/api/seasons/{$this->season->id}/download")->assertForbidden();
    }
}
