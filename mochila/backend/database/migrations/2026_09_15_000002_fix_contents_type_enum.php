<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * El enum original ('movie', 'series', 'album') nunca coincidió con los
 * valores que usa la aplicación ('movie', 'serie', 'album', 'music'), lo que
 * hacía fallar con un error de SQL (truncamiento) cualquier intento de crear
 * una serie o un contenido musical.
 */
return new class extends Migration
{
    public function up(): void
    {
        // MODIFY COLUMN ... ENUM es sintaxis de MySQL; los tests corren en SQLite
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE contents MODIFY COLUMN type ENUM('movie', 'serie', 'album', 'music') NOT NULL");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE contents MODIFY COLUMN type ENUM('movie', 'series', 'album') NOT NULL");
    }
};
