<?php

namespace App\Support;

use App\Models\Country;
use App\Models\Departure;
use App\Models\Hotel;
use App\Models\HotelRate;
use App\Models\InstagramPost;
use App\Models\Label;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CatalogListing
{
    public function __construct(private CatalogPresentation $catalog) {}

    /** @param array{type: string, q?: string, transport?: string, category?: string, country?: string, amenities?: list<string>, month?: string, max_price?: string} $filters */
    public function results(array $filters): array
    {
        $hotel = $filters['type'] === 'hotel';
        $active = $this->current($hotel);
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
        if (isset($filters['month']) || isset($filters['max_price'])) {
            $matching = function (Builder|Relation $dates) use ($filters, $hotel): void {
                $this->catalog->eligible($dates);
                if (isset($filters['month'])) {
                    $dates->where('starts_at', '>=', $filters['month'].'-01')
                        ->where('starts_at', '<', Carbon::parse($filters['month'].'-01')->addMonth()->toDateString());
                }
                if (isset($filters['max_price'])) {
                    $dates->where('price', '<=', $filters['max_price']);
                    if ($hotel) {
                        $dates->whereHas('hotelPackage', fn (Builder $package) => $package->whereIn('price_basis', ['person_night', 'room_night']));
                    }
                }
            };
            $query->whereHas($hotel ? 'rates' : 'departures', $matching);
        }
        $months = $this->months($hotel, $filters['month'] ?? null);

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
            $query->where('transport', $filters['transport']);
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

        $offers = $this->ordered($query, $hotel, $matching)->paginate(12)->appends($filters)->fragment('ponude');
        $context = $filters + ['page' => $offers->currentPage()];
        $offers->through(fn ($record) => $this->catalog->offer($record, matched: $matching !== null, context: $context, highlightUpcoming: ! $hotel));
        $featured = $this->featured();
        $availableTransports = $hotel ? [] : (clone $active)->whereNotNull('transport')->distinct()->pluck('transport')->all();

        $instagramPosts = InstagramPost::query()->ordered()->limit(InstagramPost::MAX_POSTS)->get();

        return compact('offers', 'months', 'featured', 'filters', 'shortcuts', 'availableTransports', 'instagramPosts', 'countryChoices') + [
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
        $starred = $this->ordered($this->current(false)->where('is_featured', true), false)->get();
        $trips = $starred->isNotEmpty() ? $starred : $this->ordered($this->current(false), false)->limit(3)->get();

        return $trips->map(fn (Trip $trip) => $this->catalog->offer($trip, matched: true));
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

        return $query->where('status', 'published')->whereHas($hotel ? 'rates' : 'departures', $this->catalog->eligible(...));
    }

    private function ordered(Builder $query, bool $hotel, ?callable $matching = null): Builder
    {
        $dates = $hotel ? 'rates' : 'departures';

        return $query->withMin([$dates.' as next_date' => $matching ?? $this->catalog->eligible(...)], 'starts_at')
            ->with([$hotel ? 'packages.rates' : 'departures' => $matching ?? $this->catalog->future(...)])
            ->when($hotel, fn (Builder $query) => $query->with('amenities'))
            ->orderBy('next_date')->orderBy($hotel ? 'name' : 'title')->orderBy('id');
    }

    private function months(bool $hotel, ?string $selected): Collection
    {
        $dates = $hotel ? HotelRate::query() : Departure::query();
        $this->catalog->eligible($dates);
        $months = $dates->whereHas($hotel ? 'hotelPackage.hotel' : 'trip', fn (Builder $offer) => $offer->where('status', 'published'))
            ->selectRaw('substr(starts_at, 1, 7) as month')->distinct()->pluck('month');
        if ($selected !== null) {
            $months->push($selected);
        }

        return $months->unique()->sort()->mapWithKeys(fn (string $month) => [$month => $this->monthLabel($month)]);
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
                    'max_price' => 'Do '.CatalogPresentation::money($item).($filters['type'] === 'hotel' ? '/noć' : ' po osobi'),
                    'transport' => CatalogPresentation::TRANSPORT[$item],
                    default => $labels->where('kind', $kind)->firstWhere('slug', $item)?->name ?? $item,
                };
                $chips[] = ['field' => $field, 'value' => $item, 'name' => $name, 'remaining' => $remaining];
            }
        }

        return $chips;
    }
}
