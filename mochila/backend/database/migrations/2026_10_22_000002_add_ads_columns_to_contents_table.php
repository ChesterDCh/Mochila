<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contents', function (Blueprint $table) {
            // null = hereda el ajuste global, false = sin anuncios en este video
            $table->boolean('ads_enabled')->nullable()->after('is_active');
            // Anuncio fijo para este video; null = rota entre los anuncios activos
            $table->foreignId('ad_id')->nullable()->after('ads_enabled')->constrained('ads')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('contents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ad_id');
            $table->dropColumn('ads_enabled');
        });
    }
};
