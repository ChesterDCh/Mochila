<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\DownloadBasketItem;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\Season;
use App\Models\Series;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DownloadBasketTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Content $movie;

    private Content $album;

    private Song $song;

    private Content $show;

    private Season $season;

    protected function setUp(): void
    {
        parent::setUp();

        $genre = Genre::create(['name' => 'Varios', 'slug' => 'varios']);
        $this->user = User::factory()->create();

        $this->movie = Content::create(['genre_id' => $genre->id, 'title' => 'Peli', 'slug' => 'peli', 'type' => 'movie']);
        $this->album = Content::create(['genre_id' => $genre->id, 'title' => 'Disco', 'slug' => 'disco', 'type' => 'album']);
        $this->song = Song::create(['content_id' => $this->album->id, 'title' => 'Tema', 'artist' => 'Banda', 'track_number' => 1]);

        $this->show = Content::create(['genre_id' => $genre->id, 'title' => 'Serie', 'slug' => 'serie', 'type' => 'series']);
        $series = Series::create(['content_id' => $this->show->id, 'total_seasons' => 1, 'total_episodes' => 0]);
        $this->season = Season::create(['series_id' => $series->id, 'season_number' => 1, 'title' => 'Temporada 1']);
    }

    public function test_guest_cannot_use_the_basket(): void
    {
        $this->getJson('/api/users/me/download-basket')->assertUnauthorized();
        $this->postJson('/api/users/me/download-basket', ['content_id' => $this->movie->id])->assertUnauthorized();
    }

    public function test_user_adds_content_album_song_and_season_with_their_download_endpoints(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson('/api/users/me/download-basket', ['content_id' => $this->movie->id])
            ->assertCreated()
            ->assertJsonPath('data.kind', 'content')
            ->assertJsonPath('data.download_path', "/content/{$this->movie->id}/download");

        $this->postJson('/api/users/me/download-basket', ['content_id' => $this->album->id])
            ->assertCreated()
            ->assertJsonPath('data.kind', 'album')
            ->assertJsonPath('data.download_path', "/albums/{$this->album->id}/download-link");

        $this->postJson('/api/users/me/download-basket', ['song_id' => $this->song->id])
            ->assertCreated()
            ->assertJsonPath('data.kind', 'song')
            ->assertJsonPath('data.content_id', $this->album->id)
            ->assertJsonPath('data.download_path', "/tracks/{$this->song->id}/download-link");

        $this->postJson('/api/users/me/download-basket', ['season_id' => $this->season->id])
            ->assertCreated()
            ->assertJsonPath('data.kind', 'season')
            ->assertJsonPath('data.content_id', $this->show->id)
            ->assertJsonPath('data.download_path', "/seasons/{$this->season->id}/download-link");

        $episode = Episode::create(['season_id' => $this->season->id, 'episode_number' => 1, 'title' => 'Piloto', 'duration' => 1]);
        $this->postJson('/api/users/me/download-basket', ['episode_id' => $episode->id])
            ->assertCreated()
            ->assertJsonPath('data.kind', 'episode')
            ->assertJsonPath('data.content_id', $this->show->id)
            ->assertJsonPath('data.episode.season.season_number', 1)
            ->assertJsonPath('data.download_path', "/episodes/{$episode->id}/download-link");

        $this->getJson('/api/users/me/download-basket')->assertOk()->assertJsonCount(5, 'data');
    }

    public function test_adding_the_same_item_twice_does_not_duplicate_it(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson('/api/users/me/download-basket', ['song_id' => $this->song->id])->assertCreated();
        $this->postJson('/api/users/me/download-basket', ['song_id' => $this->song->id])->assertOk();

        $this->assertDatabaseCount('download_basket_items', 1);
    }

    public function test_a_whole_series_must_be_added_by_season(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson('/api/users/me/download-basket', ['content_id' => $this->show->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('content_id');
        $this->postJson('/api/users/me/download-basket', [])->assertUnprocessable();
    }

    public function test_user_only_sees_and_removes_their_own_items(): void
    {
        $other = User::factory()->create();
        $foreign = DownloadBasketItem::create(['user_id' => $other->id, 'content_id' => $this->movie->id]);
        $mine = DownloadBasketItem::create(['user_id' => $this->user->id, 'content_id' => $this->movie->id]);

        Sanctum::actingAs($this->user);

        $this->getJson('/api/users/me/download-basket')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id);

        $this->deleteJson("/api/users/me/download-basket/{$foreign->id}")->assertNotFound();
        $this->deleteJson("/api/users/me/download-basket/{$mine->id}")->assertOk();

        $this->assertDatabaseMissing('download_basket_items', ['id' => $mine->id]);
        $this->assertDatabaseHas('download_basket_items', ['id' => $foreign->id]);
    }
}
