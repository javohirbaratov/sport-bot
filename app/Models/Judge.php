<?php

namespace App\Models;

use App\Support\BlindIndex;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Judge extends Model
{
    protected $fillable = ['name', 'is_active'];

    protected $hidden = ['invite_code_hash'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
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
        $q->where('is_active', true);
    }

    /**
     * Yangi bir martalik ulanish kodini yaratadi. Kodning o'zi faqat bir marta
     * (yaratilganda) ko'rsatiladi, bazada faqat hash saqlanadi.
     */
    public function issueInviteCode(): string
    {
        $code = strtoupper(Str::random(4).'-'.Str::random(4));
        $this->forceFill(['invite_code_hash' => BlindIndex::hash($code)])->save();

        return $code;
    }

    public static function findByInviteCode(string $code): ?self
    {
        $code = strtoupper(trim($code));

        return $code === '' ? null : static::query()->where('invite_code_hash', BlindIndex::hash($code))->first();
    }
}
