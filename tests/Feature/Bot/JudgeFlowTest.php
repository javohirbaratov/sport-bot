<?php

namespace Tests\Feature\Bot;

use App\Enums\ParticipantStep;
use App\Enums\SubmissionStatus;
use App\Models\Judge;
use App\Models\Participant;
use App\Models\Score;
use App\Models\Stage;
use App\Models\Submission;
use App\Models\Task;
use App\Services\ScoringService;
use App\Support\Settings;
use App\Telegram\Judge\JudgeBot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use SergiX44\Nutgram\Telegram\Types\Chat\Chat;
use SergiX44\Nutgram\Telegram\Types\User\User;
use SergiX44\Nutgram\Testing\FakeNutgram;
use Tests\TestCase;

class JudgeFlowTest extends TestCase
{
    use RefreshDatabase;

    private FakeNutgram $bot;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Storage::fake('local');

        /** @var FakeNutgram $bot */
        $bot = app(JudgeBot::BINDING);
        $this->bot = $bot;
    }

    private function as(int $telegramId): void
    {
        $this->bot->setCommonUser(User::make(id: $telegramId, is_bot: false, first_name: 'Hakam'));
        $this->bot->setCommonChat(Chat::make(id: $telegramId, type: 'private'));
    }

    private function submission(int $publicId = 10001): Submission
    {
        $stage = Stage::query()->firstOrCreate(['number' => 1], ['title' => 'Asosiy texnika', 'is_open' => true]);
        $task = Task::query()->create(['stage_id' => $stage->id, 'title' => 'Jonglyorlik', 'description' => 'Mashq']);
        $p = Participant::query()->create([
            'telegram_id' => $publicId, 'chat_id' => $publicId, 'step' => ParticipantStep::Menu, 'registered_at' => now(),
            'last_name' => 'Maxfiyev', 'first_name' => 'Sirli', 'patronymic' => 'Ota', 'school' => '77',
        ]);
        $p->forceFill(['public_id' => $publicId])->save();

        Storage::disk('local')->put("submissions/{$p->id}/v.mp4", 'video');

        return Submission::query()->create([
            'participant_id' => $p->id, 'task_id' => $task->id, 'file_id' => 'F', 'file_unique_id' => 'U',
            'video_path' => "submissions/{$p->id}/v.mp4",
        ]);
    }

    private function judge(int $telegramId, string $name = 'Hakam'): Judge
    {
        $j = Judge::query()->create(['name' => $name]);
        $j->forceFill(['telegram_id' => $telegramId, 'chat_id' => $telegramId, 'joined_at' => now(), 'approved_at' => now()])->save();

        return $j;
    }

    public function test_judge_registers_with_phone_and_waits_for_approval(): void
    {
        $this->as(700);

        $this->bot->hearText('/start')->reply();
        $this->assertSame(0, Judge::query()->count());
        // Ishtirokchi anketasi hakamlar botida so'ralmasligi kerak
        $this->assertSame(0, Participant::query()->count());

        // Birovning raqami qabul qilinmaydi
        $this->bot->hearMessage(['contact' => ['phone_number' => '+998901112233', 'first_name' => 'Boshqa', 'user_id' => 999]])->reply();
        $this->assertSame(0, Judge::query()->count());

        $this->bot->hearMessage(['contact' => ['phone_number' => '998901112233', 'first_name' => 'Hakam', 'user_id' => 700]])->reply();
        $judge = Judge::query()->sole();
        $this->assertSame('998901112233', $judge->phone);
        $this->assertFalse($judge->isApproved());

        // Tasdiqlanmagan hakam video ololmaydi va baho qo'yolmaydi
        $s = $this->submission();
        $this->bot->hearText('▶️ Keyingi video')->reply();
        $this->assertNull($s->fresh()->locked_by_judge_id);
        $this->assertSame('forbidden', app(ScoringService::class)->score($judge, $s->id, 5));

        $judge->forceFill(['approved_at' => now()])->save();
        $this->assertSame($s->id, app(ScoringService::class)->next($judge->fresh())?->id);
    }

    public function test_participant_handlers_are_not_loaded_on_judge_bot(): void
    {
        $this->as(701);
        $this->bot->hearText('Valiyev Ali Akmal')->reply();

        $this->assertSame(0, Participant::query()->count());
    }

    public function test_video_card_shows_only_public_id(): void
    {
        $this->submission(10001);
        $this->judge(700);
        $this->as(700);

        $this->bot->hearText('▶️ Keyingi video')->reply();

        $this->bot->assertRaw(function ($request) {
            $body = (string) $request->getBody();

            return str_contains($body, '10001') && ! str_contains($body, 'Maxfiyev') && ! str_contains($body, 'Sirli');
        });
    }

    public function test_average_of_required_judges_is_final_score(): void
    {
        Settings::put(['judges_per_submission' => 2]);
        $s = $this->submission();
        $a = $this->judge(700, 'A');
        $b = $this->judge(701, 'B');
        $c = $this->judge(702, 'C');
        $scoring = app(ScoringService::class);

        $this->assertSame($s->id, $scoring->next($a)?->id);
        $this->assertNull($scoring->next($b), 'Band qilingan video boshqa hakamga berilmaydi');

        $this->as(700);
        $this->bot->hearCallbackQueryData("score:{$s->id}:8")->reply();
        $this->assertSame(1, $s->fresh()->scores_count);

        // A ikkinchi marta baholay olmaydi
        $this->assertSame('already', $scoring->score($a, $s->id, 10));

        $this->assertSame('ok', $scoring->score($b, $s->id, 7));
        $s->refresh();
        $this->assertSame(SubmissionStatus::Scored, $s->status);
        $this->assertSame('7.50', $s->final_score);
        $this->assertSame('7.50', $s->participant->fresh()->total_score);

        // Yakunlangan videoni uchinchi hakam baholay olmaydi
        $this->assertSame('closed', $scoring->score($c, $s->id, 1));
        $this->assertNull($scoring->next($c));
        $this->assertSame(2, Score::query()->count());
    }

    public function test_score_out_of_range_and_inactive_judge(): void
    {
        $s = $this->submission();
        $j = $this->judge(700);

        $this->assertSame('invalid', app(ScoringService::class)->score($j, $s->id, 99));

        $j->update(['is_active' => false]);
        $this->as(700);
        $this->bot->hearCallbackQueryData("score:{$s->id}:5")->reply();
        $this->assertSame(0, Score::query()->count());
    }

    public function test_skip_releases_video_for_others(): void
    {
        $s = $this->submission();
        $a = $this->judge(700);
        $b = $this->judge(701);
        $scoring = app(ScoringService::class);

        $scoring->next($a);
        $scoring->skip($a, $s->id);

        $this->assertSame($s->id, $scoring->next($b)?->id);
        $this->assertNull($scoring->next($a), "O'tkazib yuborilgan video shu hakamga darhol qayta berilmaydi");
    }
}
