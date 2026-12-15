<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendAvailableTasks;
use App\Models\ActivityLog;
use App\Models\Stage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class StageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('stages/index', [
            'stages' => Stage::query()->orderBy('number')
                ->with(['tasks' => fn ($q) => $q->withCount('submissions')->orderBy('position')->orderBy('id')])
                ->get()
                ->map(fn (Stage $s) => [
                    'id' => $s->id,
                    'number' => $s->number,
                    'title' => $s->title,
                    'description' => $s->description,
                    'is_open' => $s->is_open,
                    'tasks' => $s->tasks->map(fn ($t) => [
                        'id' => $t->id,
                        'stage_id' => $t->stage_id,
                        'title' => $t->title,
                        'description' => $t->description,
                        'position' => $t->position,
                        'is_active' => $t->is_active,
                        'submissions_count' => $t->submissions_count,
                        'sample_video_url' => $t->sample_video_path ? Storage::disk('public')->url($t->sample_video_path) : null,
                    ]),
                ]),
        ]);
    }

    public function update(Request $request, Stage $stage): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_open' => ['required', 'boolean'],
        ], [], ['title' => 'nomi', 'description' => 'tavsif']);

        $stage->update($data);
        ActivityLog::record('user', $request->user()->id, 'stage_updated', $stage, ['is_open' => $stage->is_open]);

        if ($stage->wasChanged('is_open') && $stage->is_open) {
            SendAvailableTasks::dispatch();

            return back()->with('success', "{$stage->number}-bosqich ochildi. Ishtirokchilarga topshiriqlar yuborilmoqda.");
        }

        return back()->with('success', 'Bosqich saqlandi.');
    }
}
