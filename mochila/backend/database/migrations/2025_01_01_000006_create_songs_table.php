<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('songs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->onDelete('cascade'); // Referencia al álbum
            $table->string('title', 255);
            $table->string('artist', 255);
            $table->integer('track_number')->nullable();
            $table->integer('duration'); // en segundos
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();

            $table->index('content_id');
            $table->index('artist');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('songs');
    }
};