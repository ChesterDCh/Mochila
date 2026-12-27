<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Documentos (PDF, Word…) y compactados (ZIP/RAR/7z ya protegidos con
 * contraseña) se guardan como un contents más. Los compactados guardan la
 * contraseña para mostrarla al usuario, y media_files indica en qué disco
 * está el archivo: los documentos van al disco privado "local".
 */
return new class extends Migration
{
    private const TYPES = ['movie', 'serie', 'album', 'music', 'document', 'archive'];

    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE contents MODIFY COLUMN type ENUM('".implode("', '", self::TYPES)."') NOT NULL");
        } else {
            // En SQLite (tests) el enum es un CHECK; change() reconstruye la tabla.
            // Se conserva "series" (valor del enum original) porque los tests lo usan.
            Schema::table('contents', fn (Blueprint $table) => $table->enum('type', [...self::TYPES, 'series'])->change());
        }

        Schema::table('contents', function (Blueprint $table) {
            $table->string('archive_password')->nullable()->after('ad_id');
        });

        Schema::table('media_files', function (Blueprint $table) {
            $table->string('disk', 20)->default('public')->after('song_id');
        });
    }

    public function down(): void
    {
        Schema::table('media_files', fn (Blueprint $table) => $table->dropColumn('disk'));
        Schema::table('contents', fn (Blueprint $table) => $table->dropColumn('archive_password'));

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE contents MODIFY COLUMN type ENUM('movie', 'serie', 'album', 'music') NOT NULL");
        }
    }
};
