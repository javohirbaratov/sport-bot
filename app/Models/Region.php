<?php

namespace App\Models;

use App\Enums\RegionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    protected $fillable = ['name', 'type', 'position', 'is_active'];

    protected function casts(): array
    {
        return ['type' => RegionType::class, 'is_active' => 'boolean'];
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function mahallas(): HasMany
    {
        return $this->hasMany(Mahalla::class);
    }

    public function scopeActive(Builder $q): void
    {
        $q->where('is_active', true);
    }

    /** Avval shaharlar, keyin tumanlar. */
    public function scopeOrdered(Builder $q): void
    {
        $q->orderByRaw("case when type = 'city' then 0 else 1 end")->orderBy('position')->orderBy('name');
    }
}
