<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Una fila por cada reproducción iniciada por un usuario. A diferencia de
 * watch_history (una sola fila por usuario/contenido con la última posición),
 * aquí se conserva cada sesión para poder contar reproducciones en el tiempo
 * y alimentar las estadísticas del panel de administración.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('playback_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('content_id')->constrained('contents')->onDelete('cascade');
            $table->foreignId('episode_id')->nullable()->constrained('episodes')->onDelete('cascade');
            $table->foreignId('song_id')->nullable()->constrained('songs')->onDelete('cascade');
            $table->unsignedInteger('seconds_watched')->default(0); // tiempo real reproducido
            $table->unsignedInteger('last_position')->default(0); // en segundos
            $table->boolean('completed')->default(false);
            $table->timestamp('started_at');
            $table->timestamps();

            $table->index('started_at');
            $table->index(['content_id', 'started_at']);
            $table->index(['user_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('playback_sessions');
    }
};
