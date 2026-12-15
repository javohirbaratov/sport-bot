<?php

namespace App\Services;

use App\Enums\ParticipantStep;
use App\Models\Participant;
use App\Models\Stage;
use App\Models\Task;
use App\Telegram\Participant\Keyboards;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Properties\ParseMode;
use SergiX44\Nutgram\Telegram\Types\Internal\InputFile;
use Throwable;

/**
 * O'quvchiga navbatdagi topshiriqni topib yuboradi (TZ 3.1, 9-bo'lim).
 */
class TaskDelivery
{
    public const MAX_VIDEO_BYTES = 20 * 1024 * 1024;

    public function __construct(private Nutgram $bot) {}

    /**
     * Joriy topshiriqni yuboradi; bo'lmasa keyingisini tayinlaydi.
     *
     * @param  bool  $quietIfNone  Topshiriq bo'lmasa xabar yubormaslik (ommaviy bildirishnomalar uchun)
     * @return bool Topshiriq yuborildimi
     */
    public function deliver(Participant $p, bool $quietIfNone = false): bool
    {
        $task = $p->currentTask;

        // Joriy topshiriq o'chirilgan, nofaol qilingan yoki bosqichi yopilgan bo'lsa — qaytadan tanlaymiz.
        if ($task === null || ! $task->is_active || ! $task->stage?->is_open) {
            $task = $p->nextTask();
            $p->forceFill(['current_task_id' => $task?->id])->save();
        }

        if ($task === null) {
            if (! $quietIfNone) {
                $this->sendNoTaskMessage($p);
            }

            return false;
        }

        $this->sendTask($p, $task);

        return true;
    }

    public function sendTask(Participant $p, Task $task): void
    {
        $stage = $task->stage;
        $number = $stage->tasks()->active()
            ->where(fn ($q) => $q->where('position', '<', $task->position)
                ->orWhere(fn ($q) => $q->where('position', $task->position)->where('id', '<', $task->id)))
            ->count() + 1;
        $total = $stage->tasks()->active()->count();

        $text = '🏆 <b>'.e($stage->label())."</b>\n"
            ."📝 <b>Mashq {$number}/{$total}: ".e($task->title)."</b>\n\n"
            .e($task->description)
            ."\n\n🎥 Mashqni bajarib, videosini shu yerga yuboring."
            ."\n⚠️ Video hajmi <b>20 MB</b> dan oshmasin.";

        $this->sendSampleVideo($task, $p->chat_id);

        $this->bot->sendMessage(
            text: $text,
            chat_id: $p->chat_id,
            parse_mode: ParseMode::HTML,
            reply_markup: Keyboards::mainMenu(),
        );
    }

    private function sendNoTaskMessage(Participant $p): void
    {
        $hasClosedStages = Stage::query()->where('is_open', false)->whereHas('tasks', fn ($q) => $q->active())->exists();

        $text = $hasClosedStages
            ? "✅ Ochiq bosqichlardagi barcha mashqlarni bajardingiz!\n\nKeyingi bosqich ochilishi bilan topshiriqlarni shu yerga yuboramiz."
            : '🎉 Barcha topshiriqlarni bajardingiz! Natijalarni «'.Keyboards::RESULTS."» bo'limida kuzating.";

        $this->bot->sendMessage(text: $text, chat_id: $p->chat_id, reply_markup: Keyboards::mainMenu());
    }

    private function sendSampleVideo(Task $task, int $chatId): void
    {
        if (! $task->sample_file_id && ! $task->sample_video_path) {
            return;
        }

        try {
            if ($task->sample_file_id) {
                $this->bot->sendVideo(video: $task->sample_file_id, chat_id: $chatId, caption: '📹 Namunaviy video');

                return;
            }

            $disk = Storage::disk('public');
            if (! $disk->exists($task->sample_video_path)) {
                return;
            }

            $message = $this->bot->sendVideo(
                video: InputFile::make(fopen($disk->path($task->sample_video_path), 'r'), basename($task->sample_video_path)),
                chat_id: $chatId,
                caption: '📹 Namunaviy video',
            );

            // Keyingi safar faylni qayta yuklamaslik uchun Telegram file_id ni saqlaymiz.
            if ($fileId = $message?->video?->file_id) {
                $task->forceFill(['sample_file_id' => $fileId])->saveQuietly();
            }
        } catch (Throwable $e) {
            Log::warning('Namunaviy video yuborilmadi', ['task_id' => $task->id, 'error' => $e->getMessage()]);
        }
    }

    /** Ro'yxatdan o'tgan va topshirig'i yo'q ishtirokchilarga yangi ochilgan topshiriqlarni yuboradi. */
    public static function shouldNotify(Participant $p): bool
    {
        return $p->isRegistered() && $p->current_task_id === null && ! $p->step->isRegistration() && $p->step !== ParticipantStep::Appeal;
    }
}
