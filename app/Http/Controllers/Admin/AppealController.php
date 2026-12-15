<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppealStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Appeal;
use App\Models\User;
use App\Services\ParticipantNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AppealController extends Controller
{
    public function index(Request $request): Response
    {
        $status = in_array($request->string('status')->toString(), ['new', 'answered', 'closed', 'overdue'], true)
            ? $request->string('status')->toString() : null;
        $user = $request->user();

        return Inertia::render('appeals/index', [
            'appeals' => Appeal::query()
                ->with(['participant:id,public_id', 'answeredBy:id,name'])
                ->when($status === 'overdue', fn ($q) => $q->where('status', AppealStatus::New)->where('due_at', '<', now()))
                ->when($status && $status !== 'overdue', fn ($q) => $q->where('status', $status))
                ->orderByRaw("case when status = 'new' then 0 else 1 end")
                ->orderBy('due_at')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (Appeal $a) => self::row($a, $user)),
            'filters' => ['status' => $status],
            'counts' => [
                'new' => Appeal::query()->where('status', AppealStatus::New)->count(),
                'overdue' => Appeal::query()->where('status', AppealStatus::New)->where('due_at', '<', now())->count(),
            ],
        ]);
    }

    public function answer(Request $request, Appeal $appeal, ParticipantNotifier $notifier): RedirectResponse
    {
        $data = $request->validate(['answer' => ['required', 'string', 'min:5', 'max:3000']], [], ['answer' => 'javob']);

        $appeal->update([
            'answer' => $data['answer'],
            'status' => AppealStatus::Answered,
            'answered_by' => $request->user()->id,
            'answered_at' => now(),
        ]);
        ActivityLog::record('user', $request->user()->id, 'appeal_answered', $appeal);
        $notifier->appealAnswered($appeal);

        return back()->with('success', 'Javob ishtirokchiga yuborildi.');
    }

    public function close(Request $request, Appeal $appeal): RedirectResponse
    {
        $appeal->update(['status' => AppealStatus::Closed]);
        ActivityLog::record('user', $request->user()->id, 'appeal_closed', $appeal);

        return back()->with('success', 'Murojaat yopildi.');
    }

    /** @return array<string, mixed> */
    public static function row(Appeal $a, User $viewer): array
    {
        $a->loadMissing('participant:id,public_id', 'answeredBy:id,name');

        return [
            'id' => $a->id,
            'participant' => ['id' => $a->participant->id, 'display_id' => $a->participant->displayId()],
            'message' => $a->message,
            'status' => $a->status->value,
            'answer' => $a->answer,
            'answered_by' => $a->answeredBy?->name,
            'answered_at' => $a->answered_at?->toIso8601String(),
            'due_at' => $a->due_at->toIso8601String(),
            'overdue' => $a->isOverdue(),
            'created_at' => $a->created_at?->toIso8601String(),
        ];
    }
}
