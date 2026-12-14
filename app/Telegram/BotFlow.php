<?php

namespace App\Telegram;

use App\Enums\ParticipantStep;
use App\Jobs\DownloadSubmissionVideo;
use App\Models\Participant;
use App\Models\Sport;
use App\Models\Submission;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Properties\ParseMode;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardMarkup;
use SergiX44\Nutgram\Telegram\Types\Keyboard\KeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardMarkup;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardRemove;
use SergiX44\Nutgram\Telegram\Types\Message\Message;

/**
 * Botning butun ssenariysi: kontakt → o'qish joyi → sport turi → topshiriqlar.
 * Qadam bazada (participants.step) saqlanadi, shuning uchun bot qayta ishga
 * tushsa ham foydalanuvchi o'z joyidan davom etadi.
 */
class BotFlow
{
    /** Bot API orqali yuklab olinadigan fayl chegarasi (getFile). */
    public const MAX_VIDEO_BYTES = 20 * 1024 * 1024;

    public function __construct(private Nutgram $bot) {}

    public function handleMessage(): void
    {
        $message = $this->bot->message();
        $participant = $this->participant();

        if ($message === null || $participant === null) {
            return;
        }

        if ($this->isStartCommand($message)) {
            $this->start($participant);

            return;
        }

        match ($participant->step) {
            ParticipantStep::Phone => $this->receivePhone($participant, $message),
            ParticipantStep::StudyPlace => $this->receiveStudyPlace($participant, $message),
            ParticipantStep::Sport => $this->askSport($participant),
            ParticipantStep::Task => $this->receiveVideo($participant, $message),
            ParticipantStep::Waiting => $this->say($participant, "⏳ Hozircha yangi topshiriq yo'q. Yangi topshiriq qo'shilishi bilan shu yerga yuboramiz."),
        };
    }

    public function handleSportChoice(Nutgram $bot, string $sportId): void
    {
        $participant = $this->participant();
        $bot->answerCallbackQuery();

        if ($participant === null || $participant->step !== ParticipantStep::Sport) {
            return;
        }

        $sport = Sport::query()->active()->find((int) $sportId);

        if ($sport === null) {
            $this->say($participant, "Bu sport turi mavjud emas. Ro'yxatdan qaytadan tanlang.");
            $this->askSport($participant);

            return;
        }

        $participant->update([
            'sport_id' => $sport->id,
            'registered_at' => now(),
        ]);

        $bot->editMessageText(
            text: '🏅 Tanlangan sport turi: <b>'.e($sport->name).'</b>',
            chat_id: $participant->chat_id,
            message_id: $bot->callbackQuery()?->message?->message_id,
            parse_mode: ParseMode::HTML,
        );

        $this->say($participant, "✅ Ro'yxatdan o'tdingiz! Endi topshiriqlarni bajaring.");
        $this->sendNextTask($participant);
    }

    /**
     * Keyingi bajarilmagan topshiriqni yuboradi yoki kutish holatiga o'tkazadi.
     * Admin yangi topshiriq qo'shganda ham shu metod chaqiriladi.
     */
    public function sendNextTask(Participant $participant): void
    {
        $task = $participant->nextTask();

        if ($task === null) {
            $participant->update(['step' => ParticipantStep::Waiting, 'current_task_id' => null]);
            $this->say($participant, "🎉 Hozircha barcha topshiriqlarni bajardingiz! Yangi topshiriq qo'shilishi bilan shu yerga yuboramiz.");

            return;
        }

        $participant->update(['step' => ParticipantStep::Task, 'current_task_id' => $task->id]);
        $this->sendTask($participant, $task);
    }

    private function start(Participant $participant): void
    {
        match ($participant->step) {
            ParticipantStep::Phone => $this->askPhone($participant, greet: true),
            ParticipantStep::StudyPlace => $this->askStudyPlace($participant),
            ParticipantStep::Sport => $this->askSport($participant),
            ParticipantStep::Task => $participant->currentTask
                ? $this->sendTask($participant, $participant->currentTask)
                : $this->sendNextTask($participant),
            ParticipantStep::Waiting => $this->sendNextTask($participant),
        };
    }

    private function askPhone(Participant $participant, bool $greet = false): void
    {
        $text = $greet
            ? "👋 Assalomu alaykum, {$this->escape($participant->first_name ?? 'do\'st')}!\n\nSport topshiriqlari botiga xush kelibsiz. Ro'yxatdan o'tish uchun pastdagi tugma orqali telefon raqamingizni yuboring."
            : '📱 Iltimos, pastdagi «Kontaktni yuborish» tugmasini bosing.';

        $this->bot->sendMessage(
            text: $text,
            chat_id: $participant->chat_id,
            parse_mode: ParseMode::HTML,
            reply_markup: ReplyKeyboardMarkup::make(resize_keyboard: true, one_time_keyboard: true)
                ->addRow(KeyboardButton::make('📱 Kontaktni yuborish', request_contact: true)),
        );
    }

    private function receivePhone(Participant $participant, Message $message): void
    {
        $contact = $message->contact;

        // Faqat o'zining kontaktini qabul qilamiz (boshqa odamnikini emas).
        if ($contact === null || $contact->user_id !== $participant->telegram_id) {
            $this->askPhone($participant);

            return;
        }

        $phone = preg_replace('/[^0-9]/', '', $contact->phone_number);

        $participant->update([
            'phone' => '+'.$phone,
            'step' => ParticipantStep::StudyPlace,
        ]);

        $this->bot->sendMessage(
            text: '✅ Raqamingiz qabul qilindi.',
            chat_id: $participant->chat_id,
            reply_markup: ReplyKeyboardRemove::make(true),
        );
        $this->askStudyPlace($participant);
    }

    private function askStudyPlace(Participant $participant): void
    {
        $this->say($participant, "🏫 Qayerda o'qiysiz? Maktab, kollej yoki universitet nomini yozing.\n\n<i>Masalan: Samarqand shahar 12-maktab</i>");
    }

    private function receiveStudyPlace(Participant $participant, Message $message): void
    {
        $text = trim((string) $message->text);

        if ($text === '' || str_starts_with($text, '/') || mb_strlen($text) < 2 || mb_strlen($text) > 255) {
            $this->say($participant, "Iltimos, o'qish joyingizni matn ko'rinishida yozing (2–255 belgi).");

            return;
        }

        $participant->update([
            'study_place' => $text,
            'step' => ParticipantStep::Sport,
        ]);

        $this->askSport($participant);
    }

    private function askSport(Participant $participant): void
    {
        $sports = Sport::query()->active()->ordered()->get();

        if ($sports->isEmpty()) {
            $this->say($participant, "Hozircha sport turlari qo'shilmagan. Birozdan so'ng /start buyrug'ini yuboring.");

            return;
        }

        $keyboard = InlineKeyboardMarkup::make();
        foreach ($sports->chunk(2) as $row) {
            $keyboard->addRow(...$row->map(
                fn (Sport $sport) => InlineKeyboardButton::make($sport->name, callback_data: 'sport:'.$sport->id)
            )->values()->all());
        }

        $this->bot->sendMessage(
            text: '⚽ Qaysi sport turiga qiziqasiz? Ro\'yxatdan tanlang:',
            chat_id: $participant->chat_id,
            reply_markup: $keyboard,
        );
    }

    private function sendTask(Participant $participant, Task $task): void
    {
        $number = Task::query()
            ->where('sport_id', $task->sport_id)
            ->active()
            ->where(fn ($q) => $q->where('position', '<', $task->position)
                ->orWhere(fn ($q) => $q->where('position', $task->position)->where('id', '<', $task->id)))
            ->count() + 1;

        $this->say(
            $participant,
            "📝 <b>Topshiriq #{$number}: {$this->escape($task->title)}</b>\n\n"
            .$this->escape($task->description)
            ."\n\n🎥 Topshiriqni bajarib, videosini shu yerga yuboring."
            ."\n⚠️ Video hajmi <b>20 MB</b> dan oshmasin.",
        );
    }

    private function receiveVideo(Participant $participant, Message $message): void
    {
        $task = $participant->currentTask;

        if ($task === null) {
            // Topshiriq admin tomonidan o'chirilgan bo'lishi mumkin.
            $this->sendNextTask($participant);

            return;
        }

        $video = $message->video ?? $message->video_note;
        $mime = $message->video?->mime_type ?? ($message->video_note ? 'video/mp4' : null);

        if ($video === null && $message->document && str_starts_with((string) $message->document->mime_type, 'video/')) {
            $video = $message->document;
            $mime = $message->document->mime_type;
        }

        if ($video === null) {
            $this->say($participant, '🎥 Iltimos, topshiriq bajarilgan <b>videoni</b> yuboring.');
            $this->sendTask($participant, $task);

            return;
        }

        if (($video->file_size ?? 0) > self::MAX_VIDEO_BYTES) {
            $this->say($participant, '⚠️ Video hajmi 20 MB dan oshmasligi kerak. Iltimos, qisqaroq yoki siqilgan video yuboring.');

            return;
        }

        $submission = DB::transaction(fn () => Submission::query()->firstOrCreate(
            ['participant_id' => $participant->id, 'task_id' => $task->id],
            [
                'file_id' => $video->file_id,
                'file_unique_id' => $video->file_unique_id,
                'mime_type' => $mime,
                'file_size' => $video->file_size,
                'duration' => $video->duration ?? null,
            ],
        ));

        if ($submission->wasRecentlyCreated) {
            DownloadSubmissionVideo::dispatch($submission->id);
        }

        $this->say($participant, '✅ Videongiz qabul qilindi! Rahmat.');
        $this->sendNextTask($participant);
    }

    private function participant(): ?Participant
    {
        $user = $this->bot->user();
        $chatId = $this->bot->chatId();

        if ($user === null || $chatId === null || $user->is_bot) {
            return null;
        }

        $participant = Participant::query()->firstOrCreate(
            ['telegram_id' => $user->id],
            ['chat_id' => $chatId, 'step' => ParticipantStep::Phone],
        );

        $participant->fill([
            'chat_id' => $chatId,
            'username' => $user->username,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
        ]);

        if ($participant->isDirty()) {
            $participant->save();
        }

        return $participant;
    }

    private function isStartCommand(Message $message): bool
    {
        return (bool) preg_match('/^\/start(@\w+)?(\s|$)/', (string) $message->text);
    }

    private function say(Participant $participant, string $html): void
    {
        $this->bot->sendMessage(text: $html, chat_id: $participant->chat_id, parse_mode: ParseMode::HTML);
    }

    private function escape(?string $text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
