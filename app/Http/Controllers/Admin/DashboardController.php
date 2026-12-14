<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Participant;
use App\Models\Sport;
use App\Models\Submission;
use App\Models\Task;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('dashboard', [
            'stats' => [
                'participants' => Participant::query()->whereNotNull('registered_at')->count(),
                'unfinished_registrations' => Participant::query()->whereNull('registered_at')->count(),
                'submissions' => Submission::query()->count(),
                'submissions_today' => Submission::query()->where('created_at', '>=', today())->count(),
                'active_tasks' => Task::query()->active()->count(),
            ],
            'sports' => Sport::query()->ordered()
                ->withCount([
                    'participants as participants_count' => fn ($q) => $q->whereNotNull('registered_at'),
                    'tasks as tasks_count' => fn ($q) => $q->active(),
                ])
                ->get(['id', 'name', 'is_active'])
                ->map(fn (Sport $sport) => [
                    'id' => $sport->id,
                    'name' => $sport->name,
                    'is_active' => $sport->is_active,
                    'participants_count' => $sport->participants_count,
                    'tasks_count' => $sport->tasks_count,
                    'submissions_count' => Submission::query()
                        ->whereHas('task', fn ($q) => $q->where('sport_id', $sport->id))
                        ->count(),
                ]),
            'latest' => Submission::query()
                ->with(['participant:id,first_name,last_name,username,telegram_id', 'task:id,title,sport_id', 'task.sport:id,name'])
                ->latest()
                ->limit(8)
                ->get()
                ->map(fn (Submission $s) => SubmissionController::row($s)),
        ]);
    }
}
