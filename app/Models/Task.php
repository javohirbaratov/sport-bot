<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $fillable = ['stage_id', 'title', 'description', 'sample_video_path', 'sample_file_id', 'position', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function scopeActive(Builder $q): void
    {
        $q->where('tasks.is_active', true);
    }

    /** Ochiq bosqichlardagi faol topshiriqlar — bosqich, keyin topshiriq tartibida. */
    public function scopeAvailable(Builder $q): void
    {
        $q->select('tasks.*')
            ->join('stages', 'stages.id', '=', 'tasks.stage_id')
            ->where('stages.is_open', true)
            ->where('tasks.is_active', true)
            ->orderBy('stages.number')
            ->orderBy('tasks.position')
            ->orderBy('tasks.id');
    }
}
