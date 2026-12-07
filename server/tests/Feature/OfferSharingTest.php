<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Departure;
use App\Models\Hotel;
use App\Models\HotelPackage;
use App\Models\Label;
use App\Models\Trip;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OfferSharingTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-12-01', 'Europe/Sarajevo'));
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);

        return new DOMXPath($document);
    }

    public function test_card_shows_the_minimum_and_a_selected_offer_can_be_shared(): void
    {
        $trip = Trip::factory()->create(['status' => 'published', 'title' => 'Istanbul']);
        Departure::factory()->for($trip)->create(['starts_at' => '2027-01-10', 'ends_at' => '2027-01-14', 'price' => '850', 'availability' => 'available']);
        $lowest = Departure::factory()->for($trip)->create(['starts_at' => '2027-02-15', 'ends_at' => '2027-02-19', 'price' => '650', 'availability' => 'on_request']);
        Departure::factory()->for($trip)->create(['starts_at' => '2027-02-15', 'ends_at' => '2027-02-19', 'price' => '650']);
        Departure::factory()->for($trip)->create(['starts_at' => '2027-01-11', 'price' => '10', 'availability' => 'sold_out']);
        $response = $this->get('/')->assertOk()->assertSeeText('3 termina')->assertSeeText('Već od:')
            ->assertDontSeeText('Sljedeći polazak:')->assertDontSeeText('Najniža cijena:');
        $xpath = $this->xpath($response->getContent());
        $this->assertStringContainsString('650', $xpath->query('//article[contains(@class,"trip-card")]//div[contains(@class,"card-bottom")]')->item(0)->textContent);
        $this->assertStringNotContainsString('10.01.2027.', $xpath->query('//article[contains(@class,"trip-card")]//div[contains(@class,"trip-facts")]')->item(0)->textContent);
        $link = $this->cardUrl($response, $trip->title);
        $this->assertSame(route('trips.show', [$trip->slug, 'catalog' => ['type' => 'trip', 'page' => 1]]), $link);
        $this->get($link)->assertViewHas('selected', fn ($selected) => $selected['starts_at']->toDateString() === '2027-01-10');
        $detail = $this->get(route('trips.show', [$trip->slug, 'departure' => $lowest->id]))->assertOk()->assertViewHas('selected', fn ($selected) => $selected['id'] === $lowest->id);
        $share = $this->xpath($detail->getContent())->query('//*[@data-share-offer]')->item(0);
        $this->assertSame(route('trips.show', [$trip->slug, 'departure' => $lowest->id]), $share->getAttribute('data-share-url'));
        $this->get($share->getAttribute('data-share-url'))->assertViewHas('selected', fn ($selected) => $selected['id'] === $lowest->id);
        $lowest->update(['availability' => 'sold_out']);
        $this->get($share->getAttribute('data-share-url'))->assertSeeText('Odabrani termin nije dostupan');
    }

    public function test_filters_single_and_unknown_price_cases_use_matching_departures(): void
    {
        $trip = Trip::factory()->create(['status' => 'published']);
        Departure::factory()->for($trip)->create(['starts_at' => '2027-02-15', 'ends_at' => '2027-02-19', 'price' => '100']);
        $march = Departure::factory()->for($trip)->create(['starts_at' => '2027-03-10', 'ends_at' => '2027-03-14', 'price' => '650']);
        $filtered = $this->get('/?month=2027-03&max_price=700')->assertOk()->assertSeeText('10.03.2027. – 14.03.2027.')->assertSeeText('Već od:');
        $link = $this->cardUrl($filtered, $trip->title);
        $this->assertSame(route('trips.show', [$trip->slug, 'departure' => $march->id, 'catalog' => [
            'type' => 'trip', 'month' => '2027-03', 'max_price' => '700', 'page' => 1,
        ]]), $link);
        $february = $trip->departures()->orderBy('starts_at')->first();
        $detail = $this->submitSelection($this->get($link), '//*[@data-term-id="'.$february->id.'"]/..');
        $return = $this->assertReturnContext($detail, ['type' => 'trip', 'month' => '2027-03', 'max_price' => '700', 'page' => 1]);
        $this->get($return)->assertViewHas('offers', fn ($offers) => $offers->sole()['match']['id'] === $march->id);
        $this->assertSame(route('trips.show', [$trip->slug, 'departure' => $february->id]),
            $this->xpath($detail->getContent())->query('//*[@data-share-offer]')->item(0)->getAttribute('data-share-url'));
        $march->update(['price' => null]);
        $unknown = $this->get('/?month=2027-03')->assertSeeText('Cijena na upit');
        $this->assertStringContainsString('departure='.$march->id, $this->xpath($unknown->getContent())->query('//article[contains(@class,"trip-card")]//a')->item(0)->getAttribute('href'));
        Departure::where('trip_id', $trip->id)->whereKeyNot($march->id)->update(['availability' => 'sold_out']);
        $this->get('/')->assertSeeText('Cijena na upit')->assertSeeText('Termini i detalji');
        $march->update(['price' => '650']);
        $this->get('/')->assertSeeText('Već od:')->assertSeeText('Termini i detalji');
    }

    public function test_tied_prices_choose_the_earlier_departure_and_unknown_prices_show_on_request(): void
    {
        $trip = Trip::factory()->create(['status' => 'published']);
        Departure::factory()->for($trip)->create(['starts_at' => '2027-04-15', 'ends_at' => '2027-04-19', 'price' => '650']);
        $earlier = Departure::factory()->for($trip)->create(['starts_at' => '2027-03-15', 'ends_at' => '2027-03-19', 'price' => '650']);
        Departure::factory()->for($trip)->count(3)->create(['starts_at' => '2027-05-15', 'ends_at' => '2027-05-19', 'price' => null]);
        $listing = $this->get('/')->assertSeeText('5 termina');
        $this->assertSame($earlier->id, $listing->viewData('offers')->sole()['minima']->first()['id']);
        Departure::where('trip_id', $trip->id)->update(['price' => null]);
        $listing = $this->get('/')->assertSeeText('Cijena na upit')->assertSeeText('Termini i detalji');
        $links = $this->xpath($listing->getContent())->query('//article[contains(@class,"trip-card")]//a');
        $this->assertCount(1, $links);
        $this->assertSame(route('trips.show', [$trip->slug, 'catalog' => ['type' => 'trip', 'page' => 1]]), $links->item(0)->getAttribute('href'));
    }

    public function test_trip_share_uses_the_default_selection_or_the_public_url_when_no_departure_is_available(): void
    {
        $trip = Trip::factory()->create(['status' => 'published']);
        $departure = Departure::factory()->for($trip)->create();
        $detail = $this->get(route('trips.show', $trip->slug));
        $share = $this->xpath($detail->getContent())->query('//*[@data-share-offer]')->item(0);
        $this->assertSame(route('trips.show', [$trip->slug, 'departure' => $departure->id]), $share->getAttribute('data-share-url'));
        $departure->update(['availability' => 'sold_out']);
        $detail = $this->get(route('trips.show', $trip->slug));
        $share = $this->xpath($detail->getContent())->query('//*[@data-share-offer]')->item(0);
        $this->assertSame(route('trips.show', $trip->slug), $share->getAttribute('data-share-url'));
        $this->assertStringNotContainsString('2027', $share->getAttribute('data-share-text'));
        $this->actingAs(User::factory()->create(['is_active' => true]))->get(route('admin.preview.trips', $trip))->assertDontSee('data-share-offer', false);
    }

    public function test_old_hotel_links_share_the_canonical_descriptive_offer(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published', 'offer_description' => 'Ponuda za ljeto.']);
        $package = HotelPackage::factory()->for($hotel)->hasRates(1)->create();
        $url = route('hotels.show', $hotel->slug);
        $legacyQuery = '?'.http_build_query(['package' => $package->id, 'rate' => $package->rates->sole()->id, 'month' => '2027-06']);
        $detail = $this->get($url.$legacyQuery)->assertOk()->assertSeeText('Ponuda za ljeto.');
        $xpath = $this->xpath($detail->getContent());
        $share = $xpath->query('//*[@data-share-offer]')->item(0);
        $this->assertSame($url, $share->getAttribute('data-share-url'));
        $this->assertSame($hotel->name, $share->getAttribute('data-share-text'));
        $this->assertSame($url, $xpath->query('//*[@data-share-fallback]//input[@readonly]')->item(0)->getAttribute('value'));
        $this->assertSame('Podijeli', trim($xpath->query('//*[@data-share-button]')->item(0)->textContent));
        $this->actingAs(User::factory()->active()->create())->get(route('admin.preview.hotels', $hotel))->assertDontSee('data-share-offer', false);
    }

    public function test_hotel_back_link_restores_pagination_category_transport_and_multiple_amenities(): void
    {
        $amenities = collect([Label::resolveName('amenity', 'Bazen'), Label::resolveName('amenity', 'Wi-Fi')]);
        $category = Label::resolveName('category', 'Ljeto');
        $country = Country::where('code', 'HR')->sole();
        $common = ['status' => 'published', 'destination' => 'Makarska', 'country_id' => $country->id];
        $labels = [...$amenities->pluck('id'), $category->id];
        Hotel::factory()->count(12)->create(['name' => 'Adriatik'] + $common)
            ->each(fn (Hotel $hotel) => $hotel->labels()->attach($labels));
        $hotel = Hotel::factory()->create(['name' => 'Hotel Vidikovac'] + $common);
        $hotel->labels()->attach($labels);

        $filters = [
            'type' => 'hotel', 'q' => 'Makarska', 'country' => 'HR', 'category' => $category->slug,
            'transport' => 'own', 'page' => 2, 'amenities' => $amenities->pluck('slug')->all(),
        ];
        $listing = $this->get(route('home', $filters))->assertOk()->assertSeeText('Stranica 2 od 2');
        $detail = $this->get($this->cardUrl($listing, $hotel->name))->assertOk();
        $return = $this->assertReturnContext($detail, $filters);
        $this->get($return)->assertViewHas('offers', fn ($offers) => $offers->currentPage() === 2 && $offers->sole()['record']->is($hotel));
        $share = $this->xpath($detail->getContent())->query('//*[@data-share-offer]')->item(0)->getAttribute('data-share-url');
        $this->assertSame(route('hotels.show', $hotel->slug), $share);
        $this->get($share)->assertSeeText('Sve hotelske ponude')->assertDontSeeText('Natrag na rezultate');
    }

    #[TestWith(['catalog=hotel'])]
    #[TestWith(['catalog[type]=trip'])]
    #[TestWith(['catalog[type]=hotel&catalog[page]=0'])]
    #[TestWith(['catalog[type]=hotel&catalog[month][]=2027-06'])]
    #[TestWith(['catalog[type]=hotel&catalog[amenities][name]=bazen'])]
    #[TestWith(['catalog[type]=hotel&catalog[transport]=train'])]
    #[TestWith(['catalog[type]=hotel&catalog[next]=https://example.com'])]
    public function test_malformed_context_uses_the_catalog_fallback(string $query): void
    {
        $hotel = Hotel::factory()->has(HotelPackage::factory()->hasRates(1), 'packages')->create(['status' => 'published']);
        $response = $this->get(route('hotels.show', $hotel->slug).'?'.$query)
            ->assertOk()->assertSeeText('Sve hotelske ponude')->assertDontSeeText('Natrag na rezultate');
        $xpath = $this->xpath($response->getContent());
        $this->assertSame(route('home', ['type' => 'hotel']).'#ponude', $xpath->query('//a[@class="back"]')->item(0)->getAttribute('href'));
        $this->assertCount(0, $xpath->query('//input[starts-with(@name, "catalog[")]'));
    }

    private function cardUrl(TestResponse $response, string $title): string
    {
        $links = $this->xpath($response->getContent())->query('//*[@id="catalog-results"]//article//a');
        $this->assertCount(1, $links);
        $this->assertSame($title, trim($links->item(0)->textContent));

        return $links->item(0)->getAttribute('href');
    }

    private function assertReturnContext(TestResponse $response, array $filters): string
    {
        $link = $this->xpath($response->getContent())->query('//a[@class="back"]')->item(0);
        $this->assertSame('Natrag na rezultate', trim($link->textContent));
        $url = $link->getAttribute('href');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertEquals($filters, $query);
        $this->assertSame('catalog-results', parse_url($url, PHP_URL_FRAGMENT));

        return $url;
    }

    private function submitSelection(TestResponse $response, string $formPath, array $fields = []): TestResponse
    {
        $xpath = $this->xpath($response->getContent());
        $form = $xpath->query($formPath)->item(0);
        $this->assertNotNull($form);
        $query = http_build_query($fields);
        foreach ($xpath->query('.//input[@type="hidden"]', $form) as $input) {
            $query .= '&'.urlencode($input->getAttribute('name')).'='.urlencode($input->getAttribute('value'));
        }

        return $this->get(strtok($form->getAttribute('action'), '#').'?'.ltrim($query, '&'))->assertOk();
    }
}
