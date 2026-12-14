<?php

namespace App\Jobs;

use App\Enums\ParticipantStep;
use App\Models\Participant;
use App\Telegram\BotFlow;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Barcha topshiriqlarni bajarib kutib turgan ishtirokchilarga
 * yangi qo'shilgan topshiriqni yuboradi.
 */
class SendNewTasksToWaitingParticipants implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $sportId) {}

    public function handle(BotFlow $flow): void
    {
        Participant::query()
            ->where('sport_id', $this->sportId)
            ->where('step', ParticipantStep::Waiting)
            ->chunkById(100, function ($participants) use ($flow) {
                foreach ($participants as $participant) {
                    try {
                        $flow->sendNextTask($participant);
                    } catch (Throwable $e) {
                        // Masalan, foydalanuvchi botni bloklagan bo'lsa — qolganlarga yuborishda davom etamiz.
                        Log::warning('Yangi topshiriqni yuborib bo\'lmadi', [
                            'participant_id' => $participant->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                    usleep(50_000); // Telegram limitlari (~30 xabar/soniya)
                }
            });
    }
}
