<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ParticipantsExport;
use App\Http\Controllers\Controller;
use App\Http\Presenters\ParticipantPresenter;
use App\Models\ActivityLog;
use App\Models\Mahalla;
use App\Models\Participant;
use App\Models\Region;
use App\Models\Submission;
use App\Queries\ParticipantQuery;
use App\Services\ParticipantPhotoStore;
use App\Support\AgeGroup;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipantController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = ParticipantQuery::filters($request);
        $user = $request->user();

        return Inertia::render('participants/index', [
            'participants' => ParticipantQuery::build($filters, $user)
                ->withCount('submissions')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (Participant $p) => [
                    ...ParticipantPresenter::row($p, $user),
                    'submissions_count' => $p->submissions_count,
                ]),
            'regions' => Region::query()->ordered()->get(['id', 'name']),
            'mahallas' => $filters['region']
                ? Mahalla::query()->where('region_id', $filters['region'])->orderBy('name')->get(['id', 'name'])
                : [],
            'ageGroups' => AgeGroup::options(),
            'filters' => $filters,
            'canSeePersonal' => $user->canSeePersonalData(),
        ]);
    }

    /** O'quvchi rasmi — faqat bosh admin (shaxsiy ma'lumot). */
    public function photo(Request $request, Participant $participant, ParticipantPhotoStore $store): BinaryFileResponse|\Illuminate\Http\Response
    {
        abort_unless($request->user()->canSeePersonalData(), 403);

        try {
            $path = $store->ensureDownloaded($participant);
        } catch (\Throwable $e) {
            report($e);

            return response("Rasmni Telegram'dan yuklab bo'lmadi.", 502);
        }

        abort_if($path === null, 404);

        return response()->file($path, ['Cache-Control' => 'private, max-age=3600']);
    }

    public function show(Request $request, Participant $participant): Response
    {
        $user = $request->user();
        $participant->load('region:id,name');

        if ($user->canSeePersonalData()) {
            ActivityLog::record('user', $user->id, 'viewed_personal_data', $participant);
        }

        return Inertia::render('participants/show', [
            'participant' => ParticipantPresenter::profile($participant, $user),
            'submissions' => $participant->submissions()
                ->with(['task.stage', 'scores.judge:id,name'])
                ->get()
                ->sortBy(fn (Submission $s) => [$s->task->stage->number, $s->task->position])
                ->values()
                ->map(fn (Submission $s) => SubmissionController::row($s, $user)),
            'appeals' => $participant->appeals()->latest()->get()->map(fn ($a) => AppealController::row($a, $user)),
        ]);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $user = $request->user();
        $query = ParticipantQuery::build(ParticipantQuery::filters($request), $user);
        ActivityLog::record('user', $user->id, 'exported_participants', null, ['format' => 'xlsx']);

        return (new ParticipantsExport($query, $user))->download('ishtirokchilar-'.now()->format('Y-m-d').'.xlsx');
    }

    public function exportPdf(Request $request): \Illuminate\Http\Response
    {
        $user = $request->user();
        $filters = ParticipantQuery::filters($request);
        $filters['sort'] = 'score';
        ActivityLog::record('user', $user->id, 'exported_participants', null, ['format' => 'pdf']);

        $rows = ParticipantQuery::build($filters, $user)->limit(100)->get()
            ->map(fn (Participant $p) => ParticipantPresenter::row($p, $user));

        return Pdf::loadView('pdf.rating', [
            'rows' => $rows,
            'showNames' => $user->canSeePersonalData(),
            'filters' => array_filter([
                'Hudud' => $filters['region'] ? Region::query()->find($filters['region'])?->name : null,
                'Maktab' => $filters['school'],
                'Sinf' => $filters['grade'] ? $filters['grade'].'-sinf' : null,
            ]),
        ])->setPaper('a4', 'landscape')->download('top-reyting-'.now()->format('Y-m-d').'.pdf');
    }
}
