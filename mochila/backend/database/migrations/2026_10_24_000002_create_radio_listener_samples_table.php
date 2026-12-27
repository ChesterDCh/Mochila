<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto por minuto de los oyentes de la radio (`radio:sample`, programado).
 * Icecast solo da el número en vivo, así que el histórico del dashboard sale
 * de aquí. Cuenta a todos los oyentes (invitados y app móvil incluidos).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radio_listener_samples', function (Blueprint $table) {
            $table->id();
            $table->timestamp('sampled_at');
            $table->unsignedInteger('listeners');
            $table->foreignId('radio_track_id')->nullable()->constrained('radio_tracks')->nullOnDelete();
            // Lo que anunciaba Icecast: sobrevive aunque se borre la pista
            $table->string('title')->nullable();

            $table->index('sampled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radio_listener_samples');
    }
};
