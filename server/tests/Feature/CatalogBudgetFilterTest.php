<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Departure;
use App\Models\Hotel;
use App\Models\HotelPackage;
use App\Models\HotelRate;
use App\Models\Label;
use App\Models\Trip;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CatalogBudgetFilterTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-12-01', 'Europe/Sarajevo'));
    }

    public function test_unknown_amenities_are_omitted_from_filter_links(): void
    {
        Label::factory()->create(['kind' => 'amenity', 'name' => 'Bazen']);
        $this->get(route('home', ['type' => 'hotel', 'amenities' => ['bazen', 'nepoznato']]))
            ->assertOk()->assertViewHas('filters', fn ($filters) => $filters['amenities'] === ['bazen'])
            ->assertDontSee('nepoznato');
    }

    public function test_month_and_exact_budget_select_one_departure_and_link_to_it(): void
    {
        $trip = Trip::factory()->create(['status' => 'published']);
        $departures = Departure::factory()->for($trip);
        $departures->create(['starts_at' => '2027-01-01', 'price' => '30']);
        $departures->create(['starts_at' => '2026-12-10', 'price' => '800']);
        $undisclosed = $departures->create(['starts_at' => '2026-12-05', 'ends_at' => '2026-12-06', 'price' => null]);
        $departures->create(['starts_at' => '2026-12-12', 'price' => '10', 'availability' => 'sold_out']);
        $match = $departures->create(['starts_at' => '2026-12-31', 'ends_at' => '2027-01-02', 'price' => '749.90', 'departure_place' => 'Tuzla', 'availability' => 'on_request']);
        $departures->create(['starts_at' => '2026-12-31', 'price' => '1000']);
        $listing = $this->get('/?month=2026-12&max_price=749,90')->assertOk()->assertSee('Prosinac 2026.')->assertSeeText('Pronađena je 1 ponuda.')
            ->assertSeeText('31.12.2026. – 02.01.2027.')->assertSeeText('749,90 KM')->assertDontSee('trip-card-upcoming');
        $offer = $listing->viewData('offers')->sole();
        $this->assertSame($match->id, $offer['match']['id']);
        $this->get($offer['url'])->assertOk()->assertViewHas('selected', fn ($selected) => $selected['id'] === $match->id);
        $this->get('/?month=2026-12&max_price=99')->assertViewHas('offers', fn ($offers) => $offers->isEmpty());
        $monthOnly = $this->get('/?month=2026-12')->assertOk()
            ->assertSeeTextInOrder(['05.12.2026. – 06.12.2026.', 'Polazak za 4 dana', 'Cijena na upit', 'Raspoloživost na upit']);
        $this->assertSame('2026-12-05', $monthOnly->viewData('offers')->sole()['next_date']);
        $this->assertSame('2 dana', $monthOnly->viewData('offers')->sole()['duration_label']);
        $this->get($monthOnly->viewData('offers')->sole()['url'])->assertViewHas('selected', fn ($selected) => $selected['id'] === $undisclosed->id);
    }

    public function test_trip_filtered_price_and_dates_use_one_departure_without_reordering_the_listing(): void
    {
        $trip = Trip::factory()->create(['status' => 'published', 'title' => 'Prvo putovanje']);
        $departures = Departure::factory()->for($trip);
        $departures->create(['starts_at' => '2026-12-18', 'price' => '180']);
        $departures->create(['starts_at' => '2026-12-16', 'price' => null]);
        $departures->create(['starts_at' => '2027-01-05', 'price' => '90']);
        $departures->create(['starts_at' => '2026-12-07', 'price' => '70', 'availability' => 'sold_out']);
        $departures->create(['starts_at' => '2026-12-24', 'price' => '120']);
        $minimum = $departures->create(['starts_at' => '2026-12-22', 'ends_at' => '2026-12-24', 'price' => '120']);
        $departures->create(['starts_at' => '2026-12-22', 'price' => '120']);
        $laterTrip = Trip::factory()->create(['status' => 'published', 'title' => 'Drugo putovanje']);
        Departure::factory()->for($laterTrip)->create(['starts_at' => '2026-12-19', 'price' => '150']);

        foreach (['month=2026-12', 'month=2026-12&max_price=120'] as $query) {
            $listing = $this->get('/?'.$query)->assertOk()
                ->assertSeeText('22.12.2026. – 24.12.2026.')->assertSeeText('120 KM')->assertSeeText('Već od:');
            $offers = $listing->viewData('offers');
            $this->assertSame($trip->id, $offers->first()['record']->id);
            $this->assertCount(str_contains($query, 'max_price') ? 1 : 2, $offers);
            $this->get($offers->first()['url'])->assertViewHas('selected', fn ($selected) => $selected['id'] === $minimum->id);
        }
    }

    public function test_upcoming_card_uses_the_earliest_departure_matching_destination_month_and_budget(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27', 'Europe/Sarajevo'));
        $trip = Trip::factory()->create(['status' => 'published', 'destination' => 'Beč']);
        $trip->countries()->attach(Country::where('code', 'AT')->sole());
        $departures = Departure::factory()->for($trip);
        $departures->create(['starts_at' => '2026-11-29', 'price' => '100']);
        $departures->create(['starts_at' => '2026-12-01', 'price' => '251']);
        $departures->create(['starts_at' => '2026-12-02', 'price' => '150', 'availability' => 'sold_out']);
        $first = $departures->create(['starts_at' => '2026-12-03', 'ends_at' => '2026-12-05', 'price' => '250', 'departure_place' => 'Orašje', 'availability' => 'available']);
        $departures->create(['starts_at' => '2026-12-03', 'price' => '175']);
        $departures->create(['starts_at' => '2026-12-04', 'price' => '125']);
        $other = Trip::factory()->create(['status' => 'published', 'destination' => 'Budimpešta']);
        $other->countries()->attach(Country::where('code', 'HU')->sole());
        Departure::factory()->for($other)->create(['starts_at' => '2026-12-01', 'price' => '175']);

        $listing = $this->get(route('home', ['q' => 'Bec', 'country' => 'AT', 'month' => '2026-12', 'max_price' => '250']))
            ->assertOk()->assertSeeTextInOrder(['03.12.2026. – 05.12.2026.', 'Polazak za 6 dana', 'Polazište: Orašje', '250 KM'])
            ->assertDontSeeText('Već od:');
        $offer = $listing->viewData('offers')->sole();
        $this->assertSame('2026-12-03', $offer['next_date']);
        $this->assertSame('3 dana', $offer['duration_label']);
        $listing->assertSee('href="'.e($offer['url']).'"', false);
        $this->get($offer['url'])->assertViewHas('selected', fn ($selected) => $selected['id'] === $first->id && $selected['price'] === '250.00');
    }

    #[TestWith(['2026-12-02', 'Polazak danas'])]
    #[TestWith(['2026-12-03', 'Polazak sutra'])]
    #[TestWith(['2026-12-16', 'Polazak za 14 dana'])]
    #[TestWith(['2026-12-17', null])]
    public function test_upcoming_window_counts_sarajevo_calendar_days(string $date, ?string $label): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 23:30', 'UTC'));
        $trip = Trip::factory()->create(['status' => 'published']);
        $departures = Departure::factory()->for($trip);
        $departures->create(['starts_at' => '2026-12-01', 'price' => '1']);
        $first = $departures->create(['starts_at' => $date, 'ends_at' => $date, 'price' => '200']);
        $departures->create(['starts_at' => '2026-12-25', 'price' => '100']);

        $listing = $this->get('/')->assertOk()->assertViewHas('featured', fn ($featured) => $featured->sole()['upcoming_label'] === null);
        $offer = $listing->viewData('offers')->sole();
        $this->assertSame($label, $offer['upcoming_label']);
        if ($label === null) {
            $listing->assertSeeText('Već od:')->assertDontSee('trip-card-upcoming');
            $this->assertNull($offer['match']);
        } else {
            $listing->assertSeeTextInOrder([$first->starts_at->format('d.m.Y.'), $label, '200 KM']);
            $this->assertSame($first->id, $offer['match']['id']);
        }
    }

    #[TestWith(['room_night'])]
    #[TestWith(['person_night'])]
    public function test_hotel_budget_only_accepts_nightly_rates_and_opens_matching_package(string $basis): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published']);
        $package = HotelPackage::factory()->for($hotel)->create(['price_basis' => 'room_package']);
        $unknown = HotelRate::factory()->for($package)->create(['starts_at' => '2027-06-01', 'price' => null]);
        HotelRate::factory()->for($package)->create(['starts_at' => '2027-06-02', 'price' => '1']);
        $nightly = HotelPackage::factory()->for($hotel)->create(['price_basis' => $basis]);
        $rate = HotelRate::factory()->for($nightly)->create(['starts_at' => '2027-06-03', 'price' => '199.99']);
        $listing = $this->get('/?type=hotel&max_price=200')->assertOk()
            ->assertSeeText('03.06.2027. – 04.06.2027.')
            ->assertSeeText($basis === 'room_night' ? 'po sobi / noć' : 'po osobi / noć')
            ->assertSeeText('199,99 KM')->assertSeeText('Raspoloživost na upit');
        $match = $listing->viewData('offers')->sole();
        $this->assertSame($basis, $match['match']['basis']);
        $this->get($match['url'])->assertOk()->assertViewHas('selected', fn ($selected) => $selected['id'] === $rate->id && $selected['package']->is($nightly));
        $this->get('/?type=hotel&max_price=10')->assertViewHas('offers', fn ($offers) => $offers->isEmpty());
        $this->get('/?type=hotel&month=2027-06')->assertOk()->assertSeeText('Na upit')
            ->assertViewHas('offers', fn ($offers) => $offers->sole()['match']['id'] === $unknown->id);
    }

    public function test_shortcuts_chips_and_pagination_use_the_matching_inventory(): void
    {
        $label = Label::resolveName('category', 'Ljeto');
        $label->update(['featured' => true]);
        Trip::factory()->count(13)->hasDepartures(1)->create(['status' => 'published'])
            ->each(fn (Trip $trip) => $trip->labels()->attach($label));
        $result = $this->get('/?month=2027-06&max_price=250')->assertOk()->assertSee('Ljeto')->assertSeeText('Pronađeno je 13 ponuda.');
        $this->assertCount(12, $result->viewData('offers'));
        $this->get($result->viewData('offers')->nextPageUrl())->assertSeeText('Pronađeno je 13 ponuda.')
            ->assertViewHas('offers', fn ($offers) => $offers->count() === 1);
        $this->get('/?month=2027-06&max_price=250&page=99')->assertSeeText('Pronađeno je 13 ponuda.')
            ->assertSeeText('Prikaži prvu stranicu')->assertDontSeeText('Trenutačno nema ponuda za ovaj odabir.');
        $this->assertSame(['type' => 'trip', 'month' => '2027-06'], collect($result->viewData('chips'))->firstWhere('field', 'max_price')['remaining']);
        $this->get('/?month=2027-06&max_price=0')->assertViewHas('shortcuts', fn ($shortcuts) => $shortcuts->pluck('slug')->all() === ['ljeto']);
        $this->get('/?type=hotel&month=2027-06')->assertOk()->assertSee('Lipanj 2027.')->assertSee('Pokušajte odabrati drugi mjesec.');
    }

    #[TestWith(['trip', ['transport' => 'bus']])]
    #[TestWith(['hotel', ['amenities' => ['bazen', 'wifi']]])]
    public function test_empty_state_recovery_clears_one_filter_at_a_time(string $type, array $typeFilters): void
    {
        foreach ($typeFilters['amenities'] ?? [] as $amenity) {
            Label::factory()->create(['kind' => 'amenity', 'name' => $amenity]);
        }
        $filters = [
            'type' => $type, 'q' => 'Čakovec', 'country' => 'HR', 'category' => 'ljeto',
            'month' => '2027-06', 'max_price' => '0',
        ] + $typeFilters;
        $response = $this->get(route('home', $filters + ['page' => 2]))->assertOk()->assertSeeText('Nema pronađenih ponuda.');
        $document = new DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new DOMXPath($document);

        foreach (['max_price' => 'Ukloni ograničenje cijene', 'month' => 'Prikaži sve mjesece'] as $field => $label) {
            $link = $xpath->query('//a[@data-clear-filter="'.$field.'"]')->item(0);
            $this->assertNotNull($link);
            $this->assertSame($label, trim($link->textContent));
            $parts = parse_url($link->getAttribute('href'));
            parse_str($parts['query'], $query);
            $this->assertEquals(Arr::except($filters, [$field]), $query);
            $this->assertSame('ponude', $parts['fragment']);
            $this->get($link->getAttribute('href'))->assertOk()->assertDontSee('data-clear-filter="'.$field.'"', false);
        }
    }

    #[TestWith(['trip'])]
    #[TestWith(['hotel'])]
    public function test_category_shortcut_toggles_and_keeps_other_filters(string $type): void
    {
        $label = Label::factory()->create(['name' => 'Advent 2026', 'featured' => true]);
        if ($type === 'hotel') {
            $offer = Hotel::factory()->has(HotelPackage::factory()->hasRates(1), 'packages')->create(['status' => 'published']);
            Label::factory()->create(['kind' => 'amenity', 'name' => 'Bazen']);
            $typeFilter = ['amenities' => ['bazen']];
        } else {
            $offer = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);
            $typeFilter = ['transport' => 'bus'];
        }
        $offer->labels()->attach($label);
        $filters = ['type' => $type, 'q' => 'Zagreb', 'country' => 'HR', 'month' => '2027-06', 'max_price' => '250'] + $typeFilter;
        $activeFilters = ['category' => $label->slug] + $filters;
        $id = 'shortcut-'.$label->id;

        $inactive = $this->get(route('home', $filters))->assertOk();
        $document = new DOMDocument;
        @$document->loadHTML($inactive->getContent());
        $shortcut = $document->getElementById($id);
        $this->assertFalse($shortcut->hasAttribute('aria-current'));
        $activateUrl = $shortcut->getAttribute('href');
        parse_str((string) parse_url($activateUrl, PHP_URL_QUERY), $applied);
        $this->assertEquals($activeFilters, $applied);

        $this->get($activateUrl)->assertOk()->assertViewHas('filters', fn ($applied) => $applied == $activeFilters);
        $paginated = $this->get(route('home', $activeFilters + ['page' => 2]))->assertOk();
        @$document->loadHTML($paginated->getContent());
        $shortcut = $document->getElementById($id);
        $this->assertSame('true', $shortcut->getAttribute('aria-current'));
        $removeUrl = $shortcut->getAttribute('href');
        parse_str((string) parse_url($removeUrl, PHP_URL_QUERY), $remaining);
        $this->assertEquals($filters, $remaining);
        $this->get($removeUrl)->assertOk()->assertViewHas('filters', fn ($applied) => $applied == $filters);
    }

    #[TestWith(['max_price=-1', 'Unesite iznos'])]
    #[TestWith(['max_price=10,999', 'Unesite iznos'])]
    #[TestWith(['max_price[]=10', 'Unesite iznos'])]
    #[TestWith(['month=2027-13', 'Odaberite mjesec'])]
    public function test_invalid_shared_filter_shows_a_field_error(string $query, string $message): void
    {
        $response = $this->get('/?'.$query)->assertOk()->assertSee($message)->assertDontSee('class="trip-card"', false);
        $this->assertMatchesRegularExpression('/data-filter-disclosure\s+open/', $response->getContent());
    }
}
