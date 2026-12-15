<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            // Ochiq ID raqam (#10001). Ro'yxatdan to'liq o'tganda beriladi.
            $table->unsignedInteger('public_id')->nullable()->unique();
            $table->unsignedBigInteger('telegram_id')->unique();
            $table->unsignedBigInteger('chat_id');
            $table->string('username')->nullable();

            // Shaxsiy ma'lumotlar — shifrlangan (Laravel encrypted cast).
            $table->text('last_name')->nullable();
            $table->text('first_name')->nullable();
            $table->text('patronymic')->nullable();
            $table->text('address')->nullable();
            $table->text('phone')->nullable();
            // Shifrlangan maydonlar bo'yicha qidirish uchun HMAC "ko'r indekslar".
            $table->json('search_hashes')->nullable();
            $table->string('phone_hash', 64)->nullable()->index();

            // Statistika va filtr uchun ochiq maydonlar
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->string('school', 50)->nullable()->index();
            $table->unsignedTinyInteger('grade')->nullable()->index();

            // SMS tasdiqlash
            $table->string('sms_code_hash')->nullable();
            $table->timestamp('sms_code_expires_at')->nullable();
            $table->unsignedTinyInteger('sms_code_attempts')->default(0);
            $table->unsignedTinyInteger('sms_sent_count')->default(0);
            $table->timestamp('sms_last_sent_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();

            $table->string('step', 20)->default('full_name');
            $table->unsignedBigInteger('current_task_id')->nullable();
            $table->decimal('total_score', 8, 2)->default(0)->index();
            $table->timestamp('registered_at')->nullable();
            $table->timestamps();

            $table->foreign('current_task_id')->references('id')->on('tasks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
