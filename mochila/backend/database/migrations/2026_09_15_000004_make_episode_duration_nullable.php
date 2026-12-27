<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SeriesController::addEpisode valida "duration" como opcional, pero la
 * columna era NOT NULL sin default, así que crear un episodio sin duración
 * (algo normal antes de subirle el video) fallaba con un error de SQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        // MODIFY COLUMN es sintaxis de MySQL; los tests corren en SQLite
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE episodes MODIFY COLUMN duration INT NULL');
    }

    public function down(): void
    {
        // MODIFY COLUMN es sintaxis de MySQL; los tests corren en SQLite
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE episodes MODIFY COLUMN duration INT NOT NULL');
    }
};
