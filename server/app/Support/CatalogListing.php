<?php

namespace App\Support;

use App\Models\Country;
use App\Models\Hotel;
use App\Models\InstagramPost;
use App\Models\Label;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CatalogListing
{
    public function __construct(private CatalogPresentation $catalog) {}

    /** @param array{type: string, q?: string, transport?: string, category?: string, country?: string, amenities?: list<string>, month?: string, max_price?: string} $filters */
    public function results(array $filters, bool $recommendedOnly = false, array $catalogContext = []): array
    {
        if ($filters['type'] === 'recommendations') {
            return $this->recommendedResults($filters);
        }
        $hotel = $filters['type'] === 'hotel';
        $active = $this->current($hotel);
        if ($recommendedOnly) {
            $active->whereHas('categories', fn (Builder $query) => $query->where('name_key', Label::nameKey('Naša preporuka')));
        }
        $offerRelation = $hotel ? 'hotels' : 'trips';
        $currentOffer = fn (Builder $query) => $query->whereIn(
            $query->qualifyColumn('id'), (clone $active)->select('id'),
        );
        $choices = Label::whereIn('kind', $hotel ? ['category', 'amenity'] : ['category'])
            ->whereHas($offerRelation, $currentOffer)->orderBy('name')->get();
        $countryChoices = Country::whereHas($offerRelation, $currentOffer)
            ->when(isset($filters['country']), fn (Builder $query) => $query->orWhere('code', $filters['country']))
            ->orderBy('search_name')->orderBy('code')->pluck('name', 'code');
        $countryRelation = $hotel ? 'country' : 'countries';
        $query = clone $active;
        $matching = null;
        if (! $hotel && (isset($filters['month']) || isset($filters['max_price']))) {
            $matching = function (Builder|Relation $dates) use ($filters): void {
                $this->catalog->eligible($dates);
                if (isset($filters['month'])) {
                    $dates->where('starts_at', '>=', $filters['month'].'-01')
                        ->where('starts_at', '<', Carbon::parse($filters['month'].'-01')->addMonth()->toDateString());
                }
                if (isset($filters['max_price'])) {
                    $dates->where('price', '<=', $filters['max_price']);
                }
            };
            $query->whereHas('departures', $matching);
        }

        if (isset($filters['q'])) {
            $terms = preg_split('/\s+/', $this->catalog->normalize($filters['q']), flags: PREG_SPLIT_NO_EMPTY);
            foreach (array_unique($terms) as $term) {
                $search = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
                $query->where(fn (Builder $offer) => $offer
                    ->whereRaw("search_text LIKE ? ESCAPE '!'", ['%'.$search.'%'])
                    ->orWhereHas($countryRelation, fn (Builder $country) => $country->matchingName($term)));
            }
        }
        if (isset($filters['transport'])) {
            if (! $hotel) {
                $query->where('transport', $filters['transport']);
            } elseif ($filters['transport'] !== 'own') {
                $query->whereRaw('1 = 0');
            }
        }
        if (isset($filters['country'])) {
            $query->whereHas($countryRelation, fn (Builder $country) => $country->where('code', $filters['country']));
        }
        if (isset($filters['amenities'])) {
            $amenities = $filters['amenities'];
            $query->whereHas('amenities', fn (Builder $q) => $q->whereIn('slug', $amenities), '=', count($amenities));
        }

        $shortcuts = $choices->where('kind', 'category')->where('featured', true)->values();
        if (isset($filters['category'])) {
            $query->whereHas('categories', fn (Builder $q) => $q->where('slug', $filters['category']));
        }
        $offers = $this->ordered($query, $hotel, $matching)->paginate($recommendedOnly ? PHP_INT_MAX : 12, page: $recommendedOnly ? 1 : null)->appends($filters)->fragment('ponude');
        $context = $catalogContext ?: $filters + ['page' => $offers->currentPage()];
        $offers->through(fn (Trip|Hotel $record) => $record instanceof Hotel
            ? $this->catalog->hotelOffer($record, $context)
            : $this->catalog->offer($record, matched: $matching !== null, context: $context, highlightUpcoming: true));
        $featured = $this->featured();
        $availableTransports = $hotel ? ['own'] : (clone $active)->whereNotNull('transport')->distinct()->pluck('transport')->all();

        $instagramPosts = InstagramPost::query()->ordered()->limit(InstagramPost::MAX_POSTS)->get();

        return compact('offers', 'featured', 'filters', 'shortcuts', 'availableTransports', 'instagramPosts', 'countryChoices') + [
            'choices' => $choices->groupBy('kind'),
            'chips' => $this->chips($filters, $countryChoices),
            'preview' => false,
        ];
    }

    /**
     * Hero carousel: every starred current trip, by next date. Without one, the first three current trips.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function featured(): Collection
    {
        $trips = $this->ordered($this->current(false)->where('is_featured', true), false)->get();
        $hotels = $this->ordered($this->current(true)->where('is_featured', true), true)->get();
        if ($trips->isEmpty() && $hotels->isEmpty()) {
            $trips = $this->ordered($this->current(false), false)->limit(3)->get();
        }

        return $trips->map(fn (Trip $trip) => $this->catalog->offer($trip, matched: true))
            ->concat($hotels->map(fn (Hotel $hotel) => $this->catalog->hotelOffer($hotel)));
    }

    private function recommendedResults(array $filters): array
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $context = $filters + ['page' => $page];
        $hotels = $this->results(['type' => 'hotel'] + $filters, true, $context);
        $trips = $this->results(['type' => 'trip'] + $filters, true, $context);
        $combined = $hotels['offers']->getCollection()->concat($trips['offers']->getCollection());
        $offers = new LengthAwarePaginator($combined->forPage($page, 12)->values(), $combined->count(), 12, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ]);
        $offers->appends($filters)->fragment('ponude');
        $choices = $hotels['choices']->get('category', collect())->concat($trips['choices']->get('category', collect()))->unique('id')->sortBy('name')->values();
        $countries = $hotels['countryChoices']->union($trips['countryChoices'])->sort();

        return array_replace($trips, [
            'offers' => $offers,
            'filters' => $filters,
            'choices' => collect(['category' => $choices]),
            'shortcuts' => $choices->where('featured', true)->values(),
            'countryChoices' => $countries,
            'availableTransports' => array_unique([...$hotels['availableTransports'], ...$trips['availableTransports']]),
            'chips' => $this->chips($filters, $countries),
        ]);
    }

    /** Featured navigation categories with eligible public offers, preferring trips. */
    public function navigationCategories(): Collection
    {
        $trips = $this->current(false)->select('id');
        $hotels = $this->current(true)->select('id');

        return Label::query()->where('kind', 'category')->where('featured', true)
            ->where(function (Builder $query) use ($trips, $hotels): void {
                $query->whereHas('trips', fn (Builder $offer) => $offer->whereIn($offer->qualifyColumn('id'), $trips))
                    ->orWhereHas('hotels', fn (Builder $offer) => $offer->whereIn($offer->qualifyColumn('id'), $hotels));
            })
            ->withExists([
                'trips as has_current_trips' => fn (Builder $offer) => $offer->whereIn($offer->qualifyColumn('id'), $trips),
                'hotels as has_current_hotels' => fn (Builder $offer) => $offer->whereIn($offer->qualifyColumn('id'), $hotels),
            ])
            ->orderBy('name')->get();
    }

    private function current(bool $hotel): Builder
    {
        $query = $hotel ? Hotel::query() : Trip::query();

        return $query->where('status', 'published')
            ->when(! $hotel, fn (Builder $query) => $query->whereHas('departures', $this->catalog->eligible(...)));
    }

    private function ordered(Builder $query, bool $hotel, ?callable $matching = null): Builder
    {
        if ($hotel) {
            return $query->with('amenities')->orderBy('name')->orderBy('id');
        }

        return $query->withMin(['departures as next_date' => $matching ?? $this->catalog->eligible(...)], 'starts_at')
            ->with(['departures' => $matching ?? $this->catalog->future(...)])
            ->orderBy('next_date')->orderBy('title')->orderBy('id');
    }

    private function monthLabel(string $month): string
    {
        return Str::ucfirst(Carbon::parse($month.'-01')->locale('hr')->translatedFormat('F Y.'));
    }

    private function chips(array $filters, Collection $countryChoices): array
    {
        $chips = [];
        $selectedSlugs = array_merge(Arr::only($filters, ['category']), $filters['amenities'] ?? []);
        $labels = $selectedSlugs === [] ? collect() : Label::whereIn('slug', $selectedSlugs)->get();
        foreach (Arr::except($filters, ['type']) as $field => $value) {
            foreach (Arr::wrap($value) as $item) {
                $remaining = Arr::except($filters, [$field]);
                if ($field === 'amenities') {
                    $others = array_values(array_diff($value, [$item]));
                    if ($others !== []) {
                        $remaining[$field] = $others;
                    }
                }
                $kind = $field === 'amenities' ? 'amenity' : $field;
                $name = match ($field) {
                    'q' => $item,
                    'country' => $countryChoices->get($item, $item),
                    'month' => $this->monthLabel($item),
                    'max_price' => 'Do '.CatalogPresentation::money($item).' po osobi',
                    'transport' => CatalogPresentation::TRANSPORT[$item],
                    default => $labels->where('kind', $kind)->firstWhere('slug', $item)?->name ?? $item,
                };
                $chips[] = ['field' => $field, 'value' => $item, 'name' => $name, 'remaining' => $remaining];
            }
        }

        return $chips;
    }
}
