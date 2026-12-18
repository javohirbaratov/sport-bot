<?php

namespace App\Telegram;

use App\Enums\Gender;
use App\Enums\ParticipantStep;
use App\Enums\SubmissionStatus;
use App\Jobs\DownloadParticipantPhoto;
use App\Jobs\DownloadSubmissionVideo;
use App\Models\ActivityLog;
use App\Models\Appeal;
use App\Models\Mahalla;
use App\Models\Participant;
use App\Models\Region;
use App\Models\Stage;
use App\Models\Submission;
use App\Services\TaskDelivery;
use App\Support\AgeGroup;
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

        $p->update(['region_id' => $region->id, 'mahalla_id' => null, 'mahalla_name' => null, 'step' => ParticipantStep::Mahalla]);
        $this->markChosen($bot, '📍 Hudud: <b>'.e($region->name).'</b>');
        $this->askMahalla($p);
    }

    public function handleGenderChoice(Nutgram $bot, string $value): void
    {
        $bot->answerCallbackQuery();
        $p = $this->participant();
        $gender = Gender::tryFrom($value);

        if ($p === null || $p->step !== ParticipantStep::Gender || $gender === null) {
            return;
        }

        $p->update(['gender' => $gender, 'step' => ParticipantStep::Region]);
        $this->markChosen($bot, '🧒 Jinsi: <b>'.$gender->label().'</b>');
        $this->askRegion($p);
    }

    /** Mahalla ro'yxatining boshqa sahifasi (xabar tahrirlanadi). */
    public function handleMahallaPage(Nutgram $bot, string $page): void
    {
        $bot->answerCallbackQuery();
        $p = $this->participant();
        $message = $bot->callbackQuery()?->message;

        if ($p === null || $p->step !== ParticipantStep::Mahalla || $p->region === null || $message === null) {
            return;
        }

        $bot->editMessageReplyMarkup(chat_id: $message->chat->id, message_id: $message->message_id, reply_markup: Keyboards::mahallas($p->region, (int) $page));
    }

    public function handleMahallaChoice(Nutgram $bot, string $id): void
    {
        $bot->answerCallbackQuery();
        $p = $this->participant();

        if ($p === null || $p->step !== ParticipantStep::Mahalla) {
            return;
        }

        if ($id === 'other') {
            $p->update(['step' => ParticipantStep::MahallaOther]);
            $this->markChosen($bot, "📍 Mahalla: ro'yxatda yo'q");
            $this->say($p, "Mahallangiz nomini yozing.\n\n<i>Masalan: Bog'ishamol</i>");

            return;
        }

        $mahalla = Mahalla::query()->active()->where('region_id', $p->region_id)->find((int) $id);
        if ($mahalla === null) {
            $this->askMahalla($p);

            return;
        }

        $this->chooseMahalla($p, $mahalla);
        $this->markChosen($bot, '🏘 Mahalla: <b>'.e($mahalla->name).'</b>');
        $this->askAddress($p);
    }

    public function handleFootballClubChoice(Nutgram $bot, string $answer): void
    {
        $bot->answerCallbackQuery();
        $p = $this->participant();

        if ($p === null || $p->step !== ParticipantStep::FootballClub || ! in_array($answer, ['yes', 'no'], true)) {
            return;
        }

        $this->markChosen($bot, '⚽ Futbol to\'garagi: <b>'.($answer === 'yes' ? 'Ha' : 'Yo\'q').'</b>');

        if ($answer === 'yes') {
            $p->update(['attends_football_club' => true, 'step' => ParticipantStep::FootballClubName]);
            $this->say($p, "Qaysi <b>futbol to'garagi yoki maktabiga</b> borasiz? Nomini yozing.\n\n<i>Masalan: «Dinamo» bolalar futbol maktabi</i>");

            return;
        }

        $p->update(['attends_football_club' => false, 'football_club' => null, 'step' => ParticipantStep::Disability]);
        $this->askDisability($p);
    }

    public function handleDisabilityChoice(Nutgram $bot, string $answer): void
    {
        $bot->answerCallbackQuery();
        $p = $this->participant();

        if ($p === null || $p->step !== ParticipantStep::Disability || ! in_array($answer, ['yes', 'no'], true)) {
            return;
        }

        $this->markChosen($bot, '♿ Nogironlik: <b>'.($answer === 'yes' ? 'Ha' : 'Yo\'q').'</b>');

        if ($answer === 'yes') {
            $p->update(['has_disability' => true, 'step' => ParticipantStep::DisabilityType]);
            $this->say($p, 'Nogironlik <b>turini</b> tanlang:', Keyboards::disabilityTypes());

            return;
        }

        $p->update(['has_disability' => false, 'disability_type' => null, 'step' => ParticipantStep::Photo]);
        $this->askPhoto($p);
    }

    public function handleDisabilityType(Nutgram $bot, string $index): void
    {
        $bot->answerCallbackQuery();
        $p = $this->participant();
        $type = Keyboards::DISABILITY_TYPES[(int) $index] ?? null;

        if ($p === null || $p->step !== ParticipantStep::DisabilityType || $type === null) {
            return;
        }

        if ($type === 'Boshqa') {
            $this->markChosen($bot, '♿ Nogironlik turi: <b>Boshqa</b>');
            $this->say($p, 'Nogironlik turini qisqacha yozing.');

            return;
        }

        $this->markChosen($bot, '♿ Nogironlik turi: <b>'.e($type).'</b>');
        $p->update(['disability_type' => $type, 'step' => ParticipantStep::Photo]);
        $this->askPhoto($p);
    }

    public function handleGradeChoice(Nutgram $bot, string $grade): void
    {
        $bot->answerCallbackQuery();
        $p = $this->participant();
        $grade = (int) $grade;

        if ($p === null || $p->step !== ParticipantStep::Grade || $grade < 1 || $grade > AgeGroup::MAX_GRADE) {
            return;
        }

        $p->update(['grade' => $grade, 'step' => ParticipantStep::FootballClub]);
        $this->markChosen($bot, "🎒 Sinf: <b>{$grade}-sinf</b>");
        $this->askFootballClub($p);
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
            ParticipantStep::Gender => $this->askGender($p),
            ParticipantStep::Region => $this->askRegion($p),
            ParticipantStep::Mahalla => $this->receiveMahallaSearch($p, $text),
            ParticipantStep::MahallaOther => $this->receiveMahallaOther($p, $text),
            ParticipantStep::Address => $this->receiveAddress($p, $text),
            ParticipantStep::School => $this->receiveSchool($p, $text),
            ParticipantStep::Grade => $this->askGrade($p),
            ParticipantStep::FootballClub => $this->askFootballClub($p),
            ParticipantStep::FootballClubName => $this->receiveFootballClubName($p, $text),
            ParticipantStep::Disability => $this->askDisability($p),
            ParticipantStep::DisabilityType => $this->receiveDisabilityType($p, $text),
            ParticipantStep::Photo => $this->receivePhoto($p, $message),
            ParticipantStep::Phone => $this->receivePhone($p, $message),
            // Eski SMS qadamida qolganlar (SMS olib tashlangan): raqam bor bo'lsa — yakunlash
            ParticipantStep::SmsCode => $p->phone ? $this->completeRegistration($p) : $this->receivePhone($p, $message),
            default => null,
        };
    }

    private function askCurrentStep(Participant $p): void
    {
        match ($p->step) {
            ParticipantStep::FullName => $this->askFullName($p),
            ParticipantStep::BirthYear => $this->askBirthYear($p),
            ParticipantStep::Gender => $this->askGender($p),
            ParticipantStep::Region => $this->askRegion($p),
            ParticipantStep::Mahalla => $this->askMahalla($p),
            ParticipantStep::MahallaOther => $this->say($p, 'Mahallangiz nomini yozing.'),
            ParticipantStep::Address => $this->askAddress($p),
            ParticipantStep::School => $this->askSchool($p),
            ParticipantStep::Grade => $this->askGrade($p),
            ParticipantStep::FootballClub => $this->askFootballClub($p),
            ParticipantStep::FootballClubName => $this->say($p, "Futbol to'garagi yoki maktabingiz nomini yozing."),
            ParticipantStep::Disability => $this->askDisability($p),
            ParticipantStep::DisabilityType => $this->say($p, 'Nogironlik <b>turini</b> tanlang yoki yozing:', Keyboards::disabilityTypes()),
            ParticipantStep::Photo => $this->askPhoto($p),
            ParticipantStep::Phone => $this->askPhone($p),
            default => null,
        };
    }

    private function askFullName(Participant $p): void
    {
        $this->say($p, "<b>1/12.</b> <b>Familiya, ism va otangizning ismini</b> yozing.\n\n<i>Masalan: Valiyev Ali Akmal o'g'li</i>", Keyboards::remove());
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
        $this->say($p, "<b>2/12.</b> <b>Tug'ilgan yilingizni</b> yozing.\n\n<i>Masalan: 2012</i>");
    }

    private function receiveBirthYear(Participant $p, string $text): void
    {
        [$min, $max] = $this->birthYearRange();
        $year = preg_match('/^\d{4}$/', $text) ? (int) $text : 0;

        if ($year < $min || $year > $max) {
            $this->say($p, "Tug'ilgan yil {$min}–{$max} oralig'ida, 4 ta raqam bilan yozilishi kerak. <i>Masalan: 2012</i>");

            return;
        }

        $p->update(['birth_year' => $year, 'step' => ParticipantStep::Gender]);
        $this->askGender($p);
    }

    private function askGender(Participant $p): void
    {
        $this->say($p, '<b>3/12.</b> <b>Jinsingizni</b> tanlang:', Keyboards::gender());
    }

    private function askRegion(Participant $p): void
    {
        $keyboard = Keyboards::regions();

        if ($keyboard === null) {
            $this->say($p, "Hududlar ro'yxati hali kiritilmagan. Birozdan so'ng /start buyrug'ini yuboring.");

            return;
        }

        $this->say($p, '<b>4/12.</b> <b>Tuman yoki shahringizni</b> tanlang:', $keyboard);
    }

    private function askMahalla(Participant $p): void
    {
        $region = $p->region;

        if ($region === null) {
            $p->update(['step' => ParticipantStep::Region]);
            $this->askRegion($p);

            return;
        }

        if (! $region->mahallas()->active()->exists()) {
            $p->update(['step' => ParticipantStep::MahallaOther]);
            $this->say($p, "<b>5/12.</b> <b>Mahallangiz nomini</b> yozing.\n\n<i>Masalan: Bog'ishamol</i>");

            return;
        }

        $this->say(
            $p,
            "<b>5/12.</b> <b>Mahallangizni</b> tanlang.\n\n🔎 Tezroq topish uchun mahalla nomining bir qismini yozing. <i>Masalan: Navoiy</i>",
            Keyboards::mahallas($region),
        );
    }

    private function receiveMahallaSearch(Participant $p, string $text): void
    {
        $region = $p->region;
        $query = $this->searchKey($text);

        if ($region === null || mb_strlen($query) < 2) {
            $this->askMahalla($p);

            return;
        }

        $matches = $region->mahallas()->active()->orderBy('name')->get(['id', 'name'])
            ->filter(fn (Mahalla $m) => str_contains($this->searchKey($m->name), $query))
            ->values();

        $exact = $matches->first(fn (Mahalla $m) => $this->searchKey($m->name) === $query);
        if ($exact !== null || $matches->count() === 1) {
            $mahalla = $exact ?? $matches->first();
            $this->chooseMahalla($p, $mahalla);
            $this->say($p, '🏘 Mahalla: <b>'.e($mahalla->name).'</b>');
            $this->askAddress($p);

            return;
        }

        if ($matches->isEmpty()) {
            $this->say($p, '«'.e($text)."» bo'yicha mahalla topilmadi. Boshqacha yozib ko'ring yoki ro'yxatdan tanlang:", Keyboards::mahallas($region));

            return;
        }

        $this->say($p, "Topilgan mahallalar ({$matches->count()} ta). Keraklisini tanlang:", Keyboards::mahallas($region, list: $matches));
    }

    private function receiveMahallaOther(Participant $p, string $text): void
    {
        if (mb_strlen($text) < 2 || mb_strlen($text) > 150 || str_starts_with($text, '/')) {
            $this->say($p, 'Mahalla nomini yozing (2–150 belgi).');

            return;
        }

        $p->update(['mahalla_id' => null, 'mahalla_name' => $text, 'step' => ParticipantStep::Address]);
        $this->askAddress($p);
    }

    private function chooseMahalla(Participant $p, Mahalla $mahalla): void
    {
        $p->update(['mahalla_id' => $mahalla->id, 'mahalla_name' => $mahalla->name, 'step' => ParticipantStep::Address]);
    }

    /** Qidiruv uchun: kichik harf, apostrof/tire/bo'shliqlarsiz. */
    private function searchKey(string $value): string
    {
        return (string) preg_replace("/[\s'‘’ʻʼ`\-.\"«»“”]+/u", '', mb_strtolower($value));
    }

    private function askAddress(Participant $p): void
    {
        $this->say($p, "<b>6/12.</b> <b>Ko'cha nomi va uy raqamini</b> yozing (100 belgigacha).\n\n<i>Masalan: Navoiy ko'chasi, 15-uy</i>");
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
        $this->say($p, "<b>7/12.</b> O'qiyotgan <b>maktabingiz raqamini</b> yozing.\n\n<i>Masalan: 12</i>");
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
        $this->say($p, "<b>8/12.</b> <b>Nechanchi sinfda</b> o'qiysiz?", Keyboards::grades());
    }

    private function askFootballClub(Participant $p): void
    {
        $this->say($p, "<b>9/12.</b> <b>Futbol to'garagi yoki futbol maktabiga</b> borasizmi?", Keyboards::yesNo('club'));
    }

    private function receiveFootballClubName(Participant $p, string $text): void
    {
        if (mb_strlen($text) < 2 || mb_strlen($text) > 150 || str_starts_with($text, '/')) {
            $this->say($p, "To'garak yoki maktab nomini yozing (2–150 belgi).");

            return;
        }

        $p->update(['football_club' => $text, 'step' => ParticipantStep::Disability]);
        $this->askDisability($p);
    }

    private function askDisability(Participant $p): void
    {
        $this->say($p, '<b>10/12.</b> <b>Nogironligingiz</b> bormi?', Keyboards::yesNo('disability'));
    }

    private function receiveDisabilityType(Participant $p, string $text): void
    {
        if (mb_strlen($text) < 2 || mb_strlen($text) > 150 || str_starts_with($text, '/')) {
            $this->say($p, 'Nogironlik turini tanlang yoki qisqacha yozing:', Keyboards::disabilityTypes());

            return;
        }

        $p->update(['disability_type' => $text, 'step' => ParticipantStep::Photo]);
        $this->askPhoto($p);
    }

    private function askPhoto(Participant $p): void
    {
        $this->say(
            $p,
            "<b>11/12.</b> 📸 <b>Yuzingiz aniq ko'rinadigan rasmingizni</b> yuboring (selfi).\n\nRasm faqat tashkilotchilarga ko'rinadi, hakamlarga ko'rsatilmaydi.",
            Keyboards::remove(),
        );
    }

    private function receivePhoto(Participant $p, Message $message): void
    {
        $fileId = null;

        if ($message->photo) {
            $fileId = end($message->photo)->file_id; // eng katta o'lcham
        } elseif ($message->document && str_starts_with((string) $message->document->mime_type, 'image/')) {
            $fileId = $message->document->file_id;
        }

        if ($fileId === null) {
            $this->say($p, '📸 Iltimos, <b>rasm</b> yuboring: kamera yoki galereyadan.');

            return;
        }

        $p->update(['photo_file_id' => $fileId, 'photo_path' => null, 'step' => ParticipantStep::Phone]);
        DownloadParticipantPhoto::dispatch($p->id);
        $this->askPhone($p);
    }

    private function askPhone(Participant $p): void
    {
        $this->say(
            $p,
            "<b>12/12.</b> <b>Aloqa uchun telefon raqam</b> yuboring — o'zingizning yoki ota-onangizning raqami.\n\nPastdagi tugmani bosing yoki raqamni yozing.",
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

        // O'z kontaktini tugma orqali ulashsa, raqam Telegram tomonidan tasdiqlangan hisoblanadi.
        $contact = $message->contact;
        $ownContact = $contact !== null && $contact->user_id !== null && $contact->user_id === $message->from?->id;

        $p->update(['phone' => $phone, 'phone_verified_at' => $ownContact ? now() : null]);
        $this->completeRegistration($p);
    }

    private function completeRegistration(Participant $p): void
    {
        $this->assignPublicId($p);
        $p->update(['step' => ParticipantStep::Menu, 'registered_at' => now()]);
        ActivityLog::record('participant', $p->id, 'registered', $p);

        // Tabrik xabari yo'q: darhol birinchi topshiriq (asosiy menyu bilan) keladi.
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
