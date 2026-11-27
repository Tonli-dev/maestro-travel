<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Country extends Model
{
    public $timestamps = false;

    public function hotels(): HasMany
    {
        return $this->hasMany(Hotel::class);
    }

    public function trips(): BelongsToMany
    {
        return $this->belongsToMany(Trip::class);
    }

    #[Scope]
    protected function matchingName(Builder $query, string $search): void
    {
        $normalized = Str::ascii(Str::lower(trim($search)));
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $normalized);

        $query->whereRaw("countries.search_name LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
    }
}
