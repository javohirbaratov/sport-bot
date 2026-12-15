<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('judges', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->unsignedBigInteger('telegram_id')->nullable()->unique();
            $table->unsignedBigInteger('chat_id')->nullable();
            // Bir martalik ulanish kodi (hash). Hakam botga shu kod bilan kiradi.
            $table->string('invite_code_hash', 64)->nullable()->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();
        });

        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->string('file_id');
            $table->string('file_unique_id');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedInteger('duration')->nullable();
            $table->string('video_path')->nullable();
            // Hakamlar botida keshlangan file_id (boshqa bot uchun file_id boshqacha bo'ladi)
            $table->string('judge_file_id')->nullable();

            $table->string('status', 20)->default('pending'); // pending | scored | returned
            $table->unsignedSmallInteger('scores_count')->default(0);
            $table->decimal('final_score', 6, 2)->nullable();
            $table->timestamp('scored_at')->nullable();
            $table->text('return_reason')->nullable();
            $table->timestamp('returned_at')->nullable();

            // Bitta video bir vaqtda ikki hakamga berilmasligi uchun vaqtinchalik qulf
            $table->foreignId('locked_by_judge_id')->nullable()->constrained('judges')->nullOnDelete();
            $table->timestamp('locked_until')->nullable();
            $table->timestamps();

            $table->unique(['participant_id', 'task_id']);
            $table->index(['status', 'scores_count', 'created_at']);
        });

        Schema::create('scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('judge_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('score');
            $table->timestamps();

            $table->unique(['submission_id', 'judge_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scores');
        Schema::dropIfExists('submissions');
        Schema::dropIfExists('judges');
    }
};
