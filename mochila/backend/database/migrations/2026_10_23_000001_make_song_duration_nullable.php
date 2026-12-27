<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SongController::addTrack valida "duration" como opcional y al subir una
 * pista la duración la lee ffprobe (puede fallar), pero la columna era
 * NOT NULL, así que crear la canción sin duración fallaba con error de SQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('songs', function (Blueprint $table) {
            $table->integer('duration')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('songs', function (Blueprint $table) {
            $table->integer('duration')->nullable(false)->change();
        });
    }
};
