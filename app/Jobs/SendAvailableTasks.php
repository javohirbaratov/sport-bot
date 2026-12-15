<?php

namespace App\Jobs;

use App\Models\Participant;
use App\Services\TaskDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Yangi bosqich ochilganda yoki topshiriq qo'shilganda — barcha topshiriqlarni
 * bajarib kutib turgan ishtirokchilarga navbatdagi topshiriqni yuboradi.
 */
class SendAvailableTasks implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public function handle(TaskDelivery $delivery): void
    {
        Participant::query()
            ->whereNotNull('registered_at')
            ->whereNull('current_task_id')
            ->chunkById(100, function ($participants) use ($delivery) {
                foreach ($participants as $participant) {
                    try {
                        if ($participant->nextTask() !== null) {
                            $delivery->deliver($participant, quietIfNone: true);
                            usleep(50_000); // Telegram limitlari (~30 xabar/soniya)
                        }
                    } catch (Throwable $e) {
                        Log::warning('Topshiriq yuborilmadi', ['participant_id' => $participant->id, 'error' => $e->getMessage()]);
                    }
                }
            });
    }
}
