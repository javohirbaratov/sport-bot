<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Participant;
use App\Models\Sport;
use App\Models\Submission;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ParticipantController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'sport' => $request->integer('sport') ?: null,
            'search' => trim((string) $request->string('search')) ?: null,
        ];

        $participants = Participant::query()
            ->with('sport:id,name')
            ->withCount('submissions')
            ->when($filters['sport'], fn ($q, $id) => $q->where('sport_id', $id))
            ->when($filters['search'], fn ($q, $term) => $q->where(fn ($p) => $p
                ->where('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('username', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('study_place', 'like', "%{$term}%")))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Participant $p) => [
                ...self::card($p),
                'submissions_count' => $p->submissions_count,
            ]);

        return Inertia::render('participants/index', [
            'participants' => $participants,
            'sports' => Sport::query()->ordered()->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function show(Participant $participant): Response
    {
        $participant->load('sport:id,name');

        return Inertia::render('participants/show', [
            'participant' => self::card($participant),
            'submissions' => $participant->submissions()
                ->with(['participant', 'task:id,title,sport_id', 'task.sport:id,name'])
                ->latest()
                ->get()
                ->map(fn (Submission $s) => SubmissionController::row($s)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function card(Participant $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->fullName(),
            'username' => $p->username,
            'telegram_id' => $p->telegram_id,
            'phone' => $p->phone,
            'study_place' => $p->study_place,
            'sport' => $p->sport?->name,
            'step' => $p->step->value,
            'registered_at' => $p->registered_at?->toIso8601String(),
            'created_at' => $p->created_at?->toIso8601String(),
        ];
    }
}
