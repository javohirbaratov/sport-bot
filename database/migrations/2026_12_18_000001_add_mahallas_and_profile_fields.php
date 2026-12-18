<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Qo'shimcha takliflar (2026-12-18): jins, mahalla ro'yxati, futbol to'garagi,
 * nogironlik, rasm, yosh guruhi va kunlik statistika hisobotlari.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahallas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['region_id', 'name']);
        });

        Schema::table('participants', function (Blueprint $table) {
            $table->string('gender', 10)->nullable()->index()->after('birth_year');
            $table->foreignId('mahalla_id')->nullable()->after('region_id')->constrained()->nullOnDelete();
            // Statistika uchun mahalla nomi (ro'yxatda bo'lmasa — o'quvchi yozgani)
            $table->string('mahalla_name', 150)->nullable()->after('mahalla_id');
            // 1: 1–2-sinf, 2: 3–4, 3: 5–6, 4: 7–9 (sinfdan avtomatik)
            $table->unsignedTinyInteger('age_group')->nullable()->index()->after('grade');
            $table->boolean('attends_football_club')->nullable()->after('age_group');
            $table->string('football_club', 150)->nullable()->after('attends_football_club');
            $table->boolean('has_disability')->nullable()->after('football_club');
            $table->text('disability_type')->nullable()->after('has_disability'); // shifrlangan
            $table->string('photo_file_id')->nullable()->after('disability_type');
            $table->string('photo_path')->nullable()->after('photo_file_id');
        });

        Schema::create('daily_reports', function (Blueprint $table) {
            $table->id();
            $table->date('report_date')->unique();
            $table->string('file_path');
            $table->json('totals');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_reports');

        Schema::table('participants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mahalla_id');
            $table->dropIndex(['gender']);
            $table->dropIndex(['age_group']);
            $table->dropColumn([
                'gender', 'mahalla_name', 'age_group', 'attends_football_club', 'football_club',
                'has_disability', 'disability_type', 'photo_file_id', 'photo_path',
            ]);
        });

        Schema::dropIfExists('mahallas');
    }
};
