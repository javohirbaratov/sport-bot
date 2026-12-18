<?php

namespace Tests\Feature\Admin;

use App\Enums\AppealStatus;
use App\Enums\ParticipantStep;
use App\Enums\SubmissionStatus;
use App\Http\Middleware\EnsureTwoFactorPassed;
use App\Jobs\SendAvailableTasks;
use App\Models\Appeal;
use App\Models\DailyReport;
use App\Models\Judge;
use App\Models\Mahalla;
use App\Models\Participant;
use App\Models\Region;
use App\Models\Stage;
use App\Models\Submission;
use App\Models\Task;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $role = 'super_admin'): User
    {
        $user = User::factory()->create(['role' => $role]);
        $user->forceFill(['two_factor_secret' => (new Google2FA)->generateSecretKey(), 'two_factor_confirmed_at' => now()])->save();

        return $user;
    }

    private function login(User $user): static
    {
        return $this->actingAs($user)->withSession([EnsureTwoFactorPassed::SESSION_KEY => $user->id]);
    }

    private function data(): Submission
    {
        $region = Region::query()->create(['name' => 'Urgut tumani', 'type' => 'district']);
        $mahalla = Mahalla::query()->create(['region_id' => $region->id, 'name' => "Bog'ishamol"]);
        $stage = Stage::query()->create(['number' => 1, 'title' => 'Texnika', 'is_open' => true]);
        $task = Task::query()->create(['stage_id' => $stage->id, 'title' => 'Jonglyorlik', 'description' => 'D']);
        $p = Participant::query()->create([
            'telegram_id' => 1, 'chat_id' => 1, 'step' => ParticipantStep::Menu, 'registered_at' => now(),
            'last_name' => 'Valiyev', 'first_name' => 'Ali', 'patronymic' => 'Akmal', 'phone' => '998901234567',
            'address' => 'Navoiy ko\'chasi', 'region_id' => $region->id, 'school' => '12', 'grade' => 7, 'birth_year' => 2013,
            'gender' => 'male', 'mahalla_id' => $mahalla->id, 'mahalla_name' => $mahalla->name,
            'attends_football_club' => true, 'football_club' => 'Dinamo', 'has_disability' => true, 'disability_type' => "Ko'rish",
        ]);
        $p->forceFill(['public_id' => 10001])->save();

        return Submission::query()->create([
            'participant_id' => $p->id, 'task_id' => $task->id, 'file_id' => 'F', 'file_unique_id' => 'U',
        ]);
    }

    public function test_two_factor_is_required(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/two-factor/setup');

        $this->get('/two-factor/setup')->assertOk();
        $secret = session('two_factor_pending_secret');
        $this->post('/two-factor/setup', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/two-factor/setup', ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertRedirect('/dashboard');
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        // Yangi sessiyada kod so'raladi
        $this->flushSession();
        $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect('/two-factor/challenge');
    }

    public function test_two_factor_can_be_disabled_only_locally(): void
    {
        $user = User::factory()->create();
        config(['auth.two_factor_enabled' => false]);

        $this->app['env'] = 'local';
        $this->actingAs($user)->get('/dashboard')->assertOk();

        // Production'da sozlama e'tiborsiz: 2FA majburiy
        $this->app['env'] = 'production';
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/two-factor/setup');
    }

    public function test_guests_redirected_and_registration_disabled(): void
    {
        $this->get('/participants')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
    }

    public function test_regular_admin_never_sees_personal_data(): void
    {
        $s = $this->data();
        $admin = $this->admin('admin');

        $this->login($admin)->get('/participants')->assertInertia(fn (Assert $p) => $p
            ->component('participants/index')
            ->where('participants.data.0.display_id', '#10001')
            ->where('participants.data.0.full_name', null)
            ->where('participants.data.0.phone', null));

        $this->get("/participants/{$s->participant_id}")->assertInertia(fn (Assert $p) => $p
            ->where('participant.last_name', null)->where('participant.address', null)
            ->where('participant.has_disability', null)->where('participant.disability_type', null)
            ->where('participant.mahalla', "Bog'ishamol")->where('participant.age_group', 4));
        // Nogironlik filtri oddiy admin uchun e'tiborsiz qoldiriladi, rasm yopiq
        $this->get('/participants?disability=no')->assertInertia(fn (Assert $p) => $p->has('participants.data', 1));
        $this->get("/participants/{$s->participant_id}/photo")->assertForbidden();

        // Ism bo'yicha qidirib ID ni aniqlab bo'lmaydi
        $this->get('/participants?search=Valiyev')->assertInertia(fn (Assert $p) => $p->has('participants.data', 0));
        $this->get('/participants?search=10001')->assertInertia(fn (Assert $p) => $p->has('participants.data', 1));
    }

    public function test_super_admin_sees_and_searches_personal_data(): void
    {
        $s = $this->data();
        $this->login($this->admin());

        $this->get('/participants?search=valiyev')->assertInertia(fn (Assert $p) => $p
            ->has('participants.data', 1)
            ->where('participants.data.0.full_name', 'Valiyev Ali Akmal'));
        $this->get('/participants?search=%2B998901234567')->assertInertia(fn (Assert $p) => $p->has('participants.data', 1));
        $this->get('/participants?region='.$s->participant->region_id.'&grade=7&school=12')->assertInertia(fn (Assert $p) => $p->has('participants.data', 1));
        $this->get('/participants?grade=8')->assertInertia(fn (Assert $p) => $p->has('participants.data', 0));

        // Yangi filtrlar: yosh guruhi, jins, mahalla, to'garak, nogironlik
        $mahallaId = $s->participant->mahalla_id;
        $this->get("/participants?age_group=4&gender=male&club=yes&disability=yes&region={$s->participant->region_id}&mahalla={$mahallaId}")
            ->assertInertia(fn (Assert $p) => $p->has('participants.data', 1)->has('mahallas', 1));
        $this->get('/participants?age_group=1')->assertInertia(fn (Assert $p) => $p->has('participants.data', 0));
        $this->get('/participants?gender=female')->assertInertia(fn (Assert $p) => $p->has('participants.data', 0));
        $this->get('/participants?disability=no')->assertInertia(fn (Assert $p) => $p->has('participants.data', 0));
        $this->get("/participants/{$s->participant_id}")->assertInertia(fn (Assert $p) => $p
            ->where('participant.disability_type', "Ko'rish")->where('participant.football_club', 'Dinamo'));
    }

    public function test_mahallas_crud_and_excel_import(): void
    {
        $s = $this->data();
        $region = $s->participant->region;
        $this->login($this->admin());

        $this->get('/mahallas')->assertInertia(fn (Assert $p) => $p->component('mahallas/index')->has('mahallas.data', 1));
        $this->post('/mahallas', ['region_id' => $region->id, 'name' => 'Navoiy', 'is_active' => true])->assertSessionHasNoErrors();
        $this->post('/mahallas', ['region_id' => $region->id, 'name' => 'Navoiy', 'is_active' => true])->assertSessionHasErrors('name');

        // Ishtirokchisi bor mahalla o'chirilmaydi
        $this->delete('/mahallas/'.$s->participant->mahalla_id)->assertSessionHas('error');
        $this->assertSame(2, Mahalla::query()->count());

        $path = tempnam(sys_get_temp_dir(), 'mah').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        foreach ([['Tuman', 'Mahalla'], ['Urgut tumani', 'Chorbog'], ['urgut tumani', 'navoiy'], ['Noma\'lum tuman', 'X']] as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        $this->post('/mahallas/import', ['file' => new UploadedFile($path, 'm.xlsx', null, null, true)])
            ->assertSessionHas('error', fn ($m) => str_contains($m, '1 ta yangi') && str_contains($m, "Noma'lum tuman"));
        $this->assertTrue(Mahalla::query()->where('name', 'Chorbog')->exists());
        $this->assertSame(3, Mahalla::query()->count());
    }

    public function test_statistics_and_daily_report(): void
    {
        Storage::fake('local');
        $s = $this->data();
        $this->login($this->admin('admin')); // oddiy admin ham ko'radi: faqat sonlar

        $this->get('/statistics')->assertInertia(fn (Assert $p) => $p
            ->component('statistics/index')
            ->where('stats.totals.total', 1)
            ->where('stats.totals.today', 1)
            ->where('stats.totals.male', 1)
            ->where('stats.totals.groups.4', 1)
            ->where('stats.regions.0.mahallas.0.name', "Bog'ishamol"));

        $this->post('/statistics/reports')->assertSessionHas('success');
        $report = DailyReport::query()->sole();
        $this->assertSame(1, $report->totals['total']);
        Storage::disk('local')->assertExists($report->file_path);
        $this->get("/statistics/reports/{$report->id}")->assertOk();

        // Buyruq ham ishlaydi (chat sozlanmagan — yuborilmaydi)
        $this->artisan('reports:daily')->expectsOutputToContain('Hisobot tayyor')->assertSuccessful();
        $this->assertSame(1, DailyReport::query()->count());
    }

    public function test_pages_render(): void
    {
        $s = $this->data();
        Appeal::query()->create(['participant_id' => $s->participant_id, 'message' => 'Adolatsiz baho', 'due_at' => now()->subDay()]);
        Judge::query()->create(['name' => 'Karimov']);
        $this->login($this->admin());

        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->component('dashboard')->where('stats.participants', 1)->where('stats.appeals_overdue', 1));
        $this->get('/submissions')->assertInertia(fn (Assert $p) => $p->component('submissions/index')->has('submissions.data', 1));
        $this->get("/submissions/{$s->id}")->assertInertia(fn (Assert $p) => $p->component('submissions/show'));
        $this->get('/stages')->assertInertia(fn (Assert $p) => $p->component('stages/index')->has('stages', 1));
        $this->get('/judges')->assertInertia(fn (Assert $p) => $p->component('judges/index')->has('pending', 1));
        $this->get('/appeals?status=overdue')->assertInertia(fn (Assert $p) => $p->component('appeals/index')->has('appeals.data', 1));
        $this->get('/regions')->assertInertia(fn (Assert $p) => $p->component('regions/index'));
        $this->get('/platform-settings')->assertInertia(fn (Assert $p) => $p->component('platform-settings'));
    }

    public function test_return_video_for_reupload(): void
    {
        $s = $this->data();
        $s->forceFill(['status' => SubmissionStatus::Scored, 'final_score' => 8, 'scores_count' => 3])->save();
        $s->participant->recalculateTotal();
        $this->login($this->admin('admin'));

        $this->post("/submissions/{$s->id}/return", ['reason' => 'Video xira, mashq ko\'rinmaydi'])->assertSessionHasNoErrors();

        $s->refresh();
        $this->assertSame(SubmissionStatus::Returned, $s->status);
        $this->assertSame('0.00', $s->participant->total_score);
    }

    public function test_opening_stage_sends_tasks(): void
    {
        Queue::fake();
        $stage = Stage::query()->create(['number' => 2, 'title' => 'Tezlik', 'is_open' => false]);
        $this->login($this->admin());

        $this->put("/stages/{$stage->id}", ['title' => 'Tezlik', 'description' => null, 'is_open' => true])->assertSessionHasNoErrors();

        Queue::assertPushed(SendAvailableTasks::class);
    }

    public function test_judge_request_approve_and_reject(): void
    {
        $pending = Judge::query()->create(['name' => 'Telegram Ism']);
        $pending->forceFill(['telegram_id' => 700, 'chat_id' => 700, 'phone' => '998901112233'])->save();
        $other = Judge::query()->create(['name' => 'Notanish']);
        $other->forceFill(['telegram_id' => 701, 'chat_id' => 701, 'phone' => '998909998877'])->save();
        $this->login($this->admin('admin'));

        $this->get('/judges')->assertInertia(fn (Assert $p) => $p->has('pending', 2)->has('judges', 0)->where('pendingJudges', 2));

        $this->post("/judges/{$pending->id}/approve", ['name' => 'Karimov Anvar'])->assertSessionHasNoErrors();
        $pending->refresh();
        $this->assertTrue($pending->canJudge());
        $this->assertSame('Karimov Anvar', $pending->name);

        $this->post("/judges/{$other->id}/reject")->assertSessionHasNoErrors();
        $this->assertNull($other->fresh());

        $this->put("/judges/{$pending->id}", ['name' => 'Karimov Anvar', 'is_active' => false]);
        $this->assertFalse($pending->fresh()->canJudge());
    }

    public function test_appeal_answer(): void
    {
        $s = $this->data();
        $appeal = Appeal::query()->create(['participant_id' => $s->participant_id, 'message' => 'Adolatsiz', 'due_at' => now()->addDays(3)]);
        $this->login($this->admin('admin'));

        $this->post("/appeals/{$appeal->id}/answer", ['answer' => "Videongiz qayta ko'rib chiqildi, baho to'g'ri."])->assertSessionHasNoErrors();

        $this->assertSame(AppealStatus::Answered, $appeal->fresh()->status);
    }

    public function test_settings_and_exports(): void
    {
        $this->data();
        $this->login($this->admin());

        $this->put('/platform-settings', [
            'score_min' => 1, 'score_max' => 10, 'judges_per_submission' => 3,
            'contact_usernames' => ['@seleksiya_admin'], 'appeal_text' => 'Matn', 'welcome_text' => 'Salom',
            'report_time' => '19:30', 'report_chat_id' => '-1001234567890',
        ])->assertSessionHasNoErrors();
        $this->assertSame('19:30', Settings::get('report_time'));
        $this->assertSame(['seleksiya_admin'], Settings::get('contact_usernames'));

        $this->put('/platform-settings', [
            'score_min' => 5, 'score_max' => 3, 'judges_per_submission' => 3,
            'contact_usernames' => [], 'appeal_text' => 'Matn', 'welcome_text' => 'Salom',
            'report_time' => '25:00', 'report_chat_id' => 'abc',
        ])->assertSessionHasErrors(['score_max', 'report_time', 'report_chat_id']);

        $excel = $this->get('/participants/export/excel');
        $excel->assertOk();
        $this->assertStringStartsWith('PK', $excel->streamedContent()); // xlsx = zip

        $this->get('/participants/export/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
