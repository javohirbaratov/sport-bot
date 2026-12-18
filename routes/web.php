<?php

use App\Http\Controllers\Admin\AppealController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\JudgeController;
use App\Http\Controllers\Admin\MahallaController;
use App\Http\Controllers\Admin\ParticipantController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StageController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\SubmissionController;
use App\Http\Controllers\Admin\TaskController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Telegram\WebhookController;
use App\Http\Middleware\EnsureTwoFactorPassed;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::post('telegram/webhook', WebhookController::class)->name('telegram.webhook');
Route::post('telegram/judge-webhook', [WebhookController::class, 'judge'])->name('telegram.judge-webhook');

// 2FA: sozlash va har bir sessiyada tasdiqlash
Route::middleware('auth')->prefix('two-factor')->name('two-factor.')->group(function () {
    Route::get('setup', [TwoFactorController::class, 'setup'])->name('setup');
    Route::post('setup', [TwoFactorController::class, 'confirm'])->name('confirm');
    Route::get('challenge', [TwoFactorController::class, 'challenge'])->name('challenge');
    Route::post('challenge', [TwoFactorController::class, 'verifyChallenge'])->middleware('throttle:10,1')->name('verify');
});

Route::middleware(['auth', EnsureTwoFactorPassed::class])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('statistics', [StatisticsController::class, 'index'])->name('statistics.index');
    Route::post('statistics/reports', [StatisticsController::class, 'generate'])->name('statistics.generate');
    Route::get('statistics/reports/{report}', [StatisticsController::class, 'download'])->name('statistics.download');
    Route::get('participants', [ParticipantController::class, 'index'])->name('participants.index');
    Route::get('participants/export/excel', [ParticipantController::class, 'exportExcel'])->name('participants.export.excel');
    Route::get('participants/export/pdf', [ParticipantController::class, 'exportPdf'])->name('participants.export.pdf');
    Route::get('participants/{participant}', [ParticipantController::class, 'show'])->name('participants.show');
    Route::get('participants/{participant}/photo', [ParticipantController::class, 'photo'])->name('participants.photo');

    Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
    Route::get('submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
    Route::get('submissions/{submission}/video', [SubmissionController::class, 'video'])->name('submissions.video');
    Route::post('submissions/{submission}/return', [SubmissionController::class, 'returnForReupload'])->name('submissions.return');

    Route::get('stages', [StageController::class, 'index'])->name('stages.index');
    Route::put('stages/{stage}', [StageController::class, 'update'])->name('stages.update');
    Route::post('tasks', [TaskController::class, 'store'])->name('tasks.store');
    // Fayl yuklash uchun POST (+ _method=PUT)
    Route::put('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    Route::get('judges', [JudgeController::class, 'index'])->name('judges.index');
    Route::post('judges/{judge}/approve', [JudgeController::class, 'approve'])->name('judges.approve');
    Route::post('judges/{judge}/reject', [JudgeController::class, 'reject'])->name('judges.reject');
    Route::put('judges/{judge}', [JudgeController::class, 'update'])->name('judges.update');
    Route::delete('judges/{judge}', [JudgeController::class, 'destroy'])->name('judges.destroy');

    Route::get('appeals', [AppealController::class, 'index'])->name('appeals.index');
    Route::post('appeals/{appeal}/answer', [AppealController::class, 'answer'])->name('appeals.answer');
    Route::post('appeals/{appeal}/close', [AppealController::class, 'close'])->name('appeals.close');

    Route::resource('regions', RegionController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('mahallas/import', [MahallaController::class, 'import'])->name('mahallas.import');
    Route::resource('mahallas', MahallaController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('platform-settings', [SettingsController::class, 'edit'])->name('platform-settings.edit');
    Route::put('platform-settings', [SettingsController::class, 'update'])->name('platform-settings.update');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
