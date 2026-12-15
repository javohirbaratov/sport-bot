<?php

namespace App\Telegram;

use App\Enums\ParticipantStep;
use App\Enums\SubmissionStatus;
use App\Jobs\DownloadSubmissionVideo;
use App\Models\ActivityLog;
use App\Models\Appeal;
use App\Models\Participant;
use App\Models\Region;
use App\Models\Stage;
use App\Models\Submission;
use App\Services\PhoneVerification;
use App\Services\TaskDelivery;
use App\Support\BusinessDays;
use App\Support\Phone;
use App\Support\Settings;
use App\Telegram\Participant\Keyboards;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Properties\ParseMode;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardMarkup;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardMarkup;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardRemove;
use SergiX44\Nutgram\Telegram\Types\Message\Message;

/**
 * O'quvchilar boti (TZ 3-bo'lim). Qadam bazada (participants.step) saqlanadi,
 * shuning uchun bot qayta ishga tushsa ham foydalanuvchi o'z joyidan davom etadi.
 */
class BotFlow
{
    public const MAX_OPEN_APPEALS = 3;

    public function __construct(
        private Nutgram $bot,
        private PhoneVerification $verification,
        private TaskDelivery $tasks,
    ) {}

    // ───────────────────────── Kirish nuqtalari ─────────────────────────

    public function handleMessage(): void
    {
        $message = $this->bot->message();
        $p = $this->participant();

        if ($message === null || $p === null) {
            return;
        }

        if ($this->isStartCommand($message)) {
            $this->start($p);

            return;
        }

        if ($p->step->isRegistration()) {
            $this->handleRegistration($p, $message);

            return;
        }

        $this->handleMenu($p, $message);
    }

    public function handleRegionChoice(Nutgram $bot, string $id): void
    {
        $bot->answerCallbackQuery();
        $p = $this->participant();

        if ($p === null || $p->step !== ParticipantStep::Region) {
            return;
        }

        $region = Region::query()->active()->find((int) $id);
        if ($region === null) {
            $this->askRegion($p);

            return;
        }

        $p->update(['region_id' => $region->id, 'step' => ParticipantStep::Address]);
        $this->markChosen($bot, '📍 Hudud: <b>'.e($region->name).'</b>');
        $this->askAddress($p);
    }

    public function handleGradeChoice(Nutgram $bot, string $grade): void
    {
        $bot->answerCallbackQuery();
        $p = $this->participant();
        $grade = (int) $grade;

        if ($p === null || $p->step !== ParticipantStep::Grade || $grade < 1 || $grade > 11) {
            return;
        }

        $p->update(['grade' => $grade, 'step' => ParticipantStep::Phone]);
        $this->markChosen($bot, "🎒 Sinf: <b>{$grade}-sinf</b>");
        $this->askPhone($p);
    }

    public function handleAppealWrite(Nutgram $bot): void
    {
        $bot->answerCallbackQuery();
        $p = $this->participant();

        if ($p === null || ! $p->isRegistered()) {
            return;
        }

        if ($p->appeals()->where('status', 'new')->count() >= self::MAX_OPEN_APPEALS) {
            $this->say($p, 'Sizda javob kutilayotgan murojaatlar bor. Iltimos, ularga javob kelishini kuting.', Keyboards::mainMenu());

            return;
        }

        $p->update(['step' => ParticipantStep::Appeal]);
        $this->say($p, "✍️ Murojaatingizni bitta xabarda yozing (kamida 10 belgi).\n\nAgar biror video bo'yicha bo'lsa, mashq nomini ham yozing.", Keyboards::cancel());
    }

    // ───────────────────────── Start ─────────────────────────

    private function start(Participant $p): void
    {
        if ($p->isRegistered()) {
            $p->update(['step' => ParticipantStep::Menu]);
            $this->say(
                $p,
                "👋 Xush kelibsiz! Sizning ID raqamingiz: <b>{$p->displayId()}</b>\n\nQuyidagi menyudan foydalaning.",
                Keyboards::mainMenu(),
            );

            return;
        }

        if ($p->step === ParticipantStep::FullName) {
            $this->say($p, '⚽ '.e((string) Settings::get('welcome_text')), Keyboards::remove());
        }

        $this->askCurrentStep($p);
    }

    // ───────────────────────── Ro'yxatdan o'tish ─────────────────────────

    private function handleRegistration(Participant $p, Message $message): void
    {
        $text = trim((string) $message->text);

        match ($p->step) {
            ParticipantStep::FullName => $this->receiveFullName($p, $text),
            ParticipantStep::BirthYear => $this->receiveBirthYear($p, $text),
            ParticipantStep::Region => $this->askRegion($p),
            ParticipantStep::Address => $this->receiveAddress($p, $text),
            ParticipantStep::School => $this->receiveSchool($p, $text),
            ParticipantStep::Grade => $this->askGrade($p),
            ParticipantStep::Phone => $this->receivePhone($p, $message),
            ParticipantStep::SmsCode => $this->receiveSmsCode($p, $text),
            default => null,
        };
    }

    private function askCurrentStep(Participant $p): void
    {
        match ($p->step) {
            ParticipantStep::FullName => $this->askFullName($p),
            ParticipantStep::BirthYear => $this->askBirthYear($p),
            ParticipantStep::Region => $this->askRegion($p),
            ParticipantStep::Address => $this->askAddress($p),
            ParticipantStep::School => $this->askSchool($p),
            ParticipantStep::Grade => $this->askGrade($p),
            ParticipantStep::Phone => $this->askPhone($p),
            ParticipantStep::SmsCode => $this->say($p, '📩 Telefoningizga yuborilgan 5 xonali kodni kiriting.', Keyboards::smsCode()),
            default => null,
        };
    }

    private function askFullName(Participant $p): void
    {
        $this->say($p, "1️⃣ <b>Familiya, ism va otangizning ismini</b> yozing.\n\n<i>Masalan: Valiyev Ali Akmal o'g'li</i>", Keyboards::remove());
    }

    private function receiveFullName(Participant $p, string $text): void
    {
        $words = preg_split('/\s+/u', $text) ?: [];
        $valid = count($words) >= 3
            && mb_strlen($text) <= 150
            && preg_match("/^[\p{L}'‘’ʻʼ`\-\s]+$/u", $text)
            && collect($words)->every(fn ($w) => mb_strlen($w) >= 2);

        if (! $valid) {
            $this->say($p, "Iltimos, familiya, ism va otangizning ismini to'liq, faqat harflar bilan yozing.\n\n<i>Masalan: Valiyev Ali Akmal o'g'li</i>");

            return;
        }

        $p->update([
            'last_name' => $this->titleCase($words[0]),
            'first_name' => $this->titleCase($words[1]),
            'patronymic' => $this->titleCase(implode(' ', array_slice($words, 2))),
            'step' => ParticipantStep::BirthYear,
        ]);

        $this->askBirthYear($p);
    }

    private function askBirthYear(Participant $p): void
    {
        $this->say($p, "2️⃣ <b>Tug'ilgan yilingizni</b> yozing.\n\n<i>Masalan: 2012</i>");
    }

    private function receiveBirthYear(Participant $p, string $text): void
    {
        [$min, $max] = $this->birthYearRange();
        $year = preg_match('/^\d{4}$/', $text) ? (int) $text : 0;

        if ($year < $min || $year > $max) {
            $this->say($p, "Tug'ilgan yil {$min}–{$max} oralig'ida, 4 ta raqam bilan yozilishi kerak. <i>Masalan: 2012</i>");

            return;
        }

        $p->update(['birth_year' => $year, 'step' => ParticipantStep::Region]);
        $this->askRegion($p);
    }

    private function askRegion(Participant $p): void
    {
        $keyboard = Keyboards::regions();

        if ($keyboard === null) {
            $this->say($p, "Hududlar ro'yxati hali kiritilmagan. Birozdan so'ng /start buyrug'ini yuboring.");

            return;
        }

        $this->say($p, '3️⃣ <b>Hududingizni</b> tanlang:', $keyboard);
    }

    private function askAddress(Participant $p): void
    {
        $this->say($p, "4️⃣ <b>Mahalla va ko'cha nomini</b> yozing (100 belgigacha).\n\n<i>Masalan: Bog'ishamol MFY, Navoiy ko'chasi</i>");
    }

    private function receiveAddress(Participant $p, string $text): void
    {
        if (mb_strlen($text) < 3 || mb_strlen($text) > 100 || str_starts_with($text, '/')) {
            $this->say($p, "Manzil 3 dan 100 belgigacha bo'lishi kerak. Hozir: ".mb_strlen($text).' belgi.');

            return;
        }

        $p->update(['address' => $text, 'step' => ParticipantStep::School]);
        $this->askSchool($p);
    }

    private function askSchool(Participant $p): void
    {
        $this->say($p, "5️⃣ O'qiyotgan <b>maktabingiz raqamini</b> yozing.\n\n<i>Masalan: 12</i>");
    }

    private function receiveSchool(Participant $p, string $text): void
    {
        // "12", "12-maktab", "12 sonli maktab" → "12". Ixtisoslashgan maktab nomi esa o'zicha saqlanadi.
        $school = preg_match('/^\s*(\d{1,4})\b/u', $text, $m) ? $m[1] : $text;

        if ($school === '' || mb_strlen($school) > 50 || str_starts_with($school, '/')) {
            $this->say($p, 'Iltimos, maktab raqamini yozing. <i>Masalan: 12</i>');

            return;
        }

        $p->update(['school' => $school, 'step' => ParticipantStep::Grade]);
        $this->askGrade($p);
    }

    private function askGrade(Participant $p): void
    {
        $this->say($p, "6️⃣ <b>Nechanchi sinfda</b> o'qiysiz?", Keyboards::grades());
    }

    private function askPhone(Participant $p): void
    {
        $this->say(
            $p,
            "7️⃣ <b>Aloqa uchun telefon raqam</b> yuboring — o'zingizning yoki ota-onangizning raqami.\n\nRaqamni yozing yoki pastdagi tugmani bosing. Bu raqamga SMS-kod keladi.",
            Keyboards::phone(),
        );
    }

    private function receivePhone(Participant $p, Message $message): void
    {
        $phone = Phone::normalize($message->contact?->phone_number ?? $message->text);

        if ($phone === null) {
            $this->say($p, "Raqam noto'g'ri. O'zbekiston raqamini yozing. <i>Masalan: +998 90 123 45 67</i>", Keyboards::phone());

            return;
        }

        $p->update(['phone' => $phone, 'step' => ParticipantStep::SmsCode]);
        $this->sendSmsCode($p);
    }

    private function sendSmsCode(Participant $p): void
    {
        $result = $this->verification->send($p);

        match ($result) {
            'sent' => $this->say(
                $p,
                '8️⃣ <b>'.Phone::format($p->phone)."</b> raqamiga SMS-kod yubordik.\n\nKodni shu yerga yozing (".PhoneVerification::CODE_TTL_MINUTES.' daqiqa amal qiladi).',
                Keyboards::smsCode(),
            ),
            'too_soon' => $this->say($p, '⏳ Yangi kodni '.$this->verification->secondsUntilResend($p).' soniyadan so\'ng so\'rashingiz mumkin.', Keyboards::smsCode()),
            'limit' => $this->say($p, "⚠️ Bugun SMS so'rash limiti tugadi. Ertaga qayta urinib ko'ring yoki raqamni o'zgartiring.", Keyboards::smsCode()),
        };
    }

    private function receiveSmsCode(Participant $p, string $text): void
    {
        if ($text === Keyboards::RESEND_CODE) {
            $this->sendSmsCode($p);

            return;
        }

        if ($text === Keyboards::CHANGE_PHONE) {
            $p->update(['step' => ParticipantStep::Phone]);
            $this->askPhone($p);

            return;
        }

        match ($this->verification->verify($p, $text)) {
            'ok' => $this->completeRegistration($p),
            'invalid' => $this->say($p, "❌ Kod noto'g'ri. Qayta kiriting.", Keyboards::smsCode()),
            'expired' => $this->say($p, '⌛ Kod muddati tugagan. «'.Keyboards::RESEND_CODE.'» tugmasini bosing.', Keyboards::smsCode()),
            'too_many' => $this->say($p, "⚠️ Juda ko'p noto'g'ri urinish. «".Keyboards::RESEND_CODE.'» tugmasi orqali yangi kod oling.', Keyboards::smsCode()),
        };
    }

    private function completeRegistration(Participant $p): void
    {
        $this->assignPublicId($p);
        $p->update(['step' => ParticipantStep::Menu, 'registered_at' => now()]);
        ActivityLog::record('participant', $p->id, 'registered', $p);

        $this->say(
            $p,
            "✅ Ro'yxatdan muvaffaqiyatli o'tdingiz!\n\n🆔 Sizning ID raqamingiz: <b>{$p->displayId()}</b>\n\n"
            ."Videolaringiz komissiyaga faqat shu ID raqam bilan ko'rsatiladi — ism-familiyangiz hakamlarga ko'rinmaydi.",
            Keyboards::mainMenu(),
        );

        $this->tasks->deliver($p);
    }

    private function assignPublicId(Participant $p): void
    {
        if ($p->public_id) {
            return;
        }

        // Unikal indeks to'qnashuvi bo'lsa (bir vaqtda ro'yxatdan o'tish), qayta urinamiz.
        for ($i = 0; $i < 5; $i++) {
            try {
                DB::transaction(function () use ($p) {
                    $next = max(Participant::FIRST_PUBLIC_ID, ((int) Participant::query()->max('public_id')) + 1);
                    $p->forceFill(['public_id' => $next])->save();
                });

                return;
            } catch (QueryException) {
                $p->public_id = null;
            }
        }
    }

    // ───────────────────────── Asosiy menyu ─────────────────────────

    private function handleMenu(Participant $p, Message $message): void
    {
        $text = trim((string) $message->text);

        if (in_array($text, [Keyboards::TASKS, Keyboards::RESULTS, Keyboards::APPEAL, Keyboards::CANCEL], true)) {
            if ($p->step === ParticipantStep::Appeal) {
                $p->update(['step' => ParticipantStep::Menu]);
            }

            match ($text) {
                Keyboards::TASKS => $this->tasks->deliver($p),
                Keyboards::RESULTS => $this->showResults($p),
                Keyboards::APPEAL => $this->showAppealInfo($p),
                Keyboards::CANCEL => $this->say($p, 'Bekor qilindi.', Keyboards::mainMenu()),
            };

            return;
        }

        if ($this->extractVideo($message) !== null || $message->photo || $message->document) {
            $this->receiveVideo($p, $message);

            return;
        }

        if ($p->step === ParticipantStep::Appeal) {
            $this->receiveAppeal($p, $text);

            return;
        }

        $this->say($p, "Quyidagi menyudan kerakli bo'limni tanlang.", Keyboards::mainMenu());
    }

    private function receiveVideo(Participant $p, Message $message): void
    {
        $video = $this->extractVideo($message);

        if ($video === null) {
            $this->say($p, '🎥 Iltimos, mashqni <b>video</b> ko\'rinishida yuboring.', Keyboards::mainMenu());

            return;
        }

        $task = $p->currentTask;
        if ($task === null || ! $task->is_active || ! $task->stage?->is_open) {
            $task = $p->nextTask();
        }

        if ($task === null) {
            $this->say($p, "Hozir video kutilayotgan topshiriq yo'q. «".Keyboards::TASKS."» bo'limini tekshiring.", Keyboards::mainMenu());

            return;
        }

        if (($video['file_size'] ?? 0) > TaskDelivery::MAX_VIDEO_BYTES) {
            $this->say($p, '⚠️ Video hajmi 20 MB dan oshmasligi kerak. Iltimos, qisqaroq yoki siqilgan video yuboring.', Keyboards::mainMenu());

            return;
        }

        $submission = DB::transaction(function () use ($p, $task, $video) {
            $submission = Submission::query()->lockForUpdate()->firstOrNew(['participant_id' => $p->id, 'task_id' => $task->id]);
            $isResubmit = $submission->exists;

            if ($isResubmit && $submission->status !== SubmissionStatus::Returned) {
                return null; // bu topshiriqqa video allaqachon qabul qilingan
            }

            if ($isResubmit) {
                $submission->scores()->delete();
            }

            $submission->fill([
                'file_id' => $video['file_id'],
                'file_unique_id' => $video['file_unique_id'],
                'mime_type' => $video['mime_type'],
                'file_size' => $video['file_size'],
                'duration' => $video['duration'],
                'video_path' => null,
                'judge_file_id' => null,
                'status' => SubmissionStatus::Pending,
            ])->forceFill([
                'scores_count' => 0,
                'final_score' => null,
                'scored_at' => null,
                'locked_by_judge_id' => null,
                'locked_until' => null,
            ])->save();

            ActivityLog::record('participant', $p->id, $isResubmit ? 'video_resubmitted' : 'video_submitted', $submission);

            return $submission;
        });

        if ($submission === null) {
            $p->forceFill(['current_task_id' => null])->save();
            $this->tasks->deliver($p);

            return;
        }

        DownloadSubmissionVideo::dispatch($submission->id);
        $p->recalculateTotal();
        $p->forceFill(['current_task_id' => null])->save();

        $this->say($p, "✅ Videongiz qabul qilindi va komissiyaga yuborildi.\n\nBaholangach, ball shu yerga keladi.", Keyboards::mainMenu());
        $this->tasks->deliver($p);
    }

    /** @return array{file_id: string, file_unique_id: string, mime_type: ?string, file_size: ?int, duration: ?int}|null */
    private function extractVideo(Message $message): ?array
    {
        if ($v = $message->video) {
            return ['file_id' => $v->file_id, 'file_unique_id' => $v->file_unique_id, 'mime_type' => $v->mime_type ?? 'video/mp4', 'file_size' => $v->file_size, 'duration' => $v->duration];
        }

        if ($v = $message->video_note) {
            return ['file_id' => $v->file_id, 'file_unique_id' => $v->file_unique_id, 'mime_type' => 'video/mp4', 'file_size' => $v->file_size, 'duration' => $v->duration];
        }

        $d = $message->document;
        if ($d && str_starts_with((string) $d->mime_type, 'video/')) {
            return ['file_id' => $d->file_id, 'file_unique_id' => $d->file_unique_id, 'mime_type' => $d->mime_type, 'file_size' => $d->file_size, 'duration' => null];
        }

        return null;
    }

    private function showResults(Participant $p): void
    {
        $submissions = $p->submissions()->with('task.stage')->get()->keyBy('task_id');
        $lines = ["🆔 ID raqamingiz: <b>{$p->displayId()}</b>", ''];

        $stages = Stage::query()->orderBy('number')->with(['tasks' => fn ($q) => $q->active()->orderBy('position')->orderBy('id')])->get();

        foreach ($stages as $stage) {
            $stageSubs = $stage->tasks->map(fn ($t) => $submissions->get($t->id))->filter();
            if ($stageSubs->isEmpty() && ! $stage->is_open) {
                continue;
            }

            $sum = $stageSubs->where('status', SubmissionStatus::Scored)->sum(fn ($s) => (float) $s->final_score);
            $lines[] = '🏆 <b>'.e($stage->label()).'</b> — '.$this->formatScore($sum).' ball';

            foreach ($stage->tasks as $task) {
                $s = $submissions->get($task->id);
                $status = match (true) {
                    $s === null => '▫️ yuborilmagan',
                    $s->status === SubmissionStatus::Scored => '✅ '.$this->formatScore((float) $s->final_score).' ball',
                    $s->status === SubmissionStatus::Returned => '🔁 qayta yuklash so\'ralgan',
                    default => '⏳ tekshirilmoqda',
                };
                $lines[] = '   • '.e($task->title).": {$status}";
            }
            $lines[] = '';
        }

        $lines[] = '🏅 <b>Jami: '.$this->formatScore((float) $p->total_score).' ball</b>';
        $lines[] = '<i>Ball — komissiya a\'zolari bahosining o\'rtachasi ('.Settings::scoreMin().'–'.Settings::scoreMax().' shkala).</i>';

        $this->say($p, implode("\n", $lines), Keyboards::mainMenu());
    }

    private function showAppealInfo(Participant $p): void
    {
        $this->say($p, '⚖️ '.e((string) Settings::get('appeal_text')), Keyboards::appeal());
    }

    private function receiveAppeal(Participant $p, string $text): void
    {
        if (mb_strlen($text) < 10 || mb_strlen($text) > 2000) {
            $this->say($p, "Murojaat 10 dan 2000 belgigacha bo'lishi kerak. Qayta yozing yoki «".Keyboards::CANCEL.'» tugmasini bosing.', Keyboards::cancel());

            return;
        }

        $appeal = Appeal::query()->create([
            'participant_id' => $p->id,
            'message' => $text,
            'due_at' => BusinessDays::add(now(), 3),
        ]);
        ActivityLog::record('participant', $p->id, 'appeal_created', $appeal);
        $p->update(['step' => ParticipantStep::Menu]);

        $this->say(
            $p,
            "✅ Murojaatingiz №{$appeal->id} qabul qilindi.\n\nUni 3 ish kuni ichida (".$appeal->due_at->format('d.m.Y').' gacha) ko\'rib chiqib, javobni shu yerga yuboramiz.',
            Keyboards::mainMenu(),
        );
    }

    // ───────────────────────── Yordamchilar ─────────────────────────

    private function participant(): ?Participant
    {
        $user = $this->bot->user();
        $chatId = $this->bot->chatId();

        if ($user === null || $chatId === null || $user->is_bot) {
            return null;
        }

        $p = Participant::query()->firstOrCreate(
            ['telegram_id' => $user->id],
            ['chat_id' => $chatId, 'step' => ParticipantStep::FullName],
        );

        $p->fill(['chat_id' => $chatId, 'username' => $user->username]);
        if ($p->isDirty()) {
            $p->save();
        }

        return $p;
    }

    /** @return array{0: int, 1: int} */
    private function birthYearRange(): array
    {
        $year = (int) now()->format('Y');

        return [$year - 20, $year - 5];
    }

    private function titleCase(string $value): string
    {
        return mb_convert_case(mb_strtolower($value), MB_CASE_TITLE, 'UTF-8');
    }

    private function formatScore(float $score): string
    {
        return rtrim(rtrim(number_format($score, 2, '.', ''), '0'), '.');
    }

    private function markChosen(Nutgram $bot, string $html): void
    {
        $message = $bot->callbackQuery()?->message;
        if ($message) {
            $bot->editMessageText(text: $html, chat_id: $message->chat->id, message_id: $message->message_id, parse_mode: ParseMode::HTML);
        }
    }

    private function isStartCommand(Message $message): bool
    {
        return (bool) preg_match('/^\/start(@\w+)?(\s|$)/', (string) $message->text);
    }

    private function say(Participant $p, string $html, InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|null $keyboard = null): void
    {
        $this->bot->sendMessage(text: $html, chat_id: $p->chat_id, parse_mode: ParseMode::HTML, reply_markup: $keyboard);
    }
}
