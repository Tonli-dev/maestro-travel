<?php

namespace Tests\Feature;

use App\Filament\Resources\Hotels\Pages\CreateHotel;
use App\Filament\Resources\Hotels\Pages\EditHotel;
use App\Filament\Resources\Labels\Pages\ManageLabels;
use App\Filament\Resources\Trips\Pages\CreateTrip;
use App\Models\Country;
use App\Models\Departure;
use App\Models\Hotel;
use App\Models\HotelPackage;
use App\Models\Label;
use App\Models\Trip;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SeasonalCatalogTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-14', 'Europe/Sarajevo'));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_category_country_and_all_selected_hotel_amenities_are_shareable(): void
    {
        $summer = Label::resolveName('category', 'Ljetovanje 2027');
        $croatia = Country::where('code', 'HR')->sole();
        $pool = Label::resolveName('amenity', 'Bazen');
        $parking = Label::resolveName('amenity', 'Besplatan parking');
        $beach = Label::resolveName('amenity', 'Privatna plaža');
        $hotel = Hotel::factory()->has(HotelPackage::factory()->hasRates(1), 'packages')
            ->create(['status' => 'published', 'country_id' => $croatia->id]);
        $hotel->labels()->attach([$summer->id, $pool->id, $parking->id, $beach->id]);
        $coastalTrip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);
        $coastalTrip->labels()->attach($summer);
        $coastalTrip->countries()->attach($croatia);
        $partial = Hotel::factory()->has(HotelPackage::factory()->hasRates(1), 'packages')
            ->create(['status' => 'published', 'country_id' => $croatia->id]);
        $partial->labels()->attach([$summer->id, $pool->id]);
        $inland = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);
        $inland->labels()->attach($summer);
        $base = ['category' => $summer->slug, 'country' => 'HR'];
        $hotels = ['type' => 'hotel'] + $base;
        $this->get(route('home', ['category' => $summer->slug]))->assertViewHas('offers', fn ($offers) => $offers->total() === 2);
        $this->get(route('home', $base))->assertOk()->assertViewHas('offers', fn ($offers) => $offers->total() === 1)
            ->assertSee(route('home', $hotels).'#ponude');
        $this->get(route('home', $hotels))->assertViewHas('offers', fn ($offers) => $offers->total() === 2);
        $this->get(route('home', $hotels + ['amenities' => ['bazen', 'bazen', 'besplatan-parking']]))
            ->assertOk()->assertViewHas('offers', fn ($offers) => $offers->pluck('title')->all() === [$hotel->name])
            ->assertSee(route('home', ['type' => 'trip'] + $base).'#ponude')
            ->assertSee('Ukloni filtar: Besplatan parking')->assertSee('id="catalog-transport"', false)->assertSeeText('Vlastiti prijevoz');
        $this->get(route('home', $hotels + ['q' => 'nema rezultata', 'amenities' => ['bazen']]))
            ->assertOk()->assertSee('Trenutačno nema ponuda')->assertSee('Ukloni filtar: Bazen')->assertSee('Očisti filtre');
        $this->get(route('hotels.show', $hotel->slug))->assertSeeTextInOrder(['Sadržaji', 'Bazen', 'Besplatan parking', 'Privatna plaža'])
            ->assertDontSee('class="offer-labels"', false)->assertSee('class="hotel-amenities"', false);
        $this->actingAs(User::factory()->active()->create())->get(route('admin.preview.hotels', $hotel))
            ->assertOk()->assertSeeText('Privatna plaža');
    }

    public function test_featured_shortcuts_require_a_current_matching_offer_of_the_active_type(): void
    {
        $advent = Label::factory()->create(['name' => 'Advent 2026', 'featured' => true]);
        foreach (['draft', 'archived', 'deleted', 'expired', 'sold_out'] as $state) {
            $trip = Trip::factory()->create(['status' => in_array($state, ['draft', 'archived']) ? $state : 'published']);
            $trip->labels()->attach($advent);
            Departure::factory()->for($trip)->create([
                'starts_at' => $state === 'expired' ? '2026-10-01' : '2026-12-01',
                'availability' => $state === 'sold_out' ? 'sold_out' : 'available',
            ]);
            if ($state === 'deleted') {
                $trip->delete();
            }
        }
        $this->get('/')->assertDontSee('Advent 2026');
        $published = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);
        $published->labels()->attach($advent);
        $this->get('/')->assertSeeInOrder(['id="catalog-search"', 'data-category="advent-2026"', 'id="catalog-category"'], false);
        $this->get('/?type=hotel')->assertDontSee('data-category="advent-2026"', false)->assertSee('Advent 2026');
        $this->get('/?region=unknown')->assertSee('data-category="advent-2026"', false);
        $advent->update(['featured' => false]);
        $this->get('/')->assertSee('Advent 2026')->assertDontSee('data-category="advent-2026"', false);
    }

    public function test_featured_navigation_uses_current_offers_and_has_no_category_limit(): void
    {
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);
        $hotel = Hotel::factory()->has(HotelPackage::factory()->hasRates(1), 'packages')->create(['status' => 'published']);
        $labels = Label::factory()->count(4)->create(['featured' => true]);
        $trip->labels()->attach($labels->pluck('id'));
        $hotelOnly = Label::factory()->create(['name' => 'Samo hoteli', 'featured' => true]);
        $hotel->labels()->attach($hotelOnly);
        $hidden = Label::factory()->create(['name' => 'Bez ponuda', 'featured' => true]);
        $response = $this->get('/')->assertOk()->assertDontSee($hidden->name);
        foreach ($labels as $label) {
            $response->assertSee(e(route('home', ['type' => 'trip', 'category' => $label->slug])).'#ponude', false);
        }
        $response->assertSee(e(route('home', ['type' => 'hotel', 'category' => $hotelOnly->slug])).'#ponude', false)
            ->assertSee('aria-label="Izdvojene kategorije"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'class="category-navigation"'));
        $this->assertMatchesRegularExpression('/id="featured-category-'.$hotelOnly->id.'"[^>]*data-catalog-filter data-scroll-to-catalog[^>]*#ponude"/', $response->getContent());
        $this->assertMatchesRegularExpression('/id="shortcut-'.$labels->first()->id.'"[^>]*data-catalog-filter(?![^>]*data-scroll-to-catalog)/', $response->getContent());
        $this->get(route('trips.show', $trip->slug))->assertSee($hotelOnly->name)
            ->assertDontSee('data-scroll-to-catalog', false);
        $filtered = $this->get(route('home', ['type' => 'hotel', 'category' => $hotelOnly->slug]))
            ->assertViewHas('offers', fn ($offers) => $offers->total() === 1);
        $this->assertMatchesRegularExpression('/aria-current="true"\s*>Samo hoteli<\/a>/', $filtered->getContent());
    }

    public function test_featured_shortcuts_in_each_catalog_require_an_eligible_offer_in_that_catalog(): void
    {
        $featured = Label::factory()->create(['featured' => true]);
        $recommendation = Label::resolveName('category', 'Naša preporuka');
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);
        $trip->categories()->attach($featured);
        $hotel = Hotel::factory()->create(['status' => 'published']);
        $hotel->categories()->attach($featured);
        $shortcut = 'id="shortcut-'.$featured->id.'"';

        $this->get('/?type=trip')->assertSee($shortcut, false);
        $this->get('/?type=hotel')->assertSee($shortcut, false);
        $this->get('/?type=recommendations')->assertDontSee($shortcut, false);

        $trip->categories()->attach($recommendation);
        $this->get('/?type=recommendations')->assertSee($shortcut, false);
        $trip->delete();
        $this->get('/?type=recommendations')->assertDontSee($shortcut, false);
        $this->get('/?type=hotel')->assertSee($shortcut, false);

        $hotel->categories()->attach($recommendation);
        $this->get('/?type=recommendations')->assertSee($shortcut, false);
        $hotel->update(['status' => 'draft']);
        foreach (['trip', 'hotel', 'recommendations'] as $type) {
            $this->get('/?type='.$type)->assertDontSee($shortcut, false)
                ->assertDontSee('id="featured-category-'.$featured->id.'"', false);
        }
    }

    public function test_advent_and_summer_featured_links_use_plain_category_markup(): void
    {
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);
        foreach (['Bečki ADVENT 2031', 'LJETOVANJE 2031'] as $name) {
            $label = Label::factory()->create(['name' => $name, 'featured' => true]);
            $trip->labels()->attach($label);
        }

        $response = $this->get('/')->assertOk()
            ->assertDontSee('category-advent')->assertDontSee('category-summer')
            ->assertDontSee('advent-ornament')->assertDontSee('summer-icon');
        $dom = new \DOMDocument;
        @$dom->loadHTML($response->getContent());
        $xpath = new \DOMXPath($dom);
        $this->assertCount(2, $xpath->query('//a[starts-with(@id, "featured-category-") and not(*)]'));
        $this->assertCount(2, $xpath->query('//a[starts-with(@id, "shortcut-") and not(*)]'));
    }

    public function test_summer_toolbar_link_filters_hotels_by_the_exact_assigned_category(): void
    {
        $summer = Label::resolveName('category', 'Ljetovanje', true);
        $year = Label::resolveName('category', 'Ljetovanje 2027');
        $hotel = Hotel::factory()->create(['status' => 'published']);
        $hotel->labels()->attach([$summer->id, $year->id]);
        Hotel::factory()->create(['status' => 'published'])->categories()->attach($year);
        Trip::factory()->hasDepartures(1)->create(['status' => 'published'])->categories()->attach($summer);

        $url = route('home', ['type' => 'hotel', 'category' => $summer->slug]).'#ponude';
        $this->get('/')->assertSee(e($url).'">Ljetovanja</a>', false);
        $this->get($url)->assertOk()->assertViewHas('offers', fn ($offers) => $offers->sole()['record']->is($hotel));
    }

    public function test_recommendations_use_the_shared_category_and_public_eligibility(): void
    {
        $url = route('home', ['type' => 'recommendations']).'#ponude';
        $this->get('/')->assertSee(e($url).'">Naša preporuka</a>', false);
        $this->get($url)->assertOk()->assertViewHas('offers', fn ($offers) => $offers->isEmpty());
        $category = Label::resolveName('category', 'Naša preporuka');
        $hotel = Hotel::factory()->create(['status' => 'published']);
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);
        $hotel->categories()->attach($category);
        $trip->categories()->attach($category);
        Hotel::factory()->create()->categories()->attach($category);
        $deleted = Hotel::factory()->create(['status' => 'published']);
        $deleted->categories()->attach($category);
        $deleted->delete();
        Trip::factory()->create(['status' => 'published'])->categories()->attach($category);

        $otherHotel = Hotel::factory()->create(['status' => 'published']);
        $otherTrip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);

        $this->get($url)->assertOk()->assertSeeText('Naše preporuke')
            ->assertViewHas('offers', fn ($offers) => $offers->pluck('title')->all() === [$hotel->name, $trip->title]);
        $this->get('/?type=recommendations&q='.urlencode($hotel->name))
            ->assertViewHas('offers', fn ($offers) => $offers->pluck('title')->all() === [$hotel->name]);
        $this->get('/?type=hotel')->assertViewHas('offers', fn ($offers) => $offers->contains(fn ($offer) => $offer['record']->is($otherHotel)) && $offers->every(fn ($offer) => $offer['type'] === 'hotel'));
        $this->get('/?type=trip')->assertViewHas('offers', fn ($offers) => $offers->contains(fn ($offer) => $offer['record']->is($otherTrip)) && $offers->every(fn ($offer) => $offer['type'] === 'trip'));

        foreach ([$hotel, $trip] as $record) {
            $route = $record instanceof Hotel ? 'hotels.show' : 'trips.show';
            $this->get(route($route, [$record->slug, 'catalog' => ['type' => 'recommendations', 'page' => 1]]))
                ->assertOk()->assertSee(e(route('home', ['type' => 'recommendations', 'page' => 1])).'#catalog-results', false);
        }
    }

    public function test_recommendations_paginate_across_both_offer_types(): void
    {
        $category = Label::resolveName('category', 'Naša preporuka');
        Hotel::factory()->count(12)->create(['status' => 'published'])->each(fn (Hotel $hotel) => $hotel->categories()->attach($category));
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);
        $trip->categories()->attach($category);

        $this->get('/?type=recommendations')->assertViewHas('offers', fn ($offers) => $offers->total() === 13 && $offers->count() === 12);
        $this->get('/?type=recommendations&page=2')->assertViewHas('offers', fn ($offers) => $offers->sole()['record']->is($trip));
    }

    public function test_featured_navigation_preserves_compatible_filters_and_offer_type(): void
    {
        $both = Label::factory()->create(['name' => 'Skijanje', 'featured' => true]);
        $tripOnly = Label::factory()->create(['name' => 'Izleti', 'featured' => true]);
        $hotelOnly = Label::factory()->create(['name' => 'Smještaj', 'featured' => true]);
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);
        $trip->labels()->attach([$both->id, $tripOnly->id]);
        $hotel = Hotel::factory()->has(HotelPackage::factory()->hasRates(1), 'packages')->create(['status' => 'published']);
        $hotel->labels()->attach([$both->id, $hotelOnly->id]);
        $amenity = Label::factory()->create(['kind' => 'amenity', 'name' => 'Bazen']);
        $hotel->labels()->attach($amenity);
        $filters = ['type' => 'hotel', 'category' => $both->slug, 'q' => 'Alpe', 'country' => 'BA', 'month' => '2027-01', 'max_price' => '100', 'amenities' => [$amenity->slug], 'page' => 2];
        $response = $this->get(route('home', $filters))->assertOk()->assertSee('aria-label="Brzi filtri kategorija"', false);
        $dom = new \DOMDocument;
        @$dom->loadHTML($response->getContent());
        $xpath = new \DOMXPath($dom);
        $links = [];
        foreach ($xpath->query('//nav[contains(concat(" ", normalize-space(@class), " "), " category-navigation ")]//a') as $link) {
            parse_str(parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);
            $links[$link->textContent] = $query;
        }
        $expected = $filters;
        unset($expected['page'], $expected['month'], $expected['max_price']);
        $this->assertEquals($expected, $links['Skijanje']);
        $expected['category'] = $hotelOnly->slug;
        $this->assertEquals($expected, $links['Smještaj']);
        $this->assertEquals(['type' => 'trip', 'category' => $tripOnly->slug, 'q' => 'Alpe', 'country' => 'BA'], $links['Izleti']);

        $tripFilters = ['type' => 'trip', 'category' => $both->slug, 'transport' => 'bus', 'max_price' => '150', 'month' => '2027-01'];
        $tripPage = $this->get(route('home', $tripFilters))->assertOk();
        $dom = new \DOMDocument;
        @$dom->loadHTML($tripPage->getContent());
        $xpath = new \DOMXPath($dom);
        foreach ($xpath->query('//nav[contains(concat(" ", normalize-space(@class), " "), " category-navigation ")]//a') as $link) {
            parse_str(parse_url($link->getAttribute('href'), PHP_URL_QUERY), $query);
            $links[$link->textContent] = $query;
        }
        $this->assertEquals($tripFilters, $links['Skijanje']);
        $this->assertEquals(['type' => 'hotel', 'category' => $hotelOnly->slug], $links['Smještaj']);
    }

    public function test_admin_can_create_reuse_rename_and_remove_labels_without_crossing_groups(): void
    {
        $this->actingAs(User::factory()->active()->create());
        $region = Label::resolveName('region', 'Jadran');
        $pool = Label::resolveName('amenity', 'Bazen');
        Livewire::test(CreateHotel::class)
            ->fillForm(['name' => 'Hotel uz more', 'destination' => 'Split', 'amenities' => [$pool->id]])
            ->callAction(TestAction::make('createOption')->schemaComponent('categories'), data: ['name' => 'Ljetovanje 2027'])
            ->assertHasNoFormErrors()->call('create')->assertHasNoFormErrors();
        $hotel = Hotel::sole();
        $summer = $hotel->categories()->sole();
        $hotel->regions()->attach($region);
        $this->assertTrue($hotel->amenities()->sole()->is($pool));
        $edit = Livewire::test(EditHotel::class, ['record' => $hotel->id]);
        $edit->callAction(TestAction::make('createOption')->schemaComponent('categories'), data: ['name' => '  LJETOVANJE   2027  '])
            ->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseCount('labels', 3);
        $this->assertDatabaseCount('hotel_labels', 3);
        $this->assertTrue($hotel->regions()->sole()->is($region));
        $this->assertTrue($hotel->categories()->sole()->is($summer));

        Livewire::test(CreateTrip::class)->fillForm(['title' => 'Primjer', 'destination' => 'Split', 'categories' => [$pool->id]])
            ->call('create')->assertHasFormErrors();
        $this->assertDatabaseCount('trip_labels', 0);
        $admin = Livewire::test(ManageLabels::class)->assertCanNotSeeTableRecords([$region]);
        $admin->callAction('create', data: ['kind' => 'region', 'name' => 'Nova regija'])->assertHasFormErrors(['kind']);
        $this->assertDatabaseCount('labels', 3);
        $admin = Livewire::test(ManageLabels::class);
        $admin->callAction(TestAction::make('edit')->table($summer), data: ['name' => 'Ljeto 2027', 'featured' => true])->assertHasNoFormErrors();
        $summer->refresh();
        $this->assertSame('Ljeto 2027', $summer->name);
        $this->assertTrue($summer->featured);
        $this->assertSame('ljetovanje-2027', $summer->slug);
        $hotel->update(['status' => 'published']);
        HotelPackage::factory()->for($hotel)->hasRates(1)->create();
        $this->get('/?type=hotel&category=ljetovanje-2027')->assertSeeText('Ljeto 2027')->assertViewHas('offers', fn ($offers) => $offers->total() === 1);
        $admin->callAction(TestAction::make('delete')->table($pool));
        $this->assertDatabaseMissing('hotel_labels', ['label_id' => $pool->id]);
    }

    public function test_labels_can_be_filtered_by_group(): void
    {
        $this->actingAs(User::factory()->active()->create());
        $category = Label::resolveName('category', 'Advent 2026');
        $amenity = Label::resolveName('amenity', 'Bazen');
        $region = Label::resolveName('region', 'Jadran');

        Livewire::test(ManageLabels::class)
            ->assertCanSeeTableRecords([$category, $amenity])->assertCanNotSeeTableRecords([$region])
            ->set('activeTab', 'kategorije')->assertCanSeeTableRecords([$category])->assertCanNotSeeTableRecords([$amenity, $region])
            ->set('activeTab', 'sadrzaji')->assertCanSeeTableRecords([$amenity])->assertCanNotSeeTableRecords([$category, $region])
            ->set('activeTab', 'sve')->assertCanSeeTableRecords([$category, $amenity])->assertCanNotSeeTableRecords([$region]);
    }

    public function test_category_featured_icon_toggles_with_one_click_and_other_groups_cannot_be_featured(): void
    {
        $this->actingAs(User::factory()->active()->create());
        $category = Label::resolveName('category', 'Advent 2026');
        $region = Label::resolveName('region', 'Jadran');
        $amenity = Label::resolveName('amenity', 'Bazen');

        $admin = Livewire::test(ManageLabels::class)
            ->assertSee('Kliknite da izdvojite kategoriju kao prečac na naslovnici.')
            ->assertSee('Samo kategorije mogu biti izdvojene.');
        $admin->callTableColumnAction('featured', $category);
        $this->assertTrue($category->fresh()->featured);
        $admin->callTableColumnAction('featured', $category);
        $this->assertFalse($category->fresh()->featured);

        $admin->assertCanNotSeeTableRecords([$region]);
        $admin->callTableColumnAction('featured', $amenity);
        $this->assertFalse($amenity->fresh()->featured);
    }

    public function test_pagination_keeps_filters_without_querying_legacy_hotel_rates(): void
    {
        $country = Country::where('code', 'BA')->sole();
        Trip::factory()->count(14)->hasDepartures(1)->create(['status' => 'published', 'destination' => 'Orašje'])
            ->each(fn (Trip $trip) => $trip->countries()->attach($country));
        DB::enableQueryLog();
        $this->get('/?country=BA&q=orasje')->assertOk()->assertViewHas('offers', function ($offers): bool {
            $this->assertStringContainsString('country=BA', $offers->nextPageUrl());

            return $offers->count() === 12 && $offers->total() === 14;
        });
        $listingQueries = collect(DB::getQueryLog())->pluck('query')->reject(fn ($sql) => str_contains($sql, 'has_current_trips'));
        $this->assertStringNotContainsString('hotel_rates', $listingQueries->implode(' '));
        $this->assertStringNotContainsString('hotel_packages', $listingQueries->implode(' '));
        DB::disableQueryLog();
        $this->get('/?country=BA&q=orasje&page=2')->assertViewHas('offers', fn ($offers) => $offers->count() === 2);
    }
}
