<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('watch_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('content_id')->nullable()->constrained('contents')->onDelete('cascade');
            $table->foreignId('episode_id')->nullable()->constrained('episodes')->onDelete('cascade');
            $table->foreignId('song_id')->nullable()->constrained('songs')->onDelete('cascade');
            $table->integer('last_position')->default(0); // en segundos
            $table->boolean('completed')->default(false);
            $table->integer('duration_watched')->nullable(); // cuánto tiempo vio
            $table->timestamps();

            $table->unique(['user_id', 'content_id', 'episode_id', 'song_id']);
            $table->index('user_id');
            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watch_history');
    }
};