<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppealStatus;
use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Http\Presenters\ParticipantPresenter;
use App\Models\Appeal;
use App\Models\Participant;
use App\Models\Region;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $registered = Participant::query()->whereNotNull('registered_at');

        $byRegion = Region::query()->ordered()
            ->leftJoin('participants', fn ($j) => $j->on('participants.region_id', '=', 'regions.id')->whereNotNull('participants.registered_at'))
            ->groupBy('regions.id', 'regions.name', 'regions.type', 'regions.position')
            ->get([
                'regions.id', 'regions.name', 'regions.type',
                DB::raw('count(participants.id) as participants'),
                DB::raw('coalesce(round(avg(participants.total_score), 2), 0) as avg_score'),
            ]);

        $byGrade = (clone $registered)->whereNotNull('grade')
            ->groupBy('grade')->orderBy('grade')
            ->get(['grade', DB::raw('count(*) as participants')]);

        return Inertia::render('dashboard', [
            'stats' => [
                'participants' => (clone $registered)->count(),
                'registering' => Participant::query()->whereNull('registered_at')->count(),
                'registered_today' => (clone $registered)->where('registered_at', '>=', today())->count(),
                'videos' => Submission::query()->count(),
                'pending' => Submission::query()->where('status', SubmissionStatus::Pending)->count(),
                'scored' => Submission::query()->where('status', SubmissionStatus::Scored)->count(),
                'appeals_new' => Appeal::query()->where('status', AppealStatus::New)->count(),
                'appeals_overdue' => Appeal::query()->where('status', AppealStatus::New)->where('due_at', '<', now())->count(),
            ],
            'byRegion' => $byRegion,
            'byGrade' => $byGrade,
            'top' => Participant::query()->with('region:id,name')->whereNotNull('registered_at')
                ->where('total_score', '>', 0)
                ->orderByDesc('total_score')->orderBy('public_id')->limit(10)->get()
                ->map(fn (Participant $p) => ParticipantPresenter::row($p, $request->user())),
        ]);
    }
}
