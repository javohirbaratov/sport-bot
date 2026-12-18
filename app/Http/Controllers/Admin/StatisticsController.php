<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DailyReport;
use App\Reports\DailyReportBuilder;
use App\Reports\RegistrationStats;
use App\Support\AgeGroup;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StatisticsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('statistics/index', [
            'stats' => RegistrationStats::build(),
            'ageGroups' => AgeGroup::options(),
            'reports' => DailyReport::query()->latest('report_date')->limit(60)->get()->map(fn (DailyReport $r) => [
                'id' => $r->id,
                'date' => $r->report_date->toDateString(),
                'total' => $r->totals['total'] ?? 0,
                'today' => $r->totals['today'] ?? 0,
                'sent_at' => $r->sent_at?->toIso8601String(),
                'created_at' => $r->updated_at?->toIso8601String(),
            ]),
            'reportTime' => Settings::get('report_time'),
            'reportChatConfigured' => trim((string) Settings::get('report_chat_id')) !== '',
        ]);
    }

    /** Bugungi hisobotni hoziroq tayyorlash (va sozlangan bo'lsa yuborish). */
    public function generate(Request $request, DailyReportBuilder $builder): RedirectResponse
    {
        $report = $builder->build(now());
        $sent = $request->boolean('send') && $builder->send($report);
        ActivityLog::record('user', $request->user()->id, 'daily_report_generated', null, ['date' => $report->report_date->toDateString(), 'sent' => $sent]);

        return back()->with('success', $sent ? "Hisobot tayyorlandi va Telegram'ga yuborildi." : 'Hisobot tayyorlandi.');
    }

    public function download(DailyReport $report): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($report->file_path), 404);

        return response()->download($disk->path($report->file_path), basename($report->file_path));
    }
}
