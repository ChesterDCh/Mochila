<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            // Subcategoría de la colección: a qué sección del sitio pertenece
            // (Películas, Series, Música). Nulo = colección mixta, se muestra
            // solo en /colecciones.
            $table->enum('content_type', ['movie', 'serie', 'music'])->nullable()->after('slug');

            $table->index('content_type');
        });
    }

    public function down(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            $table->dropIndex(['content_type']);
            $table->dropColumn('content_type');
        });
    }
};
