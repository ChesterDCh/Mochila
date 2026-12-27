<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Una fila por cada descarga de un contenido (se registra al generar el
 * enlace firmado, que es cuando sabemos qué usuario la pide). Alimenta la
 * sección de descargas del dashboard del panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('content_id')->constrained('contents')->onDelete('cascade');
            $table->foreignId('media_file_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamp('downloaded_at');

            $table->index(['content_id', 'downloaded_at']);
            $table->index(['user_id', 'downloaded_at']);
            $table->index('downloaded_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_downloads');
    }
};
