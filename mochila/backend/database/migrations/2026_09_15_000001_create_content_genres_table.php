<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_genres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->onDelete('cascade');
            $table->foreignId('genre_id')->constrained('genres')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['content_id', 'genre_id']);
        });

        // Backfill: cada contenido existente conserva su género único como parte de sus géneros.
        $now = now();
        $rows = DB::table('contents')
            ->whereNotNull('genre_id')
            ->select('id as content_id', 'genre_id')
            ->get()
            ->map(fn ($row) => [
                'content_id' => $row->content_id,
                'genre_id' => $row->genre_id,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        if ($rows) {
            DB::table('content_genres')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('content_genres');
    }
};
