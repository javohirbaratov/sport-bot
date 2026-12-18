<?php

namespace App\Telegram\Judge;

use App\Models\ActivityLog;
use App\Models\Judge;
use App\Models\Score;
use App\Models\Submission;
use App\Services\ScoringService;
use App\Services\SubmissionVideoStore;
use App\Support\Phone;
use App\Support\Settings;
use Illuminate\Support\Facades\Log;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Properties\ParseMode;
use SergiX44\Nutgram\Telegram\Types\Internal\InputFile;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardMarkup;
use SergiX44\Nutgram\Telegram\Types\Keyboard\KeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardMarkup;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardRemove;
use Throwable;

/**
 * Hakamlar boti. Hakamga FAQAT ishtirokchining ID raqami, bosqich va mashq
 * ko'rsatiladi — F.I.Sh., hudud, maktab, telefon hech qachon yuborilmaydi.
 */
class JudgeFlow
{
    public const NEXT = '▶️ Keyingi video';

    public const STATS = '📊 Mening statistikam';

    public function __construct(private ScoringService $scoring, private SubmissionVideoStore $videos) {}

    public function handleMessage(Nutgram $bot): void
    {
        $text = trim((string) $bot->message()?->text);
        $judge = $this->judge($bot);

        if ($judge === null) {
            $this->handleRegistration($bot);

            return;
        }

        if (! $judge->isApproved()) {
            $bot->sendMessage("⏳ So'rovingiz admin tomonidan ko'rib chiqilmoqda. Tasdiqlangach shu yerga xabar keladi.", reply_markup: ReplyKeyboardRemove::make(true));

            return;
        }

        if (! $judge->is_active) {
            $bot->sendMessage("⛔ Hakamlik huquqingiz vaqtincha to'xtatilgan.", reply_markup: ReplyKeyboardRemove::make(true));

            return;
        }

        match (true) {
            $text === self::NEXT => $this->sendNext($bot, $judge),
            $text === self::STATS => $this->sendStats($bot, $judge),
            default => $this->sendMenu($bot, $judge),
        };
    }

    public function handleScore(Nutgram $bot, string $submissionId, string $value): void
    {
        $judge = $this->activeJudge($bot);
        if ($judge === null) {
            $bot->answerCallbackQuery();

            return;
        }

        $result = $this->scoring->score($judge, (int) $submissionId, (int) $value);

        $bot->answerCallbackQuery(text: match ($result) {
            'ok' => "✅ {$value} ball qo'yildi",
            'already' => 'Bu videoni allaqachon baholagansiz',
            'closed' => 'Bu video baholash yakunlangan yoki qaytarilgan',
            'invalid' => "Ball noto'g'ri",
            'forbidden' => "Sizda baholash huquqi yo'q",
        }, show_alert: $result !== 'ok');

        if ($result === 'ok' || $result === 'already' || $result === 'closed') {
            $this->closeCard($bot, $result === 'ok' ? "✅ Siz <b>{$value}</b> ball qo'ydingiz" : 'ℹ️ Yopildi');
        }

        if ($result === 'ok') {
            $this->sendNext($bot, $judge);
        }
    }

    public function handleSkip(Nutgram $bot, string $submissionId): void
    {
        $judge = $this->activeJudge($bot);
        $bot->answerCallbackQuery();

        if ($judge === null) {
            return;
        }

        $this->scoring->skip($judge, (int) $submissionId);
        ActivityLog::record('judge', $judge->id, 'skipped', Submission::query()->find((int) $submissionId));
        $this->closeCard($bot, '⏭ O\'tkazib yuborildi');
        $this->sendNext($bot, $judge);
    }

    /**
     * Notanish foydalanuvchi: telefon raqamini (faqat o'zinikini) yuborsa, hakamlik
     * so'rovi yaratiladi va admin tasdiqlashini kutadi.
     */
    private function handleRegistration(Nutgram $bot): void
    {
        $user = $bot->user();
        $contact = $bot->message()?->contact;

        if ($user === null) {
            return;
        }

        if ($contact === null) {
            $bot->sendMessage(
                text: "👨‍⚖️ <b>Hakamlar komissiyasi boti</b>\n\nHakam sifatida ro'yxatdan o'tish uchun pastdagi tugma orqali telefon raqamingizni yuboring.",
                parse_mode: ParseMode::HTML,
                reply_markup: self::phoneKeyboard(),
            );

            return;
        }

        if ($contact->user_id !== $user->id) {
            $bot->sendMessage("Iltimos, o'zingizning raqamingizni pastdagi tugma orqali yuboring.", reply_markup: self::phoneKeyboard());

            return;
        }

        $judge = new Judge(['name' => trim($user->first_name.' '.($user->last_name ?? '')) ?: 'Hakam']);
        $judge->forceFill([
            'telegram_id' => $user->id,
            'chat_id' => $bot->chatId(),
            'phone' => Phone::normalize($contact->phone_number) ?? preg_replace('/\D+/', '', $contact->phone_number),
            'username' => $user->username,
            'joined_at' => now(),
        ])->save();
        ActivityLog::record('judge', $judge->id, 'judge_requested', $judge);

        $bot->sendMessage(
            "✅ So'rovingiz qabul qilindi.\n\nAdmin tasdiqlagandan so'ng shu yerga xabar keladi va videolarni baholashingiz mumkin bo'ladi.",
            reply_markup: ReplyKeyboardRemove::make(true),
        );
    }

    private static function phoneKeyboard(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(resize_keyboard: true, one_time_keyboard: true)
            ->addRow(KeyboardButton::make('📱 Telefon raqamni yuborish', request_contact: true));
    }

    private function sendMenu(Nutgram $bot, Judge $judge): void
    {
        $pending = $this->scoring->pendingCount($judge);

        $bot->sendMessage(
            text: "Siz baholashi kerak bo'lgan videolar: <b>{$pending}</b> ta.\n\nBaholash shkalasi: ".Settings::scoreMin().'–'.Settings::scoreMax().' ball.',
            parse_mode: ParseMode::HTML,
            reply_markup: self::menu(),
        );
    }

    private function sendNext(Nutgram $bot, Judge $judge): void
    {
        $submission = $this->scoring->next($judge);

        if ($submission === null) {
            $bot->sendMessage('👍 Hozircha siz baholamagan video qolmadi.', reply_markup: self::menu());

            return;
        }

        $submission->load('participant:id,public_id', 'task.stage');
        $caption = '🆔 <b>#'.$submission->participant->public_id."</b>\n"
            .'🏆 '.e($submission->task->stage->label())."\n"
            .'📝 <b>'.e($submission->task->title)."</b>\n"
            .e(mb_strimwidth($submission->task->description, 0, 600, '…'))."\n\n"
            .'Ball qo\'ying ('.Settings::scoreMin().'–'.Settings::scoreMax().'):';

        try {
            $video = $submission->judge_file_id ?: InputFile::make(fopen($this->videos->ensureDownloaded($submission), 'r'), "video-{$submission->id}.mp4");

            $message = $bot->sendVideo(
                video: $video,
                caption: $caption,
                parse_mode: ParseMode::HTML,
                supports_streaming: true,
                protect_content: true,
                reply_markup: $this->scoreKeyboard($submission),
            );

            if (! $submission->judge_file_id && ($fileId = $message?->video?->file_id ?? $message?->document?->file_id)) {
                $submission->forceFill(['judge_file_id' => $fileId])->saveQuietly();
            }
        } catch (Throwable $e) {
            Log::error('Hakamga video yuborilmadi', ['submission_id' => $submission->id, 'error' => $e->getMessage()]);
            $this->scoring->skip($judge, $submission->id);
            $bot->sendMessage("⚠️ Videoni yuklab bo'lmadi, u keyinroq qayta beriladi. «".self::NEXT.'» tugmasini bosing.', reply_markup: self::menu());
        }
    }

    private function sendStats(Nutgram $bot, Judge $judge): void
    {
        $total = Score::query()->where('judge_id', $judge->id)->count();
        $today = Score::query()->where('judge_id', $judge->id)->where('created_at', '>=', today())->count();
        $avg = Score::query()->where('judge_id', $judge->id)->avg('score');

        $bot->sendMessage(
            text: "📊 Siz baholagan videolar: <b>{$total}</b> ta (bugun: {$today})\nO'rtacha qo'ygan ballingiz: <b>".($avg ? round((float) $avg, 2) : '—')."</b>\nNavbatda: <b>".$this->scoring->pendingCount($judge).'</b> ta',
            parse_mode: ParseMode::HTML,
            reply_markup: self::menu(),
        );
    }

    private function scoreKeyboard(Submission $s): InlineKeyboardMarkup
    {
        $keyboard = InlineKeyboardMarkup::make();
        $values = range(Settings::scoreMin(), Settings::scoreMax());

        foreach (array_chunk($values, 5) as $row) {
            $keyboard->addRow(...array_map(
                fn (int $v) => InlineKeyboardButton::make((string) $v, callback_data: "score:{$s->id}:{$v}"),
                $row,
            ));
        }

        return $keyboard->addRow(InlineKeyboardButton::make('⏭ O\'tkazib yuborish', callback_data: "skip:{$s->id}"));
    }

    private function closeCard(Nutgram $bot, string $note): void
    {
        $message = $bot->callbackQuery()?->message;
        if ($message === null) {
            return;
        }

        try {
            $bot->editMessageReplyMarkup(chat_id: $message->chat->id, message_id: $message->message_id, reply_markup: InlineKeyboardMarkup::make()
                ->addRow(InlineKeyboardButton::make(strip_tags($note), callback_data: 'noop')));
        } catch (Throwable) {
            // Xabar juda eski bo'lsa tahrirlab bo'lmaydi — muhim emas.
        }
    }

    public static function menu(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(resize_keyboard: true, is_persistent: true)
            ->addRow(KeyboardButton::make(self::NEXT))
            ->addRow(KeyboardButton::make(self::STATS));
    }

    private function judge(Nutgram $bot): ?Judge
    {
        $userId = $bot->user()?->id;

        return $userId ? Judge::query()->where('telegram_id', $userId)->first() : null;
    }

    private function activeJudge(Nutgram $bot): ?Judge
    {
        $judge = $this->judge($bot);

        return $judge?->canJudge() ? $judge : null;
    }
}
