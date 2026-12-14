<?php

namespace App\Services;

use App\Models\Submission;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use SergiX44\Nutgram\Nutgram;

/**
 * Telegram'dagi videoni serverga (storage/app/private/submissions) yuklab oladi,
 * shunda admin panelda video tez va Telegram'ga bog'liq bo'lmagan holda ochiladi.
 */
class SubmissionVideoStore
{
    /**
     * Nutgram shu yerda (lazy) olinadi: token noto'g'ri bo'lsa xato chaqiruvchining
     * try/catch blokiga tushsin, controller yaratilayotganda emas.
     */
    private function bot(): Nutgram
    {
        return app(Nutgram::class);
    }

    public function ensureDownloaded(Submission $submission): string
    {
        $disk = Storage::disk('local');

        if ($submission->video_path && $disk->exists($submission->video_path)) {
            return $disk->path($submission->video_path);
        }

        $file = $this->bot()->getFile($submission->file_id);

        if ($file === null || $file->file_path === null) {
            throw new RuntimeException('Telegram fayl manzilini qaytarmadi.');
        }

        $extension = pathinfo($file->file_path, PATHINFO_EXTENSION) ?: 'mp4';
        $relative = "submissions/{$submission->participant_id}/{$submission->id}.{$extension}";
        $disk->makeDirectory(dirname($relative));

        if (! $this->bot()->downloadFile($file, $disk->path($relative))) {
            throw new RuntimeException('Videoni yuklab bo\'lmadi.');
        }

        $submission->forceFill(['video_path' => $relative])->save();

        return $disk->path($relative);
    }
}
