<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Submission extends Model
{
    protected $fillable = [
        'participant_id', 'task_id', 'file_id', 'file_unique_id',
        'mime_type', 'file_size', 'duration', 'video_path', 'judge_file_id', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
            'final_score' => 'decimal:2',
            'scored_at' => 'datetime',
            'returned_at' => 'datetime',
            'locked_until' => 'datetime',
        ];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }
}
