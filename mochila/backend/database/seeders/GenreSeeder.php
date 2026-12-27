<?php

namespace Database\Seeders;

use App\Models\Genre;
use Illuminate\Database\Seeder;

class GenreSeeder extends Seeder
{
    public function run(): void
    {
        $genres = [
            ['name' => 'Acción', 'slug' => 'accion', 'description' => 'Películas de acción y aventura', 'icon_url' => '🎬'],
            ['name' => 'Comedia', 'slug' => 'comedia', 'description' => 'Películas cómicas', 'icon_url' => '😂'],
            ['name' => 'Drama', 'slug' => 'drama', 'description' => 'Películas dramáticas', 'icon_url' => '😢'],
            ['name' => 'Terror', 'slug' => 'terror', 'description' => 'Películas de terror', 'icon_url' => '😱'],
            ['name' => 'Ciencia Ficción', 'slug' => 'ciencia-ficcion', 'description' => 'Películas de ciencia ficción', 'icon_url' => '🚀'],
            ['name' => 'Fantasía', 'slug' => 'fantasia', 'description' => 'Películas de fantasía', 'icon_url' => '✨'],
            ['name' => 'Thriller', 'slug' => 'thriller', 'description' => 'Películas de suspenso', 'icon_url' => '🔪'],
            ['name' => 'Animación', 'slug' => 'animacion', 'description' => 'Películas animadas', 'icon_url' => '🎨'],
            ['name' => 'Documental', 'slug' => 'documental', 'description' => 'Documentales', 'icon_url' => '📺'],
            ['name' => 'Música', 'slug' => 'musica', 'description' => 'Álbumes musicales', 'icon_url' => '🎵'],
            ['name' => 'Rock', 'slug' => 'rock', 'description' => 'Música Rock', 'icon_url' => '🎸'],
            ['name' => 'Pop', 'slug' => 'pop', 'description' => 'Música Pop', 'icon_url' => '🎤'],
            ['name' => 'Hip-Hop', 'slug' => 'hip-hop', 'description' => 'Música Hip-Hop', 'icon_url' => '🎧'],
            ['name' => 'Reggaeton', 'slug' => 'reggaeton', 'description' => 'Música Reggaeton', 'icon_url' => '🥁'],
        ];

        foreach ($genres as $genre) {
            Genre::updateOrCreate(['slug' => $genre['slug']], $genre);
        }
    }
}