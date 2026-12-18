<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Models\ActivityLog;
use App\Models\Judge;
use App\Models\Score;
use App\Models\Submission;
use App\Support\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Hakamlar baholashi (TZ 4-bo'lim): navbatdagi videoni berish, ball qo'yish,
 * kerakli sondagi hakam baholagach o'rtacha ballni hisoblash.
 */
class ScoringService
{
    public const LOCK_MINUTES = 15;

    public function __construct(private ParticipantNotifier $notifier) {}

    /** Hakam uchun navbatdagi baholanmagan video (va uni shu hakamga vaqtincha band qiladi). */
    public function next(Judge $judge): ?Submission
    {
        if (! $judge->canJudge()) {
            return null;
        }

        $required = Settings::judgesPerSubmission();
        $skipped = $this->skipped($judge);

        return DB::transaction(function () use ($judge, $required, $skipped) {
            $submission = Submission::query()
                ->where('status', SubmissionStatus::Pending)
                ->where('scores_count', '<', $required)
                ->whereDoesntHave('scores', fn ($q) => $q->where('judge_id', $judge->id))
                ->whereHas('participant', fn ($q) => $q->whereNotNull('public_id'))
                ->where(fn ($q) => $q->whereNull('locked_by_judge_id')
                    ->orWhere('locked_by_judge_id', $judge->id)
                    ->orWhere('locked_until', '<', now()))
                ->when($skipped, fn ($q) => $q->whereNotIn('id', $skipped))
                // Avval shu hakam boshlagan, keyin eng eski videolar
                ->orderByRaw('case when locked_by_judge_id = ? then 0 else 1 end', [$judge->id])
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();

            $submission?->forceFill([
                'locked_by_judge_id' => $judge->id,
                'locked_until' => now()->addMinutes(self::LOCK_MINUTES),
            ])->save();

            return $submission;
        });
    }

    /**
     * @return 'ok'|'already'|'closed'|'invalid'
     */
    /** @return 'ok'|'already'|'closed'|'invalid'|'forbidden' */
    public function score(Judge $judge, int $submissionId, int $value): string
    {
        if (! $judge->canJudge()) {
            return 'forbidden';
        }

        if ($value < Settings::scoreMin() || $value > Settings::scoreMax()) {
            return 'invalid';
        }

        $required = Settings::judgesPerSubmission();

        $result = DB::transaction(function () use ($judge, $submissionId, $value, $required) {
            $s = Submission::query()->lockForUpdate()->find($submissionId);

            if ($s === null || $s->status !== SubmissionStatus::Pending || $s->scores_count >= $required) {
                return ['closed', null];
            }

            if (Score::query()->where('submission_id', $s->id)->where('judge_id', $judge->id)->exists()) {
                return ['already', null];
            }

            Score::query()->create(['submission_id' => $s->id, 'judge_id' => $judge->id, 'score' => $value]);
            $count = $s->scores_count + 1;

            $s->forceFill([
                'scores_count' => $count,
                'locked_by_judge_id' => $s->locked_by_judge_id === $judge->id ? null : $s->locked_by_judge_id,
                'locked_until' => $s->locked_by_judge_id === $judge->id ? null : $s->locked_until,
            ]);

            if ($count >= $required) {
                $s->forceFill([
                    'status' => SubmissionStatus::Scored,
                    'final_score' => round((float) $s->scores()->avg('score'), 2),
                    'scored_at' => now(),
                ]);
            }
            $s->save();

            ActivityLog::record('judge', $judge->id, 'scored', $s, ['score' => $value]);
            $judge->forceFill(['last_active_at' => now()])->save();

            if ($s->status === SubmissionStatus::Scored) {
                $s->participant->recalculateTotal();
                ActivityLog::record('system', null, 'submission_finalized', $s, ['final_score' => (float) $s->final_score]);
            }

            return ['ok', $s];
        });

        [$status, $submission] = $result;

        if ($submission?->status === SubmissionStatus::Scored) {
            $this->notifier->scored($submission->fresh(['participant', 'task.stage']));
        }

        return $status;
    }

    public function skip(Judge $judge, int $submissionId): void
    {
        Submission::query()
            ->whereKey($submissionId)
            ->where('locked_by_judge_id', $judge->id)
            ->update(['locked_by_judge_id' => null, 'locked_until' => null]);

        $key = $this->skipKey($judge);
        Cache::put($key, array_values(array_unique([...$this->skipped($judge), $submissionId])), now()->addHour());
    }

    public function pendingCount(Judge $judge): int
    {
        return Submission::query()
            ->where('status', SubmissionStatus::Pending)
            ->where('scores_count', '<', Settings::judgesPerSubmission())
            ->whereDoesntHave('scores', fn ($q) => $q->where('judge_id', $judge->id))
            ->count();
    }

    /** @return list<int> */
    private function skipped(Judge $judge): array
    {
        return Cache::get($this->skipKey($judge), []);
    }

    private function skipKey(Judge $judge): string
    {
        return "judge:{$judge->id}:skipped";
    }
}
