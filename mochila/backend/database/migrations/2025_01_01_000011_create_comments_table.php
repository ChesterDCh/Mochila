<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('content_id')->constrained('contents')->onDelete('cascade');
            $table->foreignId('parent_comment_id')->nullable()->constrained('comments')->onDelete('cascade');
            $table->text('comment_text');
            $table->unsignedBigInteger('likes_count')->default(0);
            // Requiere aprobación de un admin/moderador antes de ser público
            $table->boolean('is_approved')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('content_id');
            $table->index('user_id');
            $table->index('parent_comment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};