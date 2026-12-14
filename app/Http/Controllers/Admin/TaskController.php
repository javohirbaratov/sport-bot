<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TaskRequest;
use App\Jobs\SendNewTasksToWaitingParticipants;
use App\Models\Sport;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function index(Request $request): Response
    {
        $sportId = $request->integer('sport') ?: null;

        return Inertia::render('tasks/index', [
            'tasks' => Task::query()
                ->with('sport:id,name')
                ->withCount('submissions')
                ->when($sportId, fn ($q) => $q->where('sport_id', $sportId))
                ->orderBy('sport_id')
                ->ordered()
                ->get(),
            'sports' => Sport::query()->ordered()->get(['id', 'name', 'is_active']),
            'filters' => ['sport' => $sportId],
        ]);
    }

    public function store(TaskRequest $request): RedirectResponse
    {
        $task = Task::query()->create($request->validated());

        if ($task->is_active) {
            SendNewTasksToWaitingParticipants::dispatch($task->sport_id);
        }

        return back()->with('success', "Topshiriq qo'shildi. Kutayotgan ishtirokchilarga yuboriladi.");
    }

    public function update(TaskRequest $request, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        // Faollashtirilgan yoki boshqa sportga ko'chirilgan topshiriq kutayotganlarga yetib borsin.
        if ($task->is_active && $task->wasChanged(['is_active', 'sport_id'])) {
            SendNewTasksToWaitingParticipants::dispatch($task->sport_id);
        }

        return back()->with('success', 'Topshiriq saqlandi.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        if ($task->submissions()->exists()) {
            return back()->with('error', "Bu topshiriqqa videolar yuborilgan. O'chirish o'rniga uni nofaol qiling.");
        }

        $task->delete();

        return back()->with('success', "Topshiriq o'chirildi.");
    }
}
