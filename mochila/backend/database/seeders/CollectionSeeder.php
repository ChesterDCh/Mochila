<?php

namespace Database\Seeders;

use App\Models\Collection;
use App\Models\User;
use Illuminate\Database\Seeder;

class CollectionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $moderator = User::where('role', 'moderator')->first();

        if (!$admin && !$moderator) {
            return;
        }

        $creator = $admin ?? $moderator;

        // image_url/banner_url: placeholders de picsum.photos, en el mismo
        // formato (poster 400x600 / backdrop 1600x900) que usan los mocks del
        // front (frontend/src/mocks/data.js) — sirven hasta que se suban
        // imágenes reales desde el panel de admin.
        $collections = [
            [
                'name' => 'Mi Terruño',
                'slug' => 'mi-terruno',
                'content_types' => null, // mixta: cine y música latinoamericana
                'description' => 'Colección especial con lo mejor del cine y música latinoamericana',
                'position' => 1,
                'image_url' => 'https://picsum.photos/seed/col-mi-terruno/400/600',
                'banner_url' => 'https://picsum.photos/seed/col-mi-terruno-bd/1600/900',
            ],
            [
                'name' => 'Somos el mundo',
                'slug' => 'somos-el-mundo',
                'content_types' => ['movie'],
                'description' => 'Las mejores películas clásicas de todos los tiempos',
                'position' => 2,
                'image_url' => 'https://picsum.photos/seed/col-somos-el-mundo/400/600',
                'banner_url' => 'https://picsum.photos/seed/col-somos-el-mundo-bd/1600/900',
            ],
            [
                'name' => 'Infantiles',
                'slug' => 'infantiles',
                'content_types' => ['movie'],
                'description' => 'Películas para disfrutar en familia',
                'position' => 3,
                'image_url' => 'https://picsum.photos/seed/col-infantiles/400/600',
                'banner_url' => 'https://picsum.photos/seed/col-infantiles-bd/1600/900',
            ],
            [
                'name' => 'Estrenos 2024',
                'slug' => 'estrenos-2024',
                'content_types' => null, // mixta: películas y series
                'description' => 'Lo más nuevo en películas y series',
                'position' => 4,
                'image_url' => 'https://picsum.photos/seed/col-estrenos-2024/400/600',
                'banner_url' => 'https://picsum.photos/seed/col-estrenos-2024-bd/1600/900',
            ],
            [
                'name' => 'Series Binge-Watch',
                'slug' => 'series-binge-watch',
                'content_types' => ['serie'],
                'description' => 'Series adictivas para ver sin parar',
                'position' => 5,
                'image_url' => 'https://picsum.photos/seed/col-series-binge/400/600',
                'banner_url' => 'https://picsum.photos/seed/col-series-binge-bd/1600/900',
            ],
            [
                'name' => 'Documentales Fascinantes',
                'slug' => 'documentales-fascinantes',
                'content_types' => ['movie'],
                'description' => 'Documentales que te abrirán la mente',
                'position' => 6,
                'image_url' => 'https://picsum.photos/seed/col-documentales/400/600',
                'banner_url' => 'https://picsum.photos/seed/col-documentales-bd/1600/900',
            ],
            [
                'name' => 'Música Top',
                'slug' => 'musica-top',
                'content_types' => ['music'],
                'description' => 'Los mejores álbumes y artistas del momento',
                'position' => 7,
                'image_url' => 'https://picsum.photos/seed/col-musica-top/400/600',
                'banner_url' => 'https://picsum.photos/seed/col-musica-top-bd/1600/900',
            ],
        ];

        foreach ($collections as $collection) {
            Collection::updateOrCreate(
                ['slug' => $collection['slug']],
                [
                    'user_id' => $creator->id,
                    'is_active' => true,
                    'views_count' => 0,
                    ...$collection,
                ]
            );
        }
    }
}
