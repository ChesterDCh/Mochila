<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Anuncios pre-roll (como en YouTube): se muestran antes de que arranque
        // el video. Pueden ser un video o una imagen con duración fija.
        Schema::create('ads', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('media_type', ['video', 'image']);
            $table->string('media_path');
            $table->string('target_url', 2048)->nullable();
            $table->string('cta_label', 60)->nullable();
            // null = usa el valor global de ad_settings; 0 = no se puede saltar
            $table->unsignedSmallInteger('skip_after_seconds')->nullable();
            // Tiempo en pantalla de los anuncios de imagen
            $table->unsignedSmallInteger('display_seconds')->default(8);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('impressions_count')->default(0);
            $table->unsignedBigInteger('clicks_count')->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ad_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->unsignedSmallInteger('default_skip_seconds')->default(5);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_settings');
        Schema::dropIfExists('ads');
    }
};
