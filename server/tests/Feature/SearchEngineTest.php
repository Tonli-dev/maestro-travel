<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\HotelPackage;
use App\Models\Trip;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SearchEngineTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2027-05-10 12:00:00', 'Europe/Sarajevo'));
    }

    public function test_site_is_hidden_from_search_engines_by_default(): void
    {
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);

        foreach (['/', route('trips.show', $trip), route('privacy')] as $url) {
            $response = $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
            $this->assertSame(['noindex, nofollow'], $this->metaContents($response, 'robots'));
        }

        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSeeText("User-agent: *\nDisallow: /", false)->assertDontSeeText('Sitemap:');
    }

    public function test_indexable_site_allows_public_pages_and_lists_the_sitemap(): void
    {
        config(['seo.indexable' => true]);
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);

        foreach (['/', route('trips.show', $trip), route('privacy')] as $url) {
            $response = $this->get($url)->assertOk()->assertHeaderMissing('X-Robots-Tag')->assertHeaderMissing('Set-Cookie');
            $this->assertSame([], $this->metaContents($response, 'robots'));
        }

        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertSame("User-agent: *\nDisallow: /admin\n\nSitemap: ".url('/sitemap.xml')."\n", $robots);
    }

    public function test_administration_is_never_indexed(): void
    {
        config(['seo.indexable' => true]);
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'draft']);

        $this->get('/admin/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/admin')->assertRedirect()->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $preview = $this->actingAs(User::factory()->active()->create())->get(route('admin.preview.trips', $trip))
            ->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertSame(['noindex, nofollow'], $this->metaContents($preview, 'robots'));
        $this->assertSame([], $this->linkHrefs($preview, 'canonical'));
        $this->assertSame([], $this->metaContents($preview, 'og:url', 'property'));
    }

    public function test_sitemap_lists_only_published_offers(): void
    {
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published', 'images' => ['trips/rim.jpg']]);
        $hotel = Hotel::factory()->has(HotelPackage::factory()->hasRates(1), 'packages')->create(['status' => 'published']);
        $draft = Trip::factory()->create(['status' => 'draft']);
        $archived = Hotel::factory()->create(['status' => 'archived']);
        $deleted = Trip::factory()->create(['status' => 'published']);
        $deleted->delete();

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $document = new DOMDocument;
        $this->assertTrue($document->loadXML($response->getContent()));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $xpath->registerNamespace('i', 'http://www.google.com/schemas/sitemap-image/1.1');
        $urls = collect($xpath->query('//s:url/s:loc'))->map->textContent->all();

        $this->assertSame([
            route('home'),
            route('home', ['type' => 'hotel']),
            route('trips.show', $trip),
            route('hotels.show', $hotel),
            route('privacy'),
        ], $urls);
        $this->assertSame(url('/storage/trips/rim.jpg'), $xpath->query('//i:image/i:loc')->item(0)?->textContent);
        $this->assertStringNotContainsString($draft->slug, $response->getContent());
        $this->assertStringNotContainsString($archived->slug, $response->getContent());
        $this->assertStringNotContainsString($deleted->slug, $response->getContent());
    }

    public function test_listing_pages_have_canonical_addresses_and_filtered_results_are_not_indexed(): void
    {
        config(['seo.indexable' => true]);
        Trip::factory()->count(13)->hasDepartures(1)->create(['status' => 'published']);
        Hotel::factory()->has(HotelPackage::factory()->hasRates(1), 'packages')->create(['status' => 'published']);

        $home = $this->get('/')->assertOk();
        $this->assertSame([route('home')], $this->linkHrefs($home, 'canonical'));
        $this->assertSame([], $this->metaContents($home, 'robots'));

        $trips = $this->get('/?type=trip')->assertOk();
        $this->assertSame([route('home')], $this->linkHrefs($trips, 'canonical'));
        $this->assertSame([], $this->metaContents($trips, 'robots'));

        $secondPage = $this->get('/?page=2')->assertOk();
        $this->assertSame([route('home', ['page' => 2])], $this->linkHrefs($secondPage, 'canonical'));
        $this->assertSame([], $this->metaContents($secondPage, 'robots'));
        $this->assertStringContainsString('stranica 2', $this->title($secondPage));

        $hotels = $this->get('/?type=hotel')->assertOk();
        $this->assertSame([route('home', ['type' => 'hotel'])], $this->linkHrefs($hotels, 'canonical'));
        $this->assertSame([], $this->metaContents($hotels, 'robots'));
        $this->assertSame('Hoteli i smještaj — Maestro Travel', $this->title($hotels));

        foreach (['/?q=rim', '/?type=trip&transport=bus', '/?type=hotel&month=2027-06', '/?filter_error=1', '/?page=9'] as $url) {
            $response = $this->get($url)->assertOk();
            $this->assertSame(['noindex, follow'], $this->metaContents($response, 'robots'), $url);
            $this->assertCount(1, $this->linkHrefs($response, 'canonical'), $url);
        }
    }

    public function test_public_pages_share_the_agency_logo_and_use_a_clean_canonical_address(): void
    {
        config(['seo.indexable' => true]);
        $trip = Trip::factory()->hasDepartures(1)->create([
            'status' => 'published', 'title' => 'Rim & Vatikan', 'images' => ['trips/rim.jpg', 'trips/vatikan.jpg'],
        ]);
        $hotel = Hotel::factory()->has(HotelPackage::factory()->hasRates(1), 'packages')->create(['status' => 'published', 'images' => ['hotels/hotel.jpg']]);

        $tripPage = $this->get(route('trips.show', $trip).'?from=search&page=2')->assertOk();
        $this->assertSame([route('trips.show', $trip)], $this->linkHrefs($tripPage, 'canonical'));
        $this->assertSame([route('trips.show', $trip)], $this->metaContents($tripPage, 'og:url', 'property'));
        $this->assertSame([asset('images/maestro-logo.png')], $this->metaContents($tripPage, 'og:image', 'property'));
        $this->assertStringContainsString('Rim & Vatikan', $this->metaContents($tripPage, 'og:title', 'property')[0]);

        $hotelPage = $this->get(route('hotels.show', $hotel))->assertOk();
        $this->assertSame([route('hotels.show', $hotel)], $this->linkHrefs($hotelPage, 'canonical'));
        $this->assertSame([asset('images/maestro-logo.png')], $this->metaContents($hotelPage, 'og:image', 'property'));

        $home = $this->get('/')->assertOk();
        foreach ([$home, $tripPage, $hotelPage, $this->get(route('privacy'))->assertOk(), $this->get('/?type=hotel')->assertOk()] as $page) {
            $this->assertSame([asset('images/maestro-logo.png')], $this->metaContents($page, 'og:image', 'property'));
            $this->assertSame([asset('images/maestro-logo.png')], $this->metaContents($page, 'twitter:image'));
        }
    }

    public function test_home_page_describes_the_agency_for_local_search(): void
    {
        $scripts = $this->structuredData($this->get('/')->assertOk());

        $this->assertCount(1, $scripts);
        $agency = $scripts[0];
        $this->assertSame('TravelAgency', $agency['@type']);
        $this->assertSame(route('home'), $agency['url']);
        $this->assertSame(asset('images/maestro-logo.png'), $agency['image']);
        $this->assertSame('+38762102006', $agency['telephone']);
        $this->assertSame(['@type' => 'PostalAddress', 'streetAddress' => 'Treća ulica 44', 'addressLocality' => 'Orašje', 'postalCode' => '76270', 'addressCountry' => 'BA'], $agency['address']);
        $this->assertSame('08:00', $agency['openingHoursSpecification'][0]['opens']);
        $this->assertContains('https://www.facebook.com/p/Maestro-Travel-Ora%C5%A1je-61587651556455/', $agency['sameAs']);
        $this->assertContains('https://www.instagram.com/maestro.travel.orasje/', $agency['sameAs']);

        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);
        $this->assertSame([], $this->structuredData($this->get(route('trips.show', $trip))));
    }

    #[TestWith(['/o-nama/', '/'])]
    #[TestWith(['/O-Nama', '/'])]
    #[TestWith(['/category/bus/', '/'])]
    #[TestWith(['/category/putovanja/avion/page/2/', '/'])]
    #[TestWith(['/author/admin/', '/'])]
    #[TestWith(['/toskana-29-04-2026/', '/'])]
    #[TestWith(['/feed/', '/'])]
    #[TestWith(['/sitemap_index.xml', '/sitemap.xml'])]
    #[TestWith(['/post-sitemap.xml', '/sitemap.xml'])]
    public function test_old_wordpress_addresses_redirect_permanently_in_one_step(string $old, string $target): void
    {
        $this->get($old)->assertStatus(301)->assertHeader('Location', url($target))->assertHeaderMissing('Set-Cookie');
    }

    public function test_trailing_slashes_and_the_www_alias_redirect_to_the_canonical_address(): void
    {
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);

        $this->get(route('trips.show', $trip).'/?from=search')->assertStatus(301)
            ->assertHeader('Location', route('trips.show', $trip).'?from=search');

        config(['app.url' => 'https://maestro.ba']);
        $this->get('https://www.maestro.ba/putovanja/'.$trip->slug.'?page=2')->assertStatus(301)
            ->assertHeader('Location', 'https://maestro.ba/putovanja/'.$trip->slug.'?page=2');
        $this->get('https://www.maestro.ba/')->assertStatus(301)->assertHeader('Location', 'https://maestro.ba');
        $this->get('https://www.maestro.ba/o-nama/')->assertStatus(301)->assertHeader('Location', 'https://maestro.ba');
        $this->get('https://maestro.ba/')->assertOk();
        $this->get('https://test.maestro.ba/')->assertOk();
    }

    public function test_form_submissions_are_not_redirected(): void
    {
        $this->post('/o-nama/')->assertNotFound()->assertHeaderMissing('Location');
        $this->post('/putovanja/rim/')->assertMethodNotAllowed()->assertHeaderMissing('Location');
    }

    /** @return list<string> */
    private function metaContents(TestResponse $response, string $name, string $attribute = 'name'): array
    {
        return collect($this->xpath($response)->query("//head/meta[@{$attribute}='{$name}']"))
            ->map(fn (\DOMElement $meta): string => $meta->getAttribute('content'))->values()->all();
    }

    /** @return list<string> */
    private function linkHrefs(TestResponse $response, string $rel): array
    {
        return collect($this->xpath($response)->query("//head/link[@rel='{$rel}']"))
            ->map(fn (\DOMElement $link): string => $link->getAttribute('href'))->values()->all();
    }

    private function title(TestResponse $response): string
    {
        return trim($this->xpath($response)->query('//head/title')->item(0)?->textContent ?? '');
    }

    /** @return list<array<string, mixed>> */
    private function structuredData(TestResponse $response): array
    {
        return collect($this->xpath($response)->query("//script[@type='application/ld+json']"))
            ->map(fn (\DOMElement $script): array => json_decode($script->textContent, true, flags: JSON_THROW_ON_ERROR))->values()->all();
    }

    private function xpath(TestResponse $response): DOMXPath
    {
        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        libxml_clear_errors();

        return new DOMXPath($document);
    }
}
