<?php

use App\Services\VideoInspectorService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            // Duración del video (null en los anuncios de imagen)
            $table->unsignedSmallInteger('duration_seconds')->nullable()->after('media_path');
        });

        // Los anuncios de video ya subidos toman la duración de su archivo
        $inspector = app(VideoInspectorService::class);
        $disk = Storage::disk('public');

        DB::table('ads')->where('media_type', 'video')->orderBy('id')->each(function ($ad) use ($inspector, $disk) {
            if ($disk->exists($ad->media_path)) {
                DB::table('ads')->where('id', $ad->id)->update([
                    'duration_seconds' => $inspector->getDuration($disk->path($ad->media_path)),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            $table->dropColumn('duration_seconds');
        });
    }
};
