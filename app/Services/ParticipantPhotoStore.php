<?php

namespace App\Services;

use App\Models\Participant;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use SergiX44\Nutgram\Nutgram;

/**
 * O'quvchi rasmini Telegram'dan serverga (storage/app/private/photos) yuklab oladi.
 * Rasm shaxsiy ma'lumot: faqat bosh admin ko'radi, hakamlarga yuborilmaydi.
 */
class ParticipantPhotoStore
{
    public function ensureDownloaded(Participant $p): ?string
    {
        $disk = Storage::disk('local');

        if ($p->photo_path && $disk->exists($p->photo_path)) {
            return $disk->path($p->photo_path);
        }

        if (! $p->photo_file_id) {
            return null;
        }

        /** @var Nutgram $bot */
        $bot = app(Nutgram::class);
        $file = $bot->getFile($p->photo_file_id);

        if ($file === null || $file->file_path === null) {
            throw new RuntimeException('Telegram fayl manzilini qaytarmadi.');
        }

        $extension = strtolower(pathinfo($file->file_path, PATHINFO_EXTENSION) ?: 'jpg');
        $relative = "photos/{$p->id}.{$extension}";
        $disk->makeDirectory('photos');

        if (! $bot->downloadFile($file, $disk->path($relative))) {
            throw new RuntimeException("Rasmni yuklab bo'lmadi.");
        }

        $p->forceFill(['photo_path' => $relative])->saveQuietly();

        return $disk->path($relative);
    }
}
