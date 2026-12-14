<?php

namespace Tests\Feature\Admin;

use App\Enums\ParticipantStep;
use App\Jobs\SendNewTasksToWaitingParticipants;
use App\Models\Participant;
use App\Models\Sport;
use App\Models\Submission;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    private function submission(): Submission
    {
        $sport = Sport::query()->create(['name' => 'Futbol']);
        $task = Task::query()->create(['sport_id' => $sport->id, 'title' => 'Penalti', 'description' => 'Teping']);
        $participant = Participant::query()->create([
            'telegram_id' => 1, 'chat_id' => 1, 'first_name' => 'Ali', 'phone' => '+998901234567',
            'study_place' => '12-maktab', 'sport_id' => $sport->id, 'step' => ParticipantStep::Waiting, 'registered_at' => now(),
        ]);

        return Submission::query()->create([
            'participant_id' => $participant->id, 'task_id' => $task->id,
            'file_id' => 'F', 'file_unique_id' => 'U', 'mime_type' => 'video/mp4',
        ]);
    }

    public function test_guests_are_redirected_and_registration_is_disabled(): void
    {
        $this->get('/submissions')->assertRedirect('/login');
        $this->get('/register')->assertNotFound();
    }

    public function test_pages_render(): void
    {
        $s = $this->submission();
        $this->actingAs($this->admin());

        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->component('dashboard')->where('stats.submissions', 1));
        $this->get('/sports')->assertInertia(fn (Assert $p) => $p->component('sports/index')->has('sports', 1));
        $this->get('/tasks')->assertInertia(fn (Assert $p) => $p->component('tasks/index')->has('tasks', 1));
        $this->get('/submissions?search=Ali')->assertInertia(fn (Assert $p) => $p->component('submissions/index')->has('submissions.data', 1));
        $this->get('/submissions?search=yoq')->assertInertia(fn (Assert $p) => $p->has('submissions.data', 0));
        $this->get("/submissions/{$s->id}")->assertInertia(fn (Assert $p) => $p->component('submissions/show')->where('participant.phone', '+998901234567'));
        $this->get('/participants')->assertInertia(fn (Assert $p) => $p->component('participants/index')->has('participants.data', 1));
        $this->get("/participants/{$s->participant_id}")->assertInertia(fn (Assert $p) => $p->component('participants/show')->has('submissions', 1));
    }

    public function test_sport_crud_and_delete_guard(): void
    {
        $this->actingAs($this->admin());

        $this->post('/sports', ['name' => 'Kurash', 'is_active' => true, 'position' => 1])->assertSessionHasNoErrors();
        $sport = Sport::query()->where('name', 'Kurash')->firstOrFail();

        $this->post('/sports', ['name' => 'Kurash', 'is_active' => true, 'position' => 1])->assertSessionHasErrors('name');
        $this->put("/sports/{$sport->id}", ['name' => 'Kurash', 'is_active' => false, 'position' => 2])->assertSessionHasNoErrors();
        $this->assertFalse($sport->fresh()->is_active);

        Task::query()->create(['sport_id' => $sport->id, 'title' => 'T', 'description' => 'D']);
        $this->delete("/sports/{$sport->id}")->assertSessionHas('error');
        $this->assertModelExists($sport);
    }

    public function test_creating_active_task_notifies_waiting_participants(): void
    {
        Queue::fake();
        $sport = Sport::query()->create(['name' => 'Futbol']);
        $this->actingAs($this->admin());

        $this->post('/tasks', [
            'sport_id' => $sport->id, 'title' => 'Penalti', 'description' => '11 metrlik jarima zarbasini teping',
            'position' => 0, 'is_active' => true,
        ])->assertSessionHasNoErrors();

        Queue::assertPushed(SendNewTasksToWaitingParticipants::class, fn ($job) => $job->sportId === $sport->id);
    }

    public function test_task_with_submissions_cannot_be_deleted(): void
    {
        $s = $this->submission();
        $this->actingAs($this->admin());

        $this->delete("/tasks/{$s->task_id}")->assertSessionHas('error');
        $this->assertModelExists($s->task);
    }

    public function test_video_is_streamed_from_local_storage(): void
    {
        Storage::fake('local');
        $s = $this->submission();
        Storage::disk('local')->put('submissions/1/1.mp4', 'fake-video-bytes');
        $s->update(['video_path' => 'submissions/1/1.mp4']);

        $this->actingAs($this->admin())
            ->get("/submissions/{$s->id}/video")
            ->assertOk()
            ->assertHeader('Content-Type', 'video/mp4');
    }
}
