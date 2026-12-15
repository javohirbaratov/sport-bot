<?php

namespace Tests\Feature\Bot;

use App\Enums\ParticipantStep;
use App\Enums\SubmissionStatus;
use App\Jobs\DownloadSubmissionVideo;
use App\Models\Appeal;
use App\Models\Participant;
use App\Models\Region;
use App\Models\Stage;
use App\Models\Submission;
use App\Models\Task;
use App\Services\Sms\SmsSender;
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

    /** @var list<array{0: string, 1: string}> */
    public array $sms = [];

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();

        $test = $this;
        $this->app->instance(SmsSender::class, new class($test) implements SmsSender
        {
            public function __construct(private BotFlowTest $test) {}

            public function send(string $phone, string $message): void
            {
                $this->test->sms[] = [$phone, $message];
            }
        });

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

    private function lastSmsCode(): string
    {
        preg_match('/(\d{5})/', end($this->sms)[1], $m);

        return $m[1];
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
        $this->assertSame(ParticipantStep::Region, $this->p()->step);

        $this->bot->hearCallbackQueryData('region:'.$region->id)->reply();
        $this->assertSame($region->id, $this->p()->region_id);

        $this->bot->hearText(str_repeat('a', 101))->reply(); // 100 belgidan uzun
        $this->assertSame(ParticipantStep::Address, $this->p()->step);
        $this->bot->hearText("Bog'ishamol MFY, Navoiy ko'chasi")->reply();

        $this->bot->hearText('12-maktab')->reply();
        $this->assertSame('12', $this->p()->school);

        $this->bot->hearCallbackQueryData('grade:7')->reply();
        $this->assertSame(7, $this->p()->grade);

        $this->bot->hearText('12345')->reply(); // noto'g'ri raqam
        $this->assertSame(ParticipantStep::Phone, $this->p()->step);
        $this->bot->hearText('+998 90 123-45-67')->reply();
        $this->assertSame('998901234567', $this->p()->phone);
        $this->assertCount(1, $this->sms);

        $this->bot->hearText('00000')->reply();
        $this->assertNull($this->p()->registered_at);

        $this->bot->hearText($this->lastSmsCode())->reply();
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

        $this->bot->hearText('901234567')->reply();
        $this->bot->hearText($this->lastSmsCode())->reply();

        $this->assertSame(10002, $this->p()->public_id);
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

    public function test_sms_resend_is_rate_limited(): void
    {
        Participant::query()->create([
            'telegram_id' => self::USER_ID, 'chat_id' => self::USER_ID, 'step' => ParticipantStep::Phone,
        ]);

        $this->bot->hearText('901234567')->reply();
        $this->bot->hearText('🔁 Kodni qayta yuborish')->reply();

        $this->assertCount(1, $this->sms); // 60 soniya o'tmagan
    }
}
