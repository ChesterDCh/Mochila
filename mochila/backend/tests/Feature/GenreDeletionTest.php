<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Genre;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GenreDeletionTest extends TestCase
{
    use RefreshDatabase;

    private Genre $drama;

    private Genre $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->drama = Genre::create(['name' => 'Drama', 'slug' => 'drama']);
        $this->action = Genre::create(['name' => 'Acción', 'slug' => 'accion']);

        // Drama es el género principal; Acción solo secundario (pivote)
        $movie = Content::create([
            'genre_id' => $this->drama->id,
            'title' => 'Mi Película',
            'slug' => 'mi-pelicula',
            'type' => 'movie',
            'is_active' => true,
        ]);
        $movie->genres()->sync([$this->drama->id, $this->action->id]);

        $admin = User::factory()->create();
        $admin->assignRole('administrador');
        Sanctum::actingAs($admin);
    }

    public function test_cannot_delete_primary_genre_with_content(): void
    {
        $this->deleteJson("/api/genres/{$this->drama->id}")->assertStatus(422);

        $this->assertDatabaseHas('genres', ['id' => $this->drama->id]);
    }

    public function test_cannot_delete_secondary_genre_with_content(): void
    {
        $this->deleteJson("/api/genres/{$this->action->id}")->assertStatus(422);

        $this->assertDatabaseHas('genres', ['id' => $this->action->id]);
        $this->assertDatabaseHas('content_genres', ['genre_id' => $this->action->id]);
    }

    public function test_can_delete_genre_without_content(): void
    {
        $empty = Genre::create(['name' => 'Terror', 'slug' => 'terror']);

        $this->deleteJson("/api/genres/{$empty->id}")->assertOk();

        $this->assertDatabaseMissing('genres', ['id' => $empty->id]);
    }

    public function test_contents_count_includes_secondary_genres(): void
    {
        $this->getJson("/api/genres/{$this->action->id}")
            ->assertOk()
            ->assertJsonPath('data.contents_count', 1);
    }
}
