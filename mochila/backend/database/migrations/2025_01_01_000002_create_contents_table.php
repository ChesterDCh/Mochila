<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->enum('type', ['movie', 'series', 'album']); // Película, Serie, Álbum
            $table->text('description')->nullable();
            $table->string('poster_url', 255)->nullable();
            $table->string('backdrop_url', 255)->nullable();
            $table->foreignId('genre_id')->nullable()->constrained('genres')->onDelete('set null');
            $table->integer('release_year')->nullable();
            $table->integer('duration')->nullable(); // en minutos (para películas)
            $table->decimal('rating', 3, 1)->default(0); // 0-10
            $table->unsignedBigInteger('views_count')->default(0);
            $table->unsignedBigInteger('user_id')->nullable(); // Creador del contenido
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('type');
            $table->index('genre_id');
            $table->index('slug');
            $table->index('user_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contents');
    }
};