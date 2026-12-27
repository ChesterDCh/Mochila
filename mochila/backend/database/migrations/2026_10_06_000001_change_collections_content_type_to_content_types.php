<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Una colección puede pertenecer a varias secciones del sitio a la vez
        // (p. ej. Películas y Series). Nulo o [] = colección mixta, se muestra
        // solo en /colecciones.
        Schema::table('collections', function (Blueprint $table) {
            $table->json('content_types')->nullable()->after('slug');
        });

        DB::table('collections')->whereNotNull('content_type')->orderBy('id')->each(function ($collection) {
            DB::table('collections')
                ->where('id', $collection->id)
                ->update(['content_types' => json_encode([$collection->content_type])]);
        });

        Schema::table('collections', function (Blueprint $table) {
            $table->dropIndex(['content_type']);
            $table->dropColumn('content_type');
        });
    }

    public function down(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            $table->enum('content_type', ['movie', 'serie', 'music'])->nullable()->after('slug');
            $table->index('content_type');
        });

        // Si había varios tipos, se conserva el primero.
        DB::table('collections')->whereNotNull('content_types')->orderBy('id')->each(function ($collection) {
            $types = json_decode($collection->content_types, true) ?: [];
            DB::table('collections')
                ->where('id', $collection->id)
                ->update(['content_type' => $types[0] ?? null]);
        });

        Schema::table('collections', function (Blueprint $table) {
            $table->dropColumn('content_types');
        });
    }
};
