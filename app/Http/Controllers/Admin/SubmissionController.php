<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\ParticipantPresenter;
use App\Models\ActivityLog;
use App\Models\Stage;
use App\Models\Submission;
use App\Models\User;
use App\Services\ParticipantNotifier;
use App\Services\SubmissionVideoStore;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'status' => in_array($request->string('status')->toString(), ['pending', 'scored', 'returned'], true) ? $request->string('status')->toString() : null,
            'stage' => $request->integer('stage') ?: null,
            'task' => $request->integer('task') ?: null,
            'search' => trim((string) $request->string('search')) ?: null,
        ];
        $user = $request->user();

        $submissions = Submission::query()
            ->with(['participant:id,public_id', 'task.stage', 'scores.judge:id,name'])
            ->when($filters['status'], fn ($q, $v) => $q->where('status', $v))
            ->when($filters['task'], fn ($q, $v) => $q->where('task_id', $v))
            ->when($filters['stage'], fn ($q, $v) => $q->whereHas('task', fn ($t) => $t->where('stage_id', $v)))
            ->when($filters['search'], function ($q, $term) {
                preg_match('/(\d{5,})/', $term, $m);
                $q->whereHas('participant', fn ($p) => $p->where('public_id', (int) ($m[1] ?? 0)));
            })
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Submission $s) => self::row($s, $user));

        return Inertia::render('submissions/index', [
            'submissions' => $submissions,
            'stages' => Stage::query()->orderBy('number')->with('tasks:id,stage_id,title')->get(['id', 'number', 'title']),
            'filters' => $filters,
            'judgesPerSubmission' => Settings::judgesPerSubmission(),
        ]);
    }

    public function show(Request $request, Submission $submission): Response
    {
        $user = $request->user();
        $submission->load(['participant.region:id,name', 'task.stage', 'scores.judge:id,name']);

        return Inertia::render('submissions/show', [
            'submission' => [
                ...self::row($submission, $user),
                'file_size' => $submission->file_size,
                'duration' => $submission->duration,
                'video_url' => route('submissions.video', $submission),
                'task_description' => $submission->task->description,
            ],
            'participant' => ParticipantPresenter::row($submission->participant, $user),
            'judgesPerSubmission' => Settings::judgesPerSubmission(),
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

        return response()->file($path, [
            'Content-Type' => $submission->mime_type ?: 'video/mp4',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /** Shubhali yoki sifatsiz videoni qayta yuklashga qaytarish (taqdimot, 7-slayd). */
    public function returnForReupload(Request $request, Submission $submission, ParticipantNotifier $notifier): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [], ['reason' => 'sabab']);

        DB::transaction(function () use ($submission, $data, $request) {
            $submission->forceFill([
                'status' => SubmissionStatus::Returned,
                'return_reason' => $data['reason'],
                'returned_at' => now(),
                'final_score' => null,
                'locked_by_judge_id' => null,
                'locked_until' => null,
            ])->save();
            $submission->participant->recalculateTotal();
            ActivityLog::record('user', $request->user()->id, 'video_returned', $submission, ['reason' => $data['reason']]);
        });

        $notifier->returned($submission->fresh(['participant', 'task.stage']));

        return back()->with('success', 'Video qayta yuklashga qaytarildi. Ishtirokchiga xabar yuborildi.');
    }

    /** @return array<string, mixed> */
    public static function row(Submission $s, User $viewer): array
    {
        return [
            'id' => $s->id,
            'created_at' => $s->created_at?->toIso8601String(),
            'status' => $s->status->value,
            'status_label' => $s->status->label(),
            'final_score' => $s->final_score !== null ? (float) $s->final_score : null,
            'scores_count' => $s->scores_count,
            'return_reason' => $s->return_reason,
            'participant' => [
                'id' => $s->participant->id,
                'display_id' => $s->participant->displayId(),
            ],
            'task' => [
                'id' => $s->task->id,
                'title' => $s->task->title,
                'stage' => $s->task->stage->label(),
                'stage_number' => $s->task->stage->number,
            ],
            'scores' => $s->scores->map(fn ($score) => [
                'judge' => $score->judge?->name ?? '—',
                'score' => $score->score,
                'at' => $score->created_at?->toIso8601String(),
            ])->values(),
        ];
    }
}
