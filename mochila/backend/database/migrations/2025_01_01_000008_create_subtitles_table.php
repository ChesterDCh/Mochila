<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subtitles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->nullable()->constrained('contents')->onDelete('cascade');
            $table->foreignId('episode_id')->nullable()->constrained('episodes')->onDelete('cascade');
            $table->string('language', 10); // es, en, pt, fr, etc.
            $table->string('file_path', 255);
            $table->string('format', 20)->nullable(); // vtt, srt, ass
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index('content_id');
            $table->index('episode_id');
            $table->index('language');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subtitles');
    }
};