<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_students', function (Blueprint $table) {
            // Kolom JSON (bukan LONGTEXT) agar MySQL validasi format otomatis
            $table->json('face_embedding')->nullable()->after('foto_profil')
                  ->comment('Array 512 float InsightFace embedding');

            $table->timestamp('face_enrolled_at')->nullable()->after('face_embedding')
                  ->comment('Waktu enrollment wajah terakhir');

            $table->float('face_quality')->nullable()->after('face_enrolled_at')
                  ->comment('Quality score saat enrollment (0.0–1.0)');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_students', function (Blueprint $table) {
            $table->dropColumn(['face_embedding', 'face_enrolled_at', 'face_quality']);
        });
    }
};
