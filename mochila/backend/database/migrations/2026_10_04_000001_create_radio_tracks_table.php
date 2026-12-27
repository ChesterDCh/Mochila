<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Biblioteca de la radio en vivo: pistas .ogg (en el disco "radio") que
 * ices2 emite en el orden de `position`, solo si `is_active`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radio_tracks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('artist')->nullable();
            $table->string('filename')->unique();
            $table->string('original_name')->nullable();
            $table->unsignedInteger('duration')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'position']);
        });

        // Estado de la emisora (fila única)
        Schema::create('radio_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('on_air')->default(true);
            $table->boolean('shuffle')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radio_settings');
        Schema::dropIfExists('radio_tracks');
    }
};
