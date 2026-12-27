<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Versión HLS (varias resoluciones en segmentos) de cada video, generada por
 * el job TranscodeToHls. El MP4 original (file_path) se conserva como
 * respaldo mientras se transcodifica y para las descargas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_files', function (Blueprint $table) {
            $table->string('hls_path', 500)->nullable()->after('file_path'); // .../master.m3u8 en el disco public
            $table->string('hls_status', 20)->nullable()->after('hls_path'); // pending, processing, completed, failed
        });
    }

    public function down(): void
    {
        Schema::table('media_files', function (Blueprint $table) {
            $table->dropColumn(['hls_path', 'hls_status']);
        });
    }
};
