<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sport;
use App\Models\Submission;
use App\Models\Task;
use App\Services\SubmissionVideoStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class SubmissionController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'sport' => $request->integer('sport') ?: null,
            'task' => $request->integer('task') ?: null,
            'search' => trim((string) $request->string('search')) ?: null,
        ];

        $submissions = Submission::query()
            ->with(['participant:id,first_name,last_name,username,telegram_id,phone,study_place', 'task:id,title,sport_id', 'task.sport:id,name'])
            ->when($filters['task'], fn ($q, $id) => $q->where('task_id', $id))
            ->when($filters['sport'], fn ($q, $id) => $q->whereHas('task', fn ($t) => $t->where('sport_id', $id)))
            ->when($filters['search'], fn ($q, $term) => $q->whereHas('participant', fn ($p) => $p
                ->where('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('username', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('study_place', 'like', "%{$term}%")))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Submission $s) => self::row($s));

        return Inertia::render('submissions/index', [
            'submissions' => $submissions,
            'sports' => Sport::query()->ordered()->get(['id', 'name']),
            'tasks' => Task::query()->ordered()->get(['id', 'title', 'sport_id']),
            'filters' => $filters,
        ]);
    }

    public function show(Submission $submission): Response
    {
        $submission->load(['participant.sport:id,name', 'task.sport:id,name']);

        return Inertia::render('submissions/show', [
            'submission' => [
                ...self::row($submission),
                'file_size' => $submission->file_size,
                'duration' => $submission->duration,
                'video_url' => route('submissions.video', $submission),
                'task_description' => $submission->task->description,
            ],
            'participant' => ParticipantController::card($submission->participant),
        ]);
    }

    public function video(Submission $submission, SubmissionVideoStore $store): BinaryFileResponse
    {
        try {
            $path = $store->ensureDownloaded($submission);
        } catch (Throwable $e) {
            Log::error('Video yuklab olinmadi', ['submission_id' => $submission->id, 'error' => $e->getMessage()]);
            abort(502, "Videoni Telegram'dan olib bo'lmadi.");
        }

        // BinaryFileResponse Range so'rovlarini qo'llaydi — videoni oldinga/orqaga surish ishlaydi.
        return response()->file($path, [
            'Content-Type' => $submission->mime_type ?: 'video/mp4',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(Submission $s): array
    {
        return [
            'id' => $s->id,
            'created_at' => $s->created_at?->toIso8601String(),
            'participant' => [
                'id' => $s->participant->id,
                'name' => $s->participant->fullName(),
                'username' => $s->participant->username,
                'phone' => $s->participant->phone,
                'study_place' => $s->participant->study_place,
            ],
            'task' => [
                'id' => $s->task->id,
                'title' => $s->task->title,
                'sport' => $s->task->sport?->name,
            ],
        ];
    }
}
