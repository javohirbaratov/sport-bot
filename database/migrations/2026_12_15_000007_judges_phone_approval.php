<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hakam endi botga o'zi kiradi: telefon raqamini yuboradi, admin tasdiqlaydi.
 * Bir martalik ulanish kodlari olib tashlanadi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('judges', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->after('chat_id');
            $table->string('username', 64)->nullable()->after('phone');
            $table->timestamp('approved_at')->nullable()->after('is_active');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
        });

        // Kod bilan allaqachon ulangan hakamlar tasdiqlangan hisoblanadi.
        DB::table('judges')->whereNotNull('telegram_id')->update(['approved_at' => DB::raw('coalesce(joined_at, created_at)')]);

        Schema::table('judges', function (Blueprint $table) {
            $table->dropUnique(['invite_code_hash']);
            $table->dropColumn('invite_code_hash');
        });
    }

    public function down(): void
    {
        Schema::table('judges', function (Blueprint $table) {
            $table->string('invite_code_hash', 64)->nullable()->unique();
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['phone', 'username', 'approved_at']);
        });
    }
};
