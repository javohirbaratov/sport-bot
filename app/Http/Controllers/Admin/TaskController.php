<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendAvailableTasks;
use App\Models\ActivityLog;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TaskController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $task = Task::query()->create($this->validated($request));
        $this->storeSample($request, $task);
        ActivityLog::record('user', $request->user()->id, 'task_created', $task);

        if ($task->is_active && $task->stage->is_open) {
            SendAvailableTasks::dispatch();
        }

        return back()->with('success', "Topshiriq qo'shildi.");
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        $task->update($this->validated($request));
        $this->storeSample($request, $task);

        if ($request->boolean('remove_sample') && $task->sample_video_path) {
            Storage::disk('public')->delete($task->sample_video_path);
            $task->forceFill(['sample_video_path' => null, 'sample_file_id' => null])->save();
        }

        ActivityLog::record('user', $request->user()->id, 'task_updated', $task);

        if ($task->is_active && $task->stage->is_open && $task->wasChanged(['is_active', 'stage_id'])) {
            SendAvailableTasks::dispatch();
        }

        return back()->with('success', 'Topshiriq saqlandi.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        if ($task->submissions()->exists()) {
            return back()->with('error', "Bu topshiriqqa videolar yuborilgan. O'chirish o'rniga uni nofaol qiling.");
        }

        if ($task->sample_video_path) {
            Storage::disk('public')->delete($task->sample_video_path);
        }
        ActivityLog::record('user', $request->user()->id, 'task_deleted', $task, ['title' => $task->title]);
        $task->delete();

        return back()->with('success', "Topshiriq o'chirildi.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'stage_id' => ['required', 'integer', 'exists:stages,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:3000'],
            'position' => ['required', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['required', 'boolean'],
            'sample_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/quicktime,video/webm', 'max:20480'],
        ], [], [
            'stage_id' => 'bosqich', 'title' => 'sarlavha', 'description' => 'topshiriq matni',
            'position' => 'tartib raqami', 'sample_video' => 'namunaviy video',
        ]);
    }

    private function storeSample(Request $request, Task $task): void
    {
        if (! $request->hasFile('sample_video')) {
            return;
        }

        if ($task->sample_video_path) {
            Storage::disk('public')->delete($task->sample_video_path);
        }

        $task->forceFill([
            'sample_video_path' => $request->file('sample_video')->store('samples', 'public'),
            'sample_file_id' => null, // yangi fayl Telegram'ga qayta yuklanadi
        ])->save();
    }
}
