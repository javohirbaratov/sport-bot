<?php

namespace App\Models;

use App\Enums\AppealStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appeal extends Model
{
    protected $fillable = ['participant_id', 'message', 'status', 'answer', 'answered_by', 'answered_at', 'due_at'];

    protected function casts(): array
    {
        return [
            'status' => AppealStatus::class,
            'answered_at' => 'datetime',
            'due_at' => 'datetime',
        ];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by');
    }

    public function isOverdue(): bool
    {
        return $this->status === AppealStatus::New && $this->due_at->isPast();
    }
}
