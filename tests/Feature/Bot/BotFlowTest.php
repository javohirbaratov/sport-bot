<?php

namespace Tests\Feature\Bot;

use App\Enums\ParticipantStep;
use App\Jobs\DownloadSubmissionVideo;
use App\Jobs\SendNewTasksToWaitingParticipants;
use App\Models\Participant;
use App\Models\Sport;
use App\Models\Submission;
use App\Models\Task;
use App\Telegram\BotFlow;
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
        $this->bot->setCommonUser(User::make(id: self::USER_ID, is_bot: false, first_name: 'Ali', last_name: 'Valiyev', username: 'alivali'));
        $this->bot->setCommonChat(Chat::make(id: self::USER_ID, type: 'private'));
    }

    private function participant(): Participant
    {
        return Participant::query()->where('telegram_id', self::USER_ID)->firstOrFail();
    }

    private function videoMessage(int $size = 5_000_000): array
    {
        return ['video' => [
            'file_id' => 'FILE_'.uniqid(),
            'file_unique_id' => 'UNIQ_'.uniqid(),
            'width' => 720, 'height' => 1280, 'duration' => 12,
            'mime_type' => 'video/mp4', 'file_size' => $size,
        ]];
    }

    public function test_full_registration_and_task_flow(): void
    {
        $football = Sport::query()->create(['name' => 'Futbol']);
        $t1 = Task::query()->create(['sport_id' => $football->id, 'title' => 'Penalti', 'description' => '11 metrlik jarima zarbasini teping', 'position' => 0]);
        $t2 = Task::query()->create(['sport_id' => $football->id, 'title' => 'Jonglyor', 'description' => "To'pni 20 marta o'ynating", 'position' => 1]);

        // /start → kontakt so'raladi
        $this->bot->hearText('/start')->reply()
            ->assertReply('sendMessage', ['chat_id' => self::USER_ID]);
        $this->assertSame(ParticipantStep::Phone, $this->participant()->step);

        // Boshqa odamning kontakti qabul qilinmaydi
        $this->bot->hearMessage(['contact' => ['phone_number' => '998901112233', 'first_name' => 'X', 'user_id' => 999]])->reply();
        $this->assertNull($this->participant()->phone);

        // O'z kontakti
        $this->bot->hearMessage(['contact' => ['phone_number' => '998901234567', 'first_name' => 'Ali', 'user_id' => self::USER_ID]])->reply();
        $p = $this->participant();
        $this->assertSame('+998901234567', $p->phone);
        $this->assertSame(ParticipantStep::StudyPlace, $p->step);

        // O'qish joyi
        $this->bot->hearText('Samarqand 12-maktab')->reply();
        $p = $this->participant();
        $this->assertSame('Samarqand 12-maktab', $p->study_place);
        $this->assertSame(ParticipantStep::Sport, $p->step);

        // Sport tanlash → 1-topshiriq keladi
        $this->bot->hearCallbackQueryData('sport:'.$football->id)->reply();
        $p = $this->participant();
        $this->assertSame($football->id, $p->sport_id);
        $this->assertNotNull($p->registered_at);
        $this->assertSame(ParticipantStep::Task, $p->step);
        $this->assertSame($t1->id, $p->current_task_id);

        // Video o'rniga matn → qabul qilinmaydi
        $this->bot->hearText('salom')->reply();
        $this->assertSame(0, Submission::query()->count());

        // 1-video → 2-topshiriq
        $this->bot->hearMessage($this->videoMessage())->reply();
        $this->assertSame(1, Submission::query()->where('task_id', $t1->id)->count());
        $this->assertSame($t2->id, $this->participant()->current_task_id);
        Queue::assertPushed(DownloadSubmissionVideo::class);

        // 2-video → kutish holati
        $this->bot->hearMessage($this->videoMessage())->reply();
        $p = $this->participant();
        $this->assertSame(2, $p->submissions()->count());
        $this->assertSame(ParticipantStep::Waiting, $p->step);
        $this->assertNull($p->current_task_id);
    }

    public function test_too_large_video_is_rejected(): void
    {
        $sport = Sport::query()->create(['name' => 'Futbol']);
        $task = Task::query()->create(['sport_id' => $sport->id, 'title' => 'Penalti', 'description' => 'Teping']);
        Participant::query()->create([
            'telegram_id' => self::USER_ID, 'chat_id' => self::USER_ID, 'sport_id' => $sport->id,
            'step' => ParticipantStep::Task, 'current_task_id' => $task->id, 'registered_at' => now(),
        ]);

        $this->bot->hearMessage($this->videoMessage(25 * 1024 * 1024))->reply();

        $this->assertSame(0, Submission::query()->count());
        $this->assertSame($task->id, $this->participant()->current_task_id);
    }

    public function test_inactive_sport_cannot_be_chosen(): void
    {
        $sport = Sport::query()->create(['name' => 'Tennis', 'is_active' => false]);
        Participant::query()->create([
            'telegram_id' => self::USER_ID, 'chat_id' => self::USER_ID, 'step' => ParticipantStep::Sport,
            'phone' => '+998901234567', 'study_place' => 'Maktab',
        ]);

        $this->bot->hearCallbackQueryData('sport:'.$sport->id)->reply();

        $this->assertNull($this->participant()->sport_id);
    }

    public function test_waiting_participant_gets_new_task_when_admin_adds_it(): void
    {
        $sport = Sport::query()->create(['name' => 'Futbol']);
        Participant::query()->create([
            'telegram_id' => self::USER_ID, 'chat_id' => self::USER_ID, 'sport_id' => $sport->id,
            'step' => ParticipantStep::Waiting, 'registered_at' => now(),
        ]);
        $task = Task::query()->create(['sport_id' => $sport->id, 'title' => 'Yangi', 'description' => 'Matn']);

        (new SendNewTasksToWaitingParticipants($sport->id))->handle(app(BotFlow::class));

        $p = $this->participant();
        $this->assertSame(ParticipantStep::Task, $p->step);
        $this->assertSame($task->id, $p->current_task_id);
        $this->bot->assertCalled('sendMessage');
    }
}
