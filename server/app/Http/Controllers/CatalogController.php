<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Hotel;
use App\Models\Label;
use App\Models\Trip;
use App\Support\CatalogListing;
use App\Support\CatalogPresentation;
use App\Support\HotelDetailPresentation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CatalogController extends Controller
{
    private const MAX_AMENITIES = 24;

    public function index(Request $request, CatalogListing $listing): Response|RedirectResponse
    {
        $rules = $this->filterRules();
        $amenities = $request->query('amenities');
        if (is_array($amenities) && count($amenities) > self::MAX_AMENITIES) {
            unset($rules['amenities.*']);
        }
        $validator = Validator::make($request->query(), $rules);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                throw new ValidationException($validator);
            }

            return redirect()->route('home', ['filter_error' => 1]);
        }
        $filters = $validator->validated();
        $filters = array_filter($filters, fn ($value) => filled($value));
        $filters['type'] ??= 'trip';
        $country = $request->query('country');
        if (is_string($country) && preg_match('/^[a-z]{2}$/iD', $country)) {
            $code = strtoupper($country);
            if (Country::where('code', $code)->exists()) {
                $filters['country'] = $code;
            }
        }
        if ($filters['type'] === 'hotel') {
            unset($filters['transport']);
            if (isset($filters['amenities'])) {
                $known = Label::query()->where('kind', 'amenity')->whereIn('slug', $filters['amenities'])->pluck('slug')->all();
                $filters['amenities'] = array_values(array_intersect(array_unique($filters['amenities']), $known));
                if ($filters['amenities'] === []) {
                    unset($filters['amenities']);
                }
            }
        } else {
            unset($filters['amenities']);
        }

        $periodBudget = Validator::make($request->only('month', 'max_price'), $this->periodRules(), [
            'month.*' => 'Odaberite mjesec u obliku GGGG-MM.',
            'max_price.*' => 'Unesite iznos od 0 do 99.999.999,99 KM s najviše dvije decimale.',
        ]);
        $filterErrors = $periodBudget->errors();
        foreach (['month', 'max_price'] as $field) {
            if ($request->filled($field) && ! $filterErrors->has($field)) {
                $filters[$field] = str_replace(',', '.', $request->input($field));
            }
        }

        $results = $listing->results($filters);

        return response()->view('catalog.index', $results + [
            'seo' => $this->listingSeo($request, $filters['type'], $results['offers']),
            'invalidFilters' => $request->query('filter_error') === '1',
            'filterErrors' => $filterErrors,
            'budgetInput' => is_string($request->input('max_price')) ? str_replace('.', ',', $request->input('max_price')) : '',
        ])->header('Cache-Control', 'public, no-cache, must-revalidate');
    }

    public function trip(Trip $trip, Request $request, CatalogPresentation $catalog): View
    {
        abort_unless($trip->status === 'published', 404);

        return view('catalog.show', $catalog->detail($trip, $request) + [
            'catalogContext' => $this->returnContext($request, 'trip'),
        ]);
    }

    public function hotel(Hotel $hotel, Request $request, HotelDetailPresentation $hotels): View
    {
        abort_unless($hotel->status === 'published', 404);

        return view('catalog.hotel', $hotels->detail($hotel, $request) + [
            'catalogContext' => $this->returnContext($request, 'hotel'),
        ]);
    }

    /**
     * Unfiltered trip and hotel lists (and their pages) are indexable; search and filter results are not.
     *
     * @return array{canonical: string, indexable: bool, hotels: bool, page: int}
     */
    private function listingSeo(Request $request, string $type, LengthAwarePaginator $offers): array
    {
        $page = $offers->currentPage();
        $hotels = $type === 'hotel';
        $onlyListingParameters = collect($request->query())->except(['type', 'page'])->isEmpty();

        return [
            'canonical' => route('home', array_filter(['type' => $hotels ? 'hotel' : null, 'page' => $page > 1 ? $page : null])),
            'indexable' => $onlyListingParameters && ! ($page > 1 && $offers->isEmpty()),
            'hotels' => $hotels,
            'page' => $page,
        ];
    }

    /** @return array<string, mixed> */
    private function returnContext(Request $request, string $type): array
    {
        $rules = $this->filterRules() + $this->periodRules();
        unset($rules[$type === 'hotel' ? 'transport' : 'amenities']);
        if ($type === 'trip') {
            unset($rules['amenities.*']);
        }

        $rules['type'] = ['required', Rule::in([$type])];
        $rules['country'] = ['nullable', 'string', 'regex:/^[A-Z]{2}$/D', Rule::exists(Country::class, 'code')];
        $rules['page'] = ['sometimes', 'required', 'integer', 'min:1'];
        $fields = array_filter(array_keys($rules), fn (string $field): bool => ! str_contains($field, '.'));
        $validator = Validator::make(
            ['catalog' => $request->query('catalog')],
            ['catalog' => ['required', 'array:'.implode(',', $fields)]] + collect($rules)->mapWithKeys(
                fn (array $rule, string $field): array => ['catalog.'.$field => $rule],
            )->all(),
        );
        if ($validator->fails()) {
            return [];
        }

        $context = array_filter($validator->validated()['catalog'], fn ($value) => filled($value));
        if (isset($context['max_price'])) {
            $context['max_price'] = str_replace(',', '.', $context['max_price']);
        }
        if (isset($context['amenities'])) {
            $context['amenities'] = array_values(array_unique($context['amenities']));
        }

        return $context;
    }

    /** @return array<string, list<mixed>> */
    private function filterRules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:200'],
            'type' => ['nullable', Rule::in(['trip', 'hotel'])],
            'transport' => ['nullable', Rule::in(array_keys(CatalogPresentation::TRANSPORT))],
            'category' => ['nullable', 'string', 'max:255'],
            'amenities' => ['nullable', 'array', 'list', 'max:'.self::MAX_AMENITIES],
            'amenities.*' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array<string, list<string>> */
    private function periodRules(): array
    {
        return [
            'month' => ['nullable', 'string', 'date_format:Y-m'],
            'max_price' => ['nullable', 'string', 'regex:/^[0-9]{1,8}(?:[.,][0-9]{1,2})?$/D'],
        ];
    }
}
