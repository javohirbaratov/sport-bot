<?php

namespace Tests\Feature\Bot;

use App\Enums\Gender;
use App\Enums\ParticipantStep;
use App\Enums\SubmissionStatus;
use App\Jobs\DownloadParticipantPhoto;
use App\Jobs\DownloadSubmissionVideo;
use App\Models\Appeal;
use App\Models\Mahalla;
use App\Models\Participant;
use App\Models\Region;
use App\Models\Stage;
use App\Models\Submission;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Types\Chat\Chat;
use SergiX44\Nutgram\Telegram\Types\User\User;
use SergiX44\Nutgram\Testing\FakeNutgram;
use Tests\TestCase;

class BotFlowTest extends TestCase
{
    use RefreshDatabase;

    private const USER_ID = 555001;

    private FakeNutgram $bot;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();

        /** @var FakeNutgram $bot */
        $bot = app(Nutgram::class);
        $this->bot = $bot;
        $this->bot->setCommonUser(User::make(id: self::USER_ID, is_bot: false, first_name: 'Ali', username: 'alivali'));
        $this->bot->setCommonChat(Chat::make(id: self::USER_ID, type: 'private'));
    }

    private function p(): Participant
    {
        return Participant::query()->where('telegram_id', self::USER_ID)->firstOrFail();
    }

    private function videoMessage(int $size = 5_000_000): array
    {
        return ['video' => [
            'file_id' => 'FILE_'.uniqid(), 'file_unique_id' => 'UNIQ_'.uniqid(),
            'width' => 720, 'height' => 1280, 'duration' => 12, 'mime_type' => 'video/mp4', 'file_size' => $size,
        ]];
    }

    private function registered(): Participant
    {
        return Participant::query()->create([
            'telegram_id' => self::USER_ID, 'chat_id' => self::USER_ID, 'step' => ParticipantStep::Menu,
            'last_name' => 'Valiyev', 'first_name' => 'Ali', 'patronymic' => "Akmal o'g'li", 'phone' => '998901234567',
            'registered_at' => now(), 'phone_verified_at' => now(),
        ])->forceFill(['public_id' => 10001]);
    }

    public function test_full_registration_assigns_id_and_sends_first_task(): void
    {
        $region = Region::query()->create(['name' => 'Urgut tumani', 'type' => 'district']);
        $mahalla = Mahalla::query()->create(['region_id' => $region->id, 'name' => "Bog'ishamol"]);
        Mahalla::query()->create(['region_id' => $region->id, 'name' => 'Alisher Navoiy']);
        Mahalla::query()->create(['region_id' => $region->id, 'name' => 'Navoiy']);
        $stage = Stage::query()->create(['number' => 1, 'title' => 'Asosiy texnika', 'is_open' => true]);
        $task = Task::query()->create(['stage_id' => $stage->id, 'title' => 'Jonglyorlik', 'description' => "To'pni o'ynating"]);

        $this->bot->hearText('/start')->reply();
        $this->assertSame(ParticipantStep::FullName, $this->p()->step);

        $this->bot->hearText('Valiyev')->reply(); // to'liq emas
        $this->assertSame(ParticipantStep::FullName, $this->p()->step);

        $this->bot->hearText("valiyev ALI akmal o'g'li")->reply();
        $p = $this->p();
        $this->assertSame('Valiyev', $p->last_name);
        $this->assertSame('Ali', $p->first_name);
        $this->assertSame("Akmal O'g'li", $p->patronymic);

        $this->bot->hearText('1990')->reply(); // yosh chegarasidan tashqarida
        $this->assertSame(ParticipantStep::BirthYear, $this->p()->step);
        $this->bot->hearText((string) (now()->year - 12))->reply();
        $this->assertSame(ParticipantStep::Gender, $this->p()->step);

        $this->bot->hearCallbackQueryData('gender:female')->reply();
        $this->assertSame(Gender::Female, $this->p()->gender);
        $this->assertSame(ParticipantStep::Region, $this->p()->step);

        $this->bot->hearCallbackQueryData('region:'.$region->id)->reply();
        $this->assertSame($region->id, $this->p()->region_id);
        $this->assertSame(ParticipantStep::Mahalla, $this->p()->step);

        // Qidiruv: bir nechta mos — tanlash so'raladi; aniq nom — darhol tanlanadi
        $this->bot->hearText('navo')->reply(); // 2 ta mos: Navoiy, Alisher Navoiy
        $this->assertSame(ParticipantStep::Mahalla, $this->p()->step);
        $this->bot->hearText("bog'ishamol")->reply();
        $this->assertSame($mahalla->id, $this->p()->mahalla_id);
        $this->assertSame("Bog'ishamol", $this->p()->mahalla_name);
        $this->assertSame(ParticipantStep::Address, $this->p()->step);

        $this->bot->hearText(str_repeat('a', 101))->reply(); // 100 belgidan uzun
        $this->assertSame(ParticipantStep::Address, $this->p()->step);
        $this->bot->hearText("Navoiy ko'chasi, 15-uy")->reply();

        $this->bot->hearText('12-maktab')->reply();
        $this->assertSame('12', $this->p()->school);

        $this->bot->hearCallbackQueryData('grade:10')->reply(); // 10–11-sinf yo'q
        $this->assertNull($this->p()->grade);
        $this->bot->hearCallbackQueryData('grade:7')->reply();
        $this->assertSame(7, $this->p()->grade);
        $this->assertSame(4, $this->p()->age_group); // 7–9-sinf

        $this->bot->hearCallbackQueryData('club:yes')->reply();
        $this->assertSame(ParticipantStep::FootballClubName, $this->p()->step);
        $this->bot->hearText('Dinamo BFM')->reply();
        $this->assertTrue($this->p()->attends_football_club);
        $this->assertSame('Dinamo BFM', $this->p()->football_club);

        $this->bot->hearCallbackQueryData('disability:yes')->reply();
        $this->bot->hearCallbackQueryData('distype:4')->reply(); // "Boshqa" → o'zi yozadi
        $this->assertSame(ParticipantStep::DisabilityType, $this->p()->step);
        $this->bot->hearText('Yurak kasalligi')->reply();
        $this->assertTrue($this->p()->has_disability);
        $this->assertSame('Yurak kasalligi', $this->p()->disability_type);
        $this->assertNotSame('Yurak kasalligi', \DB::table('participants')->value('disability_type')); // shifrlangan

        $this->bot->hearText('salom')->reply(); // rasm emas
        $this->assertSame(ParticipantStep::Photo, $this->p()->step);
        $this->bot->hearMessage(['photo' => [
            ['file_id' => 'SMALL', 'file_unique_id' => 'S1', 'width' => 90, 'height' => 90],
            ['file_id' => 'BIG', 'file_unique_id' => 'B1', 'width' => 1280, 'height' => 1280],
        ]])->reply();
        $this->assertSame('BIG', $this->p()->photo_file_id);
        Queue::assertPushed(DownloadParticipantPhoto::class);
        $this->assertSame(ParticipantStep::Phone, $this->p()->step);

        $this->bot->hearText('12345')->reply(); // noto'g'ri raqam
        $this->assertSame(ParticipantStep::Phone, $this->p()->step);
        // SMS kod yo'q: raqam yuborilishi bilan ro'yxatdan o'tish tugaydi
        $this->bot->hearText('+998 90 123-45-67')->reply();
        $this->assertSame('998901234567', $this->p()->phone);
        $this->assertNull($this->p()->phone_verified_at); // qo'lda yozilgan raqam
        // Tabrik xabari yuborilmaydi: darhol topshiriq keladi
        $this->bot->assertRaw(fn ($request) => ! str_contains((string) $request->getBody(), 'muvaffaqiyatli'));
        $p = $this->p();
        $this->assertSame(10001, $p->public_id);
        $this->assertNotNull($p->registered_at);
        $this->assertSame(ParticipantStep::Menu, $p->step);
        $this->assertSame($task->id, $p->current_task_id);

        // Shaxsiy ma'lumotlar bazada shifrlangan
        $raw = \DB::table('participants')->where('id', $p->id)->value('last_name');
        $this->assertNotSame('Valiyev', $raw);
    }

    public function test_second_participant_gets_next_id(): void
    {
        Participant::query()->create(['telegram_id' => 1, 'chat_id' => 1])->forceFill(['public_id' => 10001])->save();
        Participant::query()->create([
            'telegram_id' => self::USER_ID, 'chat_id' => self::USER_ID, 'step' => ParticipantStep::Phone,
        ]);

        // O'z kontaktini tugma orqali ulashdi — raqam Telegram tasdiqlagan
        $this->bot->hearMessage(['contact' => ['phone_number' => '998901234567', 'first_name' => 'Ali', 'user_id' => self::USER_ID]])->reply();

        $this->assertSame(10002, $this->p()->public_id);
        $this->assertNotNull($this->p()->phone_verified_at);
    }

    public function test_video_flow_across_stages_and_closed_stage(): void
    {
        $s1 = Stage::query()->create(['number' => 1, 'title' => 'Texnika', 'is_open' => true]);
        $s2 = Stage::query()->create(['number' => 2, 'title' => 'Tezlik', 'is_open' => false]);
        $t1 = Task::query()->create(['stage_id' => $s1->id, 'title' => 'T1', 'description' => 'D']);
        $t2 = Task::query()->create(['stage_id' => $s2->id, 'title' => 'T2', 'description' => 'D']);
        $p = $this->registered();
        $p->forceFill(['current_task_id' => $t1->id])->save();

        $this->bot->hearMessage($this->videoMessage(25 * 1024 * 1024))->reply();
        $this->assertSame(0, Submission::query()->count());

        $this->bot->hearMessage($this->videoMessage())->reply();
        $this->assertSame(1, Submission::query()->where('task_id', $t1->id)->count());
        Queue::assertPushed(DownloadSubmissionVideo::class);
        $this->assertNull($this->p()->current_task_id); // 2-bosqich yopiq

        // Yopiq bosqichga video qabul qilinmaydi
        $this->bot->hearMessage($this->videoMessage())->reply();
        $this->assertSame(1, Submission::query()->count());

        $s2->update(['is_open' => true]);
        $this->bot->hearText('📝 Topshiriqlar')->reply();
        $this->assertSame($t2->id, $this->p()->current_task_id);
    }

    public function test_returned_video_can_be_resubmitted(): void
    {
        $stage = Stage::query()->create(['number' => 1, 'title' => 'Texnika', 'is_open' => true]);
        $task = Task::query()->create(['stage_id' => $stage->id, 'title' => 'T1', 'description' => 'D']);
        $p = $this->registered();
        $p->save();
        $sub = Submission::query()->create([
            'participant_id' => $p->id, 'task_id' => $task->id, 'file_id' => 'OLD', 'file_unique_id' => 'OLD', 'status' => SubmissionStatus::Returned,
        ]);

        $this->bot->hearMessage($this->videoMessage())->reply();

        $sub->refresh();
        $this->assertSame(SubmissionStatus::Pending, $sub->status);
        $this->assertNotSame('OLD', $sub->file_id);
    }

    public function test_results_and_appeal(): void
    {
        $p = $this->registered();
        $p->save();

        $this->bot->hearText('📊 Natijalarim')->reply()->assertReply('sendMessage');

        $this->bot->hearText('✉️ Apellyatsiya')->reply();
        $this->bot->hearCallbackQueryData('appeal:write')->reply();
        $this->assertSame(ParticipantStep::Appeal, $this->p()->step);

        $this->bot->hearText('qisqa')->reply();
        $this->assertSame(0, Appeal::query()->count());

        $this->bot->hearText("2-mashqdagi ballim adolatsiz qo'yilgan deb o'ylayman")->reply();
        $appeal = Appeal::query()->firstOrFail();
        $this->assertSame(ParticipantStep::Menu, $this->p()->step);
        $this->assertTrue($appeal->due_at->isFuture());
    }

    public function test_mahalla_free_text_when_list_missing_or_not_found(): void
    {
        $empty = Region::query()->create(['name' => "Qo'shrabot tumani", 'type' => 'district']);
        Participant::query()->create(['telegram_id' => self::USER_ID, 'chat_id' => self::USER_ID, 'step' => ParticipantStep::Region]);

        $this->bot->hearCallbackQueryData('region:'.$empty->id)->reply();
        $this->assertSame(ParticipantStep::MahallaOther, $this->p()->step);
        $this->bot->hearText('Yangi hayot')->reply();
        $this->assertNull($this->p()->mahalla_id);
        $this->assertSame('Yangi hayot', $this->p()->mahalla_name);

        $full = Region::query()->create(['name' => 'Urgut tumani', 'type' => 'district']);
        Mahalla::query()->create(['region_id' => $full->id, 'name' => 'Navoiy']);
        $this->p()->update(['step' => ParticipantStep::Region]);
        $this->bot->hearCallbackQueryData('region:'.$full->id)->reply();
        $this->bot->hearCallbackQueryData('mahalla:other')->reply();
        $this->bot->hearText('Chorbog')->reply();
        $this->assertSame('Chorbog', $this->p()->mahalla_name);
        $this->assertSame(ParticipantStep::Address, $this->p()->step);
    }
}
