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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicPolishTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2027-05-10 12:00:00', 'Europe/Sarajevo'));
        DB::table('instagram_posts')->delete();
    }

    public function test_offers_without_photos_show_the_branded_placeholder_everywhere(): void
    {
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published', 'is_featured' => true, 'images' => null]);
        $hotel = Hotel::factory()->create(['status' => 'published', 'images' => null]);
        HotelRate::factory()->for(HotelPackage::factory()->for($hotel)->create())->create(['availability' => 'available']);
        $mark = '<span class="placeholder-mark" aria-hidden="true"><span>MAESTRO</span><span>travel</span></span>';

        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('destination-background card-image-placeholder', $home, 'Hero background');
        $this->assertGreaterThanOrEqual(1, substr_count($home, $mark), 'Listing card');
        $this->get(route('trips.show', $trip->slug))->assertOk()->assertSee($mark, false);
        $this->get(route('hotels.show', $hotel->slug))->assertOk()->assertSee($mark, false);
    }

    public function test_detail_pages_do_not_show_label_pills_but_hotels_list_amenities(): void
    {
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);
        $trip->labels()->attach([Label::resolveName('category', 'Ljetovanje 2027')->id, Label::resolveName('region', 'Jadran')->id]);
        $hotel = Hotel::factory()->create(['status' => 'published', 'stars' => 4]);
        $hotel->labels()->attach([Label::resolveName('category', 'Advent')->id, Label::resolveName('amenity', 'Bazen')->id]);
        HotelRate::factory()->for(HotelPackage::factory()->for($hotel)->create())->create();

        $this->get(route('trips.show', $trip->slug))->assertOk()
            ->assertDontSee('offer-labels', false)->assertDontSeeText('Ljetovanje 2027')->assertDontSeeText('Jadran');
        $this->get(route('hotels.show', $hotel->slug))->assertOk()
            ->assertDontSee('offer-labels', false)->assertDontSeeText('Advent')
            ->assertSeeTextInOrder(['Sadržaji', 'Bazen'])
            ->assertSee('aria-label="4 zvjezdice">★★★★</span>', false)->assertDontSee('Kategorija:');
    }

    public function test_navigation_contact_and_footer_have_working_targets(): void
    {
        config(['contact.whatsapp_number' => '387600000000']);
        $trip = Trip::factory()->hasDepartures(1)->create(['status' => 'published']);

        foreach (['/', route('trips.show', $trip->slug)] as $url) {
            $this->get($url)->assertOk()
                ->assertSeeText('Turistička agencija')->assertSee('id="kontakt"', false)
                ->assertSeeTextInOrder(['Hoteli', 'Putovanja', 'Ljetovanja', 'Naša preporuka'])
                ->assertSee(route('home', ['type' => 'hotel']).'#ponude">Hoteli</a>', false)
                ->assertSee('contact-whatsapp', false)
                ->assertSee('href="https://www.facebook.com/profile.php?id=61587651556455"', false)
                ->assertSee('href="https://www.instagram.com/maestro.travel.orasje/"', false)
                ->assertSee('aria-label="Facebook Maestro Travel"', false)
                ->assertSee('aria-label="Instagram Maestro Travel"', false)
                ->assertSee('https://www.google.com/maps/dir/?api=1&amp;destination='.rawurlencode('Maestro Travel Orašje, 3, Ulica br 44, Orašje 76270'), false)
                ->assertDontSee('Prijava zaposlenika')->assertDontSee('/admin/login', false);
        }
    }

    public function test_hotel_map_uses_the_saved_address_and_destination_context(): void
    {
        $country = Country::where('code', 'HR')->firstOrFail();
        $hotel = Hotel::factory()->for($country)->create([
            'status' => 'published', 'name' => 'Hotel Čakovec', 'destination' => 'Čakovec', 'address' => 'Ulica Š & Ž 15',
        ]);
        $url = route('hotels.show', $hotel->slug);

        $this->get($url)->assertOk()->assertSee('Otvori kartu: Hotel Čakovec')
            ->assertSee('https://www.google.com/maps/dir/?api=1&amp;destination='.rawurlencode('Ulica Š & Ž 15, Čakovec, Hrvatska'), false);
        $hotel->update(['address' => '   ']);
        $this->get($url)->assertOk()->assertDontSee('Otvori kartu: Hotel Čakovec')->assertSee('Otvori kartu: Maestro Travel');
    }

    public function test_gallery_preserves_cover_and_thumbnail_links_for_trips_and_hotels(): void
    {
        $images = array_map(fn (int $number): string => 'gallery/photo-'.$number.'.jpg', range(1, 12));
        $trip = Trip::factory()->create(['status' => 'published', 'images' => $images]);
        $hotel = Hotel::factory()->create(['status' => 'published', 'images' => $images]);

        foreach ([route('trips.show', $trip->slug), route('hotels.show', $hotel->slug)] as $url) {
            $response = $this->get($url)->assertOk()->assertSee('offer-gallery-dialog', false);
            $document = new DOMDocument;
            @$document->loadHTML($response->getContent());
            $xpath = new DOMXPath($document);
            $links = $xpath->query('//a[@data-gallery-photo and @target="_blank"]');
            $this->assertCount(12, $links);
            $this->assertCount(11, $xpath->query('//div[@class="offer-thumbnails"]/a[@data-gallery-photo]'));
            foreach ($images as $index => $image) {
                $this->assertStringEndsWith('/storage/'.$image, $links->item($index)->getAttribute('href'));
            }
        }
    }

    public function test_viber_links_open_the_chat_directly_on_both_offer_types(): void
    {
        config(['contact.whatsapp_number' => '387600000000', 'contact.viber_number' => '387600000001', 'contact.viber_chat_url' => null]);
        $trip = Trip::factory()->create(['status' => 'published']);
        $hotel = Hotel::factory()->create(['status' => 'published']);

        foreach ([route('trips.show', $trip->slug), route('hotels.show', $hotel->slug)] as $url) {
            $response = $this->get($url)->assertOk()
                ->assertDontSeeText('Zalijepite podatke ponude u razgovor')
                ->assertDontSeeText('Podaci ponude za Viber')
                ->assertDontSee('data-viber-launch', false)
                ->assertSee('href="tel:+38763994995"', false);

            $document = new DOMDocument;
            @$document->loadHTML($response->getContent());
            $xpath = new DOMXPath($document);
            $href = '@href="viber://chat?number=%2B387600000001"';
            $this->assertCount(1, $xpath->query('//main//a['.$href.']'));
            $this->assertCount(1, $xpath->query('//*[@data-contact-dock]//a['.$href.']'));
        }

        config(['contact.whatsapp_number' => null, 'contact.viber_number' => null]);
        $this->get('/')->assertOk()->assertSee('data-contact-dock', false)
            ->assertDontSee('wa.me', false)->assertDontSee('viber://', false)->assertSee('href="tel:+38763994995"', false);
    }

    public function test_viber_chat_link_from_env_replaces_the_number_link_and_official_marks_are_used(): void
    {
        config(['contact.whatsapp_number' => '387600000000', 'contact.viber_number' => '387600000001', 'contact.viber_chat_url' => 'https://vb.me/maestro']);
        $trip = Trip::factory()->create(['status' => 'published']);
        Departure::factory()->for($trip)->create(['availability' => 'available']);

        $this->get(route('trips.show', $trip->slug))->assertOk()
            ->assertSee('class="btn catalog-chat-button catalog-viber-button" href="https://vb.me/maestro"', false)
            ->assertSee('class="btn secondary catalog-call-button" href="tel:+38763994995"', false)
            ->assertSee('href="https://vb.me/maestro" target="_blank"', false)->assertDontSee('viber://chat', false)
            ->assertSee('<span>Otvorite Viber razgovor</span>', false)
            ->assertSee('<span>Pošaljite upit na WhatsApp</span>', false)
            ->assertSee('images/brand/whatsapp-glyph-white.svg', false)
            ->assertSee('images/brand/viber-chat.svg', false)
            ->assertDontSee('whatsapp-chat-button.png', false)
            ->assertDontSee('viber-chat-button.png', false);
        foreach (['whatsapp-glyph-green.svg', 'whatsapp-glyph-white.svg', 'viber-chat.svg'] as $file) {
            $this->assertFileExists(public_path('images/brand/'.$file));
        }

        config(['contact.viber_chat_url' => 'https://example.test/not-viber']);
        $this->get('/')->assertOk()->assertDontSee('example.test/not-viber', false)->assertSee('viber://chat?number=%2B387600000001', false);
    }

    public function test_listing_heading_has_no_filler_sentence(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Usporedite putovanja i hotelske pakete');
    }

    public function test_home_has_one_h1_and_a_stable_hero_with_truncated_descriptions(): void
    {
        Trip::factory()->hasDepartures(1)->count(2)->create(['status' => 'published', 'is_featured' => true, 'description' => str_repeat('Dugi opis putovanja. ', 30)]);

        $html = $this->get('/')->assertOk()
            ->assertSee('class="destination-panels"', false)->assertSee('<h2 class="destination-title">', false)
            ->assertSee('Prikaži ovdje')->assertDontSee('Prikaži destinaciju')->assertDontSee('destination-agency', false)
            ->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        preg_match_all('/<p class="destination-description">(.*?)<\/p>/s', $html, $descriptions);
        foreach ($descriptions[1] as $description) {
            $this->assertLessThanOrEqual(163, mb_strlen(html_entity_decode($description)));
        }
    }

    public function test_invalid_departure_notice_renders_without_template_leftovers(): void
    {
        $trip = Trip::factory()->create(['status' => 'published']);
        Departure::factory()->for($trip)->create(['starts_at' => '2027-04-01', 'ends_at' => '2027-04-03']);

        $this->get(route('trips.show', $trip->slug).'?departure=999')->assertOk()
            ->assertSeeText('Odabrani termin nije dostupan ili ne pripada ovoj ponudi.')->assertSeeText('Trenutačno nema aktualnih termina.')
            ->assertDontSee('@else');
    }

    public function test_trip_detail_shows_key_facts_once_and_no_repeated_helper_text(): void
    {
        $trip = Trip::factory()->create(['status' => 'published', 'transport' => 'bus', 'description' => null, 'included' => null, 'excluded' => null, 'program' => null]);
        Departure::factory()->for($trip)->create(['starts_at' => '2027-06-01', 'ends_at' => '2027-06-03', 'departure_place' => 'Orašje', 'availability' => 'available']);
        Departure::factory()->for($trip)->create(['starts_at' => '2027-07-01', 'ends_at' => '2027-07-03', 'availability' => 'sold_out']);

        $html = $this->get(route('trips.show', $trip->slug))->assertOk()
            ->assertSeeTextInOrder(['Autobusom', '3 dana', 'Polazak: Orašje'])
            ->assertDontSee('O putovanju')->assertDontSee('trip-costs', false)
            ->getContent();

        $this->assertSame(1, substr_count($html, 'potvrđuje agencija'));
        $document = new DOMDocument;
        @$document->loadHTML($html);
        $xpath = new DOMXPath($document);
        $this->assertCount(0, $xpath->query('//*[@data-trip-options]'));
        $this->assertCount(1, $xpath->query('//ul[@class="trip-sold-out"]/li'));
        $this->assertSame(1, substr_count($xpath->query('//ul[@class="trip-sold-out"]/li')->item(0)->textContent, 'Popunjeno'));
    }
}
