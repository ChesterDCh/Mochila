<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\MediaFile;
use App\Models\Series;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentFileCleanupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function putVideo(MediaFile $mediaFile): void
    {
        $disk = Storage::disk('public');
        $disk->put($mediaFile->file_path, 'mp4');
        $disk->put($mediaFile->hlsDirectory().'/master.m3u8', '#EXTM3U');
    }

    public function test_deleting_movie_removes_its_files_but_keeps_the_row(): void
    {
        $disk = Storage::disk('public');
        $disk->put('posters/p.png', 'png');
        $disk->put('backdrops/b.png', 'png');
        $disk->put('posters/otro.png', 'png');

        $movie = Content::create([
            'title' => 'Película',
            'slug' => 'pelicula',
            'type' => 'movie',
            'poster_url' => $disk->url('posters/p.png'),
            'backdrop_url' => $disk->url('backdrops/b.png'),
        ]);
        $mediaFile = $movie->mediaFiles()->create(['file_path' => "videos/content_{$movie->id}/v.mp4"]);
        $this->putVideo($mediaFile);
        $movie->subtitles()->create(['language' => 'es', 'format' => 'vtt', 'file_path' => "subtitles/content_{$movie->id}/s.vtt"]);
        $disk->put("subtitles/content_{$movie->id}/s.vtt", 'WEBVTT');
        $disk->put("thumbnails/content_{$movie->id}/t.jpg", 'jpg');

        $movie->delete();

        $this->assertSoftDeleted($movie);
        $this->assertSame([], $disk->allFiles('videos'));
        $this->assertSame([], $disk->allFiles('subtitles'));
        $this->assertSame([], $disk->allFiles('thumbnails'));
        $this->assertSame([], $disk->allFiles('backdrops'));
        $this->assertSame(['posters/otro.png'], $disk->allFiles('posters'));
    }

    public function test_deleting_series_season_or_episode_removes_episode_files(): void
    {
        $disk = Storage::disk('public');
        $show = Content::create(['title' => 'Serie', 'slug' => 'serie', 'type' => 'series']);
        $season = Series::create(['content_id' => $show->id])->seasons()->create(['season_number' => 1]);

        $episodes = collect([1, 2, 3])->map(function (int $number) use ($season, $disk) {
            $episode = $season->episodes()->create(['episode_number' => $number, 'title' => "E{$number}", 'duration' => 20]);
            $disk->put("thumbnails/episode_{$episode->id}/t.jpg", 'jpg');
            $episode->update(['thumbnail_url' => $disk->url("thumbnails/episode_{$episode->id}/t.jpg")]);
            $this->putVideo($episode->mediaFiles()->create(['file_path' => "videos/episode_{$episode->id}/v.mp4"]));

            return $episode;
        });

        $episodes[0]->delete();
        $this->assertFalse($disk->exists("videos/episode_{$episodes[0]->id}/v.mp4"));
        $this->assertFalse($disk->exists("thumbnails/episode_{$episodes[0]->id}/t.jpg"));
        $this->assertTrue($disk->exists("videos/episode_{$episodes[1]->id}/v.mp4"));

        $show->delete();
        $this->assertSame([], $disk->allFiles('videos'));
        $this->assertSame([], $disk->allFiles('thumbnails'));
    }

    public function test_deleting_season_removes_its_episodes_and_files(): void
    {
        $disk = Storage::disk('public');
        $show = Content::create(['title' => 'Serie', 'slug' => 'serie', 'type' => 'series']);
        $season = Series::create(['content_id' => $show->id])->seasons()->create(['season_number' => 1]);
        $episode = $season->episodes()->create(['episode_number' => 1, 'title' => 'E1', 'duration' => 20]);
        $this->putVideo($episode->mediaFiles()->create(['file_path' => "videos/episode_{$episode->id}/v.mp4"]));

        $season->delete();

        $this->assertModelMissing($episode);
        $this->assertSame([], $disk->allFiles('videos'));
    }
}
