<?php

namespace App\Jobs;

use App\Models\Participant;
use App\Services\ParticipantPhotoStore;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DownloadParticipantPhoto implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(public int $participantId) {}

    public function handle(ParticipantPhotoStore $store): void
    {
        $participant = Participant::query()->find($this->participantId);

        if ($participant !== null) {
            $store->ensureDownloaded($participant);
        }
    }
}
