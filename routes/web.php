<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ParticipantController;
use App\Http\Controllers\Admin\SportController;
use App\Http\Controllers\Admin\SubmissionController;
use App\Http\Controllers\Admin\TaskController;
use App\Http\Controllers\Telegram\WebhookController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::post('telegram/webhook', WebhookController::class)->name('telegram.webhook');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('sports', SportController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('tasks', TaskController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
    Route::get('submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
    Route::get('submissions/{submission}/video', [SubmissionController::class, 'video'])->name('submissions.video');

    Route::get('participants', [ParticipantController::class, 'index'])->name('participants.index');
    Route::get('participants/{participant}', [ParticipantController::class, 'show'])->name('participants.show');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
