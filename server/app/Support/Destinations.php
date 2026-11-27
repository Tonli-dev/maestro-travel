<?php

namespace App\Support;

use App\Models\Country;
use App\Models\Hotel;
use App\Models\Trip;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Keeps destination spelling consistent across trips and hotels.
 *
 * Destinations are free text; this suggests existing names, reuses the established spelling for
 * case/diacritic/spacing variants ("istanbul", "Bec" → "Istanbul", "Beč"), and flags likely typos
 * ("Istambul") without silently changing them. Legacy entries with a country suffix supply
 * the place name to suggestions.
 */
class Destinations
{
    /** @var Collection<string, string>|null normalized key => preferred spelling */
    private ?Collection $known = null;

    /** @return list<string> */
    public function all(): array
    {
        return $this->known()->values()->sort(fn (string $a, string $b): int => strcmp($this->key($a), $this->key($b)))->values()->all();
    }

    /** Trims/collapses spacing and returns the established spelling when only case, accents or spacing differ. */
    public function canonical(?string $destination): ?string
    {
        if ($destination === null) {
            return null;
        }
        $clean = $this->clean($destination);

        return $clean === '' ? $clean : ($this->known()->get($this->key($clean)) ?? $clean);
    }

    /** An existing destination that is probably the intended spelling of a new value, or null. */
    public function similar(?string $destination): ?string
    {
        if (! is_string($destination) || $this->clean($destination) === '') {
            return null;
        }
        $key = $this->key($destination);
        if ($this->known()->has($key)) {
            return null;
        }
        $limit = mb_strlen($key) <= 5 ? 1 : 2;

        return $this->known()
            ->map(fn (string $name, string $knownKey): int => levenshtein($key, $knownKey))
            ->filter(fn (int $distance): bool => $distance <= $limit)
            ->sort()->keys()
            ->map(fn (string $knownKey): string => $this->known()->get($knownKey))
            ->first();
    }

    public function key(string $destination): string
    {
        return Str::ascii(mb_strtolower($this->clean($destination)));
    }

    private function clean(string $destination): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $destination));
    }

    /** @return Collection<string, string> */
    private function known(): Collection
    {
        if ($this->known !== null) {
            return $this->known;
        }

        $countries = Country::pluck('search_name')->flip();

        return $this->known = Trip::query()->toBase()->select('destination')
            ->unionAll(Hotel::query()->toBase()->select('destination'))
            ->pluck('destination')
            ->filter(fn (mixed $name): bool => is_string($name) && $this->clean($name) !== '')
            ->map(function (string $name) use ($countries): string {
                $name = $this->clean($name);
                $comma = strrpos($name, ',');
                if ($comma !== false && $comma > 0 && $countries->has($this->key(substr($name, $comma + 1)))) {
                    return rtrim(substr($name, 0, $comma));
                }

                return $name;
            })
            ->groupBy(fn (string $name): string => $this->key($name))
            ->map(fn (Collection $spellings): string => $spellings->countBy()->sortDesc()->keys()->first());
    }
}
