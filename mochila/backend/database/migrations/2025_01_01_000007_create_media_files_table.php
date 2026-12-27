<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->nullable()->constrained('contents')->onDelete('cascade');
            $table->foreignId('episode_id')->nullable()->constrained('episodes')->onDelete('cascade');
            $table->foreignId('song_id')->nullable()->constrained('songs')->onDelete('cascade');
            $table->string('file_path', 255);
            $table->unsignedBigInteger('file_size')->nullable(); // en bytes
            $table->string('file_format', 20)->nullable(); // mp4, mkv, mp3, flac
            $table->string('quality', 20)->nullable(); // 480p, 720p, 1080p, 4K
            $table->string('codec', 50)->nullable();
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->integer('duration')->nullable(); // en segundos
            $table->timestamps();

            $table->index('content_id');
            $table->index('episode_id');
            $table->index('song_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
    }
};