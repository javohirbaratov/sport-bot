<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\ParticipantStep;
use App\Enums\SubmissionStatus;
use App\Support\AgeGroup;
use App\Support\BlindIndex;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Participant extends Model
{
    public const FIRST_PUBLIC_ID = 10001;

    protected $fillable = [
        'telegram_id', 'chat_id', 'username',
        'last_name', 'first_name', 'patronymic', 'address', 'phone',
        'birth_year', 'gender', 'region_id', 'mahalla_id', 'mahalla_name', 'school', 'grade',
        'attends_football_club', 'football_club', 'has_disability', 'disability_type',
        'photo_file_id', 'photo_path',
        'step', 'current_task_id', 'registered_at', 'phone_verified_at',
    ];

    protected $hidden = ['search_hashes', 'phone_hash'];

    protected function casts(): array
    {
        return [
            'last_name' => 'encrypted',
            'first_name' => 'encrypted',
            'patronymic' => 'encrypted',
            'address' => 'encrypted',
            'phone' => 'encrypted',
            'disability_type' => 'encrypted',
            'gender' => Gender::class,
            'attends_football_club' => 'boolean',
            'has_disability' => 'boolean',
            'search_hashes' => 'array',
            'step' => ParticipantStep::class,
            'phone_verified_at' => 'datetime',
            'registered_at' => 'datetime',
            'total_score' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // Shifrlangan maydonlar o'zgarsa, qidiruv indekslarini yangilaymiz.
        static::saving(function (Participant $p) {
            if ($p->isDirty(['last_name', 'first_name', 'patronymic'])) {
                $p->search_hashes = BlindIndex::forWords([$p->last_name, $p->first_name, $p->patronymic]);
            }
            if ($p->isDirty('grade')) {
                $p->age_group = AgeGroup::fromGrade($p->grade);
            }
            if ($p->isDirty('phone')) {
                $p->phone_hash = $p->phone ? BlindIndex::hash($p->phone) : null;
            }
        });
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function mahalla(): BelongsTo
    {
        return $this->belongsTo(Mahalla::class);
    }

    public function currentTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'current_task_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function appeals(): HasMany
    {
        return $this->hasMany(Appeal::class);
    }

    public function isRegistered(): bool
    {
        return $this->registered_at !== null;
    }

    public function displayId(): string
    {
        return $this->public_id ? '#'.$this->public_id : '—';
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([$this->last_name, $this->first_name, $this->patronymic])));
    }

    /**
     * Keyingi bajariladigan topshiriq: ochiq bosqichlardagi faol topshiriqlardan
     * hali video yuborilmagani yoki admin qayta yuklashga qaytargani.
     */
    public function nextTask(): ?Task
    {
        return Task::query()
            ->available()
            ->whereNotExists(fn ($q) => $q->selectRaw('1')
                ->from('submissions')
                ->whereColumn('submissions.task_id', 'tasks.id')
                ->where('submissions.participant_id', $this->id)
                ->where('submissions.status', '!=', SubmissionStatus::Returned->value))
            ->first();
    }

    public function recalculateTotal(): void
    {
        $this->forceFill([
            'total_score' => (float) $this->submissions()
                ->where('status', SubmissionStatus::Scored)
                ->sum('final_score'),
        ])->save();
    }
}
