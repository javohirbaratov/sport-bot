<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Judge;
use App\Support\Phone;
use App\Telegram\Judge\JudgeNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class JudgeController extends Controller
{
    /** Hakam bahosi o'rtacha baldan shuncha farq qilsa — "e'tibor bering" belgisi. */
    public const DEVIATION_WARNING = 2.0;

    public function index(): Response
    {
        // Har bir hakam: nechta baholagan, o'rtacha bali va yakuniy (o'rtacha) baldan o'rtacha chetlanishi.
        $stats = DB::table('scores')
            ->leftJoin('submissions', fn ($j) => $j->on('submissions.id', '=', 'scores.submission_id')->whereNotNull('submissions.final_score'))
            ->groupBy('scores.judge_id')
            ->get([
                'scores.judge_id',
                DB::raw('count(scores.id) as scores_count'),
                DB::raw('avg(scores.score) as avg_score'),
                DB::raw('avg(abs(scores.score - submissions.final_score)) as avg_deviation'),
            ])
            ->keyBy('judge_id');

        return Inertia::render('judges/index', [
            'pending' => Judge::query()->pending()->oldest()->get()->map(fn (Judge $j) => [
                'id' => $j->id,
                'name' => $j->name,
                'phone' => $j->phone ? Phone::format($j->phone) : null,
                'username' => $j->username,
                'requested_at' => $j->created_at?->toIso8601String(),
            ]),
            'judges' => Judge::query()->whereNotNull('approved_at')->orderBy('name')->get()->map(fn (Judge $j) => [
                'id' => $j->id,
                'name' => $j->name,
                'phone' => $j->phone ? Phone::format($j->phone) : null,
                'username' => $j->username,
                'is_active' => $j->is_active,
                'approved_at' => $j->approved_at?->toIso8601String(),
                'joined_at' => $j->joined_at?->toIso8601String(),
                'last_active_at' => $j->last_active_at?->toIso8601String(),
                'scores_count' => (int) ($stats[$j->id]->scores_count ?? 0),
                'avg_score' => isset($stats[$j->id]) ? round((float) $stats[$j->id]->avg_score, 2) : null,
                'avg_deviation' => isset($stats[$j->id]->avg_deviation) ? round((float) $stats[$j->id]->avg_deviation, 2) : null,
            ]),
            'deviationWarning' => self::DEVIATION_WARNING,
            'botUsername' => config('services.judge_bot.username'),
        ]);
    }

    public function approve(Request $request, Judge $judge, JudgeNotifier $notifier): RedirectResponse
    {
        abort_if($judge->isApproved(), 409, 'Allaqachon tasdiqlangan.');

        $data = $request->validate(['name' => ['required', 'string', 'max:100']], [], ['name' => 'ism']);
        $judge->forceFill([
            'name' => $data['name'],
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
            'is_active' => true,
        ])->save();
        ActivityLog::record('user', $request->user()->id, 'judge_approved', $judge);
        $notifier->approved($judge);

        return back()->with('success', "{$judge->name} hakam sifatida tasdiqlandi. Unga botda xabar yuborildi.");
    }

    public function reject(Request $request, Judge $judge, JudgeNotifier $notifier): RedirectResponse
    {
        abort_if($judge->isApproved(), 409, 'Tasdiqlangan hakamni rad etib bo\'lmaydi.');

        ActivityLog::record('user', $request->user()->id, 'judge_rejected', $judge, ['name' => $judge->name, 'phone' => $judge->phone]);
        $notifier->rejected($judge);
        $judge->delete();

        return back()->with('success', "So'rov rad etildi.");
    }

    public function update(Request $request, Judge $judge, JudgeNotifier $notifier): RedirectResponse
    {
        $judge->update($request->validate([
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ], [], ['name' => 'ism']));
        ActivityLog::record('user', $request->user()->id, 'judge_updated', $judge, ['is_active' => $judge->is_active]);

        if ($judge->wasChanged('is_active') && $judge->isApproved()) {
            $judge->is_active ? $notifier->activated($judge) : $notifier->deactivated($judge);
        }

        return back()->with('success', 'Hakam saqlandi.');
    }

    public function destroy(Request $request, Judge $judge): RedirectResponse
    {
        if ($judge->scores()->exists()) {
            return back()->with('error', "Bu hakam baho qo'ygan — baholar jurnali saqlanishi uchun o'chirish o'rniga nofaol qiling.");
        }

        ActivityLog::record('user', $request->user()->id, 'judge_deleted', $judge, ['name' => $judge->name]);
        $judge->delete();

        return back()->with('success', "Hakam o'chirildi.");
    }
}
