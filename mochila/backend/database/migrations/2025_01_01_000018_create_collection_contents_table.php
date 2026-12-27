<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collection_contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained('collections')->onDelete('cascade');
            $table->foreignId('content_id')->constrained('contents')->onDelete('cascade');
            $table->integer('position')->nullable();
            $table->timestamps();

            $table->unique(['collection_id', 'content_id']);
            $table->index('collection_id');
            $table->index('content_id');
            $table->index('position');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_contents');
    }
};