<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('season_id')->constrained('seasons')->onDelete('cascade');
            $table->integer('episode_number');
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('thumbnail_url', 255)->nullable();
            $table->integer('duration'); // en minutos
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();

            $table->unique(['season_id', 'episode_number']);
            $table->index('season_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('episodes');
    }
};