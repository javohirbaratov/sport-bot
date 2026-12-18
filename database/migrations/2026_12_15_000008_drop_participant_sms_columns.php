<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** SMS tasdiqlash olib tashlandi: telefon raqami bot orqali yuborilishi yetarli. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn(['sms_code_hash', 'sms_code_expires_at', 'sms_code_attempts', 'sms_sent_count', 'sms_last_sent_at']);
        });
    }

    public function down(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->string('sms_code_hash')->nullable();
            $table->timestamp('sms_code_expires_at')->nullable();
            $table->unsignedTinyInteger('sms_code_attempts')->default(0);
            $table->unsignedSmallInteger('sms_sent_count')->default(0);
            $table->timestamp('sms_last_sent_at')->nullable();
        });
    }
};
