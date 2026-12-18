<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Hakam (komissiya a'zosi). Botga telefon raqami bilan o'zi so'rov yuboradi,
 * admin tasdiqlagandan keyingina baholay oladi.
 */
class Judge extends Model
{
    protected $fillable = ['name', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'approved_at' => 'datetime',
            'joined_at' => 'datetime',
            'last_active_at' => 'datetime',
        ];
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    public function scopeActive(Builder $q): void
    {
        $q->where('is_active', true)->whereNotNull('approved_at');
    }

    public function scopePending(Builder $q): void
    {
        $q->whereNull('approved_at');
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    /** Video olish va baho qo'yish huquqi. */
    public function canJudge(): bool
    {
        return $this->isApproved() && $this->is_active;
    }
}
