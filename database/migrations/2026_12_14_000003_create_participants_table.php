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
            $table->unsignedBigInteger('telegram_id')->unique();
            $table->unsignedBigInteger('chat_id');
            $table->string('username')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('study_place')->nullable();
            $table->foreignId('sport_id')->nullable()->constrained()->nullOnDelete();
            // Botdagi qadam: phone → study_place → sport → task → waiting
            $table->string('step', 20)->default('phone');
            $table->foreignId('current_task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->timestamp('registered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
