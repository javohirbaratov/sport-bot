<?php

namespace App\Models;

use App\Enums\ParticipantStep;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Participant extends Model
{
    use HasFactory;

    protected $fillable = [
        'telegram_id', 'chat_id', 'username', 'first_name', 'last_name',
        'phone', 'study_place', 'sport_id', 'step', 'current_task_id', 'registered_at',
    ];

    protected function casts(): array
    {
        return [
            'step' => ParticipantStep::class,
            'registered_at' => 'datetime',
        ];
    }

    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }

    public function currentTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'current_task_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function fullName(): string
    {
        return trim(($this->first_name ?? '').' '.($this->last_name ?? '')) ?: ($this->username ?? (string) $this->telegram_id);
    }

    /**
     * Sport turi bo'yicha hali bajarilmagan birinchi faol topshiriq.
     */
    public function nextTask(): ?Task
    {
        if (! $this->sport_id) {
            return null;
        }

        return Task::query()
            ->where('sport_id', $this->sport_id)
            ->active()
            ->whereDoesntHave('submissions', fn ($q) => $q->where('participant_id', $this->id))
            ->ordered()
            ->first();
    }
}
