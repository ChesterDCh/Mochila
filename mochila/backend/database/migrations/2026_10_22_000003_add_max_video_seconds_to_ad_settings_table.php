<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ad_settings', function (Blueprint $table) {
            // Duración máxima permitida al subir un anuncio de video
            $table->unsignedSmallInteger('max_video_seconds')->default(180)->after('default_skip_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('ad_settings', function (Blueprint $table) {
            $table->dropColumn('max_video_seconds');
        });
    }
};
