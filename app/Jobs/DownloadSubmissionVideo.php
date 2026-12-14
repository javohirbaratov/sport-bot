<?php

namespace App\Jobs;

use App\Models\Submission;
use App\Services\SubmissionVideoStore;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DownloadSubmissionVideo implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(public int $submissionId) {}

    public function handle(SubmissionVideoStore $store): void
    {
        $submission = Submission::query()->find($this->submissionId);

        if ($submission !== null) {
            $store->ensureDownloaded($submission);
        }
    }
}
