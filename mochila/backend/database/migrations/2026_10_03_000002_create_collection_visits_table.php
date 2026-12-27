<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Una fila por cada visita contada a la página de una colección. El total
 * acumulado sigue en collections.views_count; esta tabla permite ver las
 * visitas en el tiempo y los visitantes únicos en el dashboard del panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained('collections')->onDelete('cascade');
            // Nulo para visitantes sin sesión
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            // Hash del usuario o de la IP (nunca la IP en claro) para contar
            // visitantes únicos y no duplicar recargas seguidas
            $table->string('visitor_hash', 64);
            $table->timestamp('visited_at');

            $table->index(['collection_id', 'visited_at']);
            $table->index(['visitor_hash', 'collection_id', 'visited_at']);
            $table->index('visited_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_visits');
    }
};
