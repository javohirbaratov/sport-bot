<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['actor_type', 'actor_id', 'action', 'subject_type', 'subject_id', 'data'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public static function record(string $actorType, ?int $actorId, string $action, ?Model $subject = null, array $data = []): self
    {
        return static::query()->create([
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'data' => $data ?: null,
        ]);
    }
}
