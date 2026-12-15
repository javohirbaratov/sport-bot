<?php

namespace App\Services;

use App\Models\Appeal;
use App\Models\Submission;
use App\Telegram\Participant\Keyboards;
use Illuminate\Support\Facades\Log;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Properties\ParseMode;
use Throwable;

/**
 * O'quvchilar botiga bildirishnomalar: ball, qayta yuklash so'rovi, apellyatsiya javobi.
 * Xatolik (masalan, foydalanuvchi botni bloklagan) asosiy jarayonni to'xtatmaydi.
 */
class ParticipantNotifier
{
    public function __construct(private Nutgram $bot, private TaskDelivery $tasks) {}

    public function scored(Submission $s): void
    {
        $s->loadMissing('participant', 'task.stage');
        $score = rtrim(rtrim(number_format((float) $s->final_score, 2, '.', ''), '0'), '.');

        $this->send($s->participant->chat_id,
            "🏅 <b>Videongiz baholandi!</b>\n\n"
            .e($s->task->stage->label())."\n📝 ".e($s->task->title)."\n\n"
            ."Ball: <b>{$score}</b>\n"
            .'Jami ballingiz: <b>'.rtrim(rtrim(number_format((float) $s->participant->total_score, 2, '.', ''), '0'), '.').'</b>'
        );
    }

    public function returned(Submission $s): void
    {
        $s->loadMissing('participant', 'task.stage');

        $s->participant->forceFill(['current_task_id' => null])->save();

        $sent = $this->send($s->participant->chat_id,
            "🔁 <b>Videoni qayta yuklash so'raldi</b>\n\n📝 ".e($s->task->title)
            ."\n\nSabab: ".e((string) $s->return_reason)
            ."\n\nIltimos, mashqni qayta bajarib, yangi video yuboring."
        );

        if ($sent) {
            $this->safely(fn () => $this->tasks->deliver($s->participant->fresh(), quietIfNone: true));
        }
    }

    public function appealAnswered(Appeal $a): void
    {
        $a->loadMissing('participant');

        $this->send($a->participant->chat_id,
            "📨 <b>Murojaatingiz №{$a->id} bo'yicha javob</b>\n\n".e((string) $a->answer)
        );
    }

    private function send(int $chatId, string $html): bool
    {
        return $this->safely(fn () => $this->bot->sendMessage(
            text: $html,
            chat_id: $chatId,
            parse_mode: ParseMode::HTML,
            reply_markup: Keyboards::mainMenu(),
        ));
    }

    private function safely(callable $fn): bool
    {
        try {
            $fn();

            return true;
        } catch (Throwable $e) {
            Log::warning('O\'quvchiga bildirishnoma yuborilmadi', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
