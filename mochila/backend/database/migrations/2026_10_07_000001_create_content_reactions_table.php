<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Me gusta" / "No me gusta" (como en YouTube): una reacción por usuario y
        // video. En películas/canciones el video es el contenido (episode_id null);
        // en series, cada episodio tiene la suya.
        Schema::create('content_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('content_id')->constrained('contents')->onDelete('cascade');
            $table->foreignId('episode_id')->nullable()->constrained('episodes')->onDelete('cascade');
            // Un índice único no trata NULL como valor repetido: esta copia de
            // episode_id (0 = sin episodio, la rellena el modelo) hace que la
            // unicidad también aplique. No es columna generada porque MySQL no
            // la admite sobre una FK con ON DELETE CASCADE.
            $table->unsignedBigInteger('episode_key')->default(0);
            $table->enum('type', ['like', 'dislike']);
            $table->timestamps();

            $table->unique(['user_id', 'content_id', 'episode_key']);
            $table->index(['content_id', 'episode_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_reactions');
    }
};
