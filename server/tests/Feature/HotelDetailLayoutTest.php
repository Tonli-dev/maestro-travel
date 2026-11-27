<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\HotelPackage;
use App\Models\HotelRate;
use App\Models\Label;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HotelDetailLayoutTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2027-05-10 12:00:00', 'Europe/Sarajevo'));
        config(['contact.whatsapp_number' => '387600000000', 'contact.viber_number' => '387600000001']);
    }

    public function test_initial_hotel_selects_the_first_eligible_package_and_earliest_stay(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published']);
        HotelPackage::factory()->for($hotel)->create();
        $first = HotelPackage::factory()->for($hotel)->create(['name' => 'Doručak']);
        HotelRate::factory()->for($first)->create(['starts_at' => '2027-07-01', 'ends_at' => '2027-07-04']);
        $earliest = HotelRate::factory()->for($first)->create();
        HotelPackage::factory()->for($hotel)->hasRates(3)->create(['name' => 'Polupansion', 'price_basis' => 'room_package']);

        $response = $this->get(route('hotels.show', $hotel->slug))->assertOk()->assertViewIs('catalog.hotel')
            ->assertViewHas('selected', fn ($selected): bool => $selected['id'] === $earliest->id)
            ->assertViewHas('invalidSelection', false)
            ->assertViewHas('packages', fn ($packages): bool => $packages->count() === 3)
            ->assertViewHas('activePackage', fn ($package): bool => $package['record']->id === $first->id)
            ->assertViewHas('visibleOptions', fn ($options): bool => $options->count() === 2);
        $this->assertStringContainsString('Termin: 01.06.2027.', $response->viewData('message'));
        $xpath = $this->xpath($response->getContent());
        $this->assertCount(1, $xpath->query('//*[@data-hotel-inquiry]'));
        $this->assertCount(1, $xpath->query('//a[@data-whatsapp-context]'));
        $this->assertCount(1, $xpath->query('//*[@data-term-id="hotel-rate-'.$earliest->id.'" and @aria-checked="true"]'));
        $this->assertCount(2, $xpath->query('//*[@data-hotel-dates]//button[@role="radio"]'));
    }

    public function test_package_only_is_valid_and_shows_only_its_own_rates(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published']);
        HotelPackage::factory()->for($hotel)->hasRates(2)->create();
        $second = HotelPackage::factory()->for($hotel)->hasRates(3)->create(['price_basis' => 'room_night']);
        $response = $this->get(route('hotels.show', ['hotel' => $hotel->slug, 'package' => $second->id]))->assertOk()
            ->assertViewHas('selected', fn ($selected): bool => $selected['id'] === $second->rates->sortBy('id')->first()->id)
            ->assertViewHas('invalidSelection', false)
            ->assertViewHas('activePackage', fn ($package): bool => $package['record']->id === $second->id)
            ->assertViewHas('visibleOptions', fn ($options): bool => $options->count() === 3 && $options->every(fn ($option): bool => $option['package']->id === $second->id));
        $this->assertStringContainsString('Paket: '.$second->name, $response->viewData('message'));
        $this->assertStringContainsString('Termin:', $response->viewData('message'));
    }

    public function test_selected_rate_updates_the_only_inquiry_and_all_contact_links(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published']);
        $package = HotelPackage::factory()->for($hotel)->create(['name' => 'Obiteljski paket', 'price_basis' => 'room_package']);
        $rate = HotelRate::factory()->for($package)->create(['price' => '599.95', 'availability' => 'on_request']);
        $response = $this->get(route('hotels.show', ['hotel' => $hotel->slug, 'package' => $package->id, 'rate' => $rate->id]))->assertOk()
            ->assertSeeText('599,95 KM')->assertSeeText('po sobi / paket')->assertSeeText('Raspoloživost na upit');
        $this->assertSame($rate->id, $response->viewData('selected')['id']);
        $this->assertStringContainsString('599,95 KM po sobi / paket', $response->viewData('message'));
        $xpath = $this->xpath($response->getContent());
        $links = $xpath->query('//a[@data-whatsapp-context or @id="whatsapp-floating"]');
        $this->assertCount(2, $links);
        foreach ($links as $link) {
            $this->assertSame($response->viewData('whatsapp'), $link->getAttribute('href'));
        }
        $this->assertCount(1, $xpath->query('//*[@data-hotel-inquiry]'));
    }

    public function test_package_change_preserves_an_equivalent_stay_or_defaults_within_the_new_package(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published']);
        $first = HotelPackage::factory()->for($hotel)->create();
        $second = HotelPackage::factory()->for($hotel)->create();
        $third = HotelPackage::factory()->for($hotel)->create();
        $fourth = HotelPackage::factory()->for($hotel)->create();
        $original = HotelRate::factory()->for($first)->create();
        $equivalent = HotelRate::factory()->for($second)->create();
        HotelRate::factory()->for($third)->create(['availability' => 'sold_out']);
        $different = HotelRate::factory()->for($fourth)->create(['starts_at' => '2027-07-01', 'ends_at' => '2027-07-04']);
        $url = route('hotels.show', $hotel->slug);
        $response = $this->get($url.'?package='.$first->id.'&rate='.$original->id)->assertOk();
        $query = $response->viewData('packages')->firstWhere('record.id', $second->id)['query'];
        $this->assertSame($equivalent->id, $query['rate']);
        $this->get($url.'?'.http_build_query($query))->assertOk()
            ->assertViewHas('selected', fn ($selected): bool => $selected['id'] === $equivalent->id);
        $unavailable = $response->viewData('packages')->firstWhere('record.id', $third->id)['query'];
        $this->assertArrayNotHasKey('rate', $unavailable);
        $cleared = $this->get($url.'?'.http_build_query($unavailable))->assertOk()
            ->assertViewHas('selected', null)->assertViewHas('invalidSelection', false)
            ->assertViewHas('activePackage', fn ($package): bool => $package['record']->id === $third->id);
        $this->assertStringNotContainsString('Termin:', $cleared->viewData('message'));
        $other = $response->viewData('packages')->firstWhere('record.id', $fourth->id)['query'];
        $this->assertArrayNotHasKey('rate', $other);
        $this->get($url.'?'.http_build_query($other))->assertOk()->assertViewHas('invalidSelection', false)
            ->assertViewHas('selected', fn ($selected): bool => $selected['id'] === $different->id);
    }

    public function test_month_and_sold_out_toggle_are_scoped_to_package_and_year(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published']);
        $package = HotelPackage::factory()->for($hotel)->create();
        $june = HotelRate::factory()->for($package)->create(['starts_at' => '2027-06-10', 'ends_at' => '2027-06-13']);
        HotelRate::factory()->for($package)->create(['starts_at' => '2027-06-20', 'ends_at' => '2027-06-23', 'availability' => 'sold_out']);
        HotelRate::factory()->for($package)->create(['starts_at' => '2028-06-10', 'ends_at' => '2028-06-13', 'availability' => 'sold_out']);
        HotelRate::factory()->for(HotelPackage::factory()->for($hotel)->create())->create(['availability' => 'sold_out']);
        $url = route('hotels.show', ['hotel' => $hotel->slug, 'package' => $package->id, 'month' => '2027-06']);
        $hidden = $this->get($url)->assertOk()->assertViewHas('soldOut', fn ($options): bool => $options->count() === 1)
            ->assertViewHas('visibleOptions', fn ($options): bool => $options->sole()['id'] === $june->id)->assertViewHas('showSoldOut', false);
        $this->assertCount(0, $this->xpath($hidden->getContent())->query('//button[@disabled and @role="radio"]'));
        $shown = $this->get($url.'&sold_out=1')->assertOk()->assertViewHas('showSoldOut', true)->assertSee('Popunjeno');
        $rows = $this->xpath($shown->getContent())->query('//*[@id="hotel-sold-out-options"]/li');
        $this->assertCount(1, $rows);
        $this->assertStringContainsString('20.06.2027. – 23.06.2027.', $rows->item(0)->textContent);
    }

    public function test_all_months_are_shown_by_default_and_dates_can_be_filtered(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published']);
        $package = HotelPackage::factory()->for($hotel)->create();
        for ($index = 0; $index < 8; $index++) {
            $start = Carbon::parse('2027-06-01')->addDays($index * 2);
            HotelRate::factory()->for($package)->create(['starts_at' => $start->toDateString(), 'ends_at' => $start->copy()->addDays(3)->toDateString()]);
        }
        $later = HotelRate::factory()->for($package)->create(['starts_at' => '2027-07-01', 'ends_at' => '2027-07-04']);
        $url = route('hotels.show', ['hotel' => $hotel->slug, 'package' => $package->id]);
        $this->get($url)->assertOk()->assertViewHas('month', null)
            ->assertViewHas('visibleOptions', fn ($options): bool => $options->count() === 9)
            ->assertSee('9 raspoloživih termina')->assertDontSee('Prikaži još termina');
        $this->get($url.'&month=all')->assertOk()->assertViewHas('month', null)
            ->assertViewHas('visibleOptions', fn ($options): bool => $options->count() === 9)
            ->assertSee('Svi mjeseci');
        $this->get($url.'&month=all&rate='.$later->id)->assertOk()->assertViewHas('month', null)
            ->assertViewHas('selected', fn ($selected): bool => $selected['id'] === $later->id);
        $this->get($url.'&rate='.$later->id.'&month=2027-07')->assertOk()->assertViewHas('month', '2027-07')
            ->assertViewHas('selected', fn ($selected): bool => $selected['id'] === $later->id)
            ->assertViewHas('visibleOptions', fn ($options): bool => $options->count() === 1);
    }

    public function test_changing_month_replaces_a_stay_outside_the_filter_with_an_explanation(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published']);
        $package = HotelPackage::factory()->for($hotel)->create();
        $june = HotelRate::factory()->for($package)->create();
        $july = HotelRate::factory()->for($package)->create(['starts_at' => '2027-07-01', 'ends_at' => '2027-07-04']);
        HotelRate::factory()->for($package)->create(['starts_at' => '2027-08-01', 'ends_at' => '2027-08-04', 'availability' => 'sold_out']);
        $response = $this->get(route('hotels.show', ['hotel' => $hotel->slug, 'package' => $package->id, 'rate' => $june->id, 'month' => '2027-07']))
            ->assertOk()->assertSee('Odabrani termin nije u ovom mjesecu')->assertViewHas('invalidSelection', true)
            ->assertViewHas('selected', fn ($selected): bool => $selected['id'] === $july->id);
        $this->assertStringContainsString('Termin: 01.07.2027.', $response->viewData('message'));

        $empty = $this->get(route('hotels.show', ['hotel' => $hotel->slug, 'package' => $package->id, 'rate' => $july->id, 'month' => '2027-08']))
            ->assertOk()->assertViewHas('selected', null)->assertDontSeeText('Odaberite termin za upit');
        $inquiry = $this->xpath($empty->getContent())->query('//*[@data-hotel-inquiry]');
        $this->assertCount(1, $this->xpath($empty->getContent())->query('//*[@data-hotel-inquiry]//a[@data-whatsapp-context]'));
        $this->assertStringContainsString('Otvorite Viber razgovor', $inquiry->item(0)->textContent);
        $this->assertStringContainsString('Nazovite', $inquiry->item(0)->textContent);
        $this->assertStringNotContainsString('Termin:', $empty->viewData('message'));
    }

    public function test_malformed_selection_and_filter_parameters_fall_back_to_a_valid_stay(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published']);
        $package = HotelPackage::factory()->for($hotel)->hasRates(1)->create();
        $rate = $package->rates->sole();
        $url = route('hotels.show', $hotel->slug);
        foreach (['package[]=1', 'package=invalid', 'package='.$package->id.'&rate[]=1', 'package='.$package->id.'&rate=invalid', 'package=999999&rate=999999'] as $query) {
            $this->get($url.'?'.$query)->assertOk()->assertViewHas('invalidSelection', true)
                ->assertViewHas('selected', fn ($selected): bool => $selected['id'] === $rate->id);
        }
        $this->get($url.'?package='.$package->id.'&month[]=2027-06&limit[]=4&sold_out[]=1')->assertOk()
            ->assertViewHas('month', null)->assertViewHas('showSoldOut', false)
            ->assertViewHas('selected', fn ($selected): bool => $selected['id'] === $rate->id)->assertViewHas('invalidSelection', false);
    }

    public function test_on_request_and_empty_packages_have_honest_inquiry_states(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published']);
        $package = HotelPackage::factory()->for($hotel)->create();
        $rate = HotelRate::factory()->for($package)->create(['price' => null, 'availability' => 'on_request']);
        $url = route('hotels.show', ['hotel' => $hotel->slug, 'package' => $package->id, 'rate' => $rate->id]);
        $this->get($url)->assertOk()->assertSee('Cijena na upit')->assertDontSeeText('0,00 KM')
            ->assertViewHas('selected', fn ($selected): bool => $selected['id'] === $rate->id);
        $rate->update(['availability' => 'sold_out']);
        $response = $this->get($url)->assertOk()->assertViewHas('selected', null)->assertSee('Trenutačno nema aktualnih termina')
            ->assertDontSeeText('0,00 KM');
        $links = $this->xpath($response->getContent())->query('//a[@data-whatsapp-context]');
        $this->assertCount(1, $links);
        $this->assertSame('Pošaljite upit na WhatsApp', trim($links->item(0)->textContent));
    }

    public function test_preview_uses_the_same_hotel_layout_and_selection_with_private_headers(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published']);
        $package = HotelPackage::factory()->for($hotel)->hasRates(1)->create();
        $public = $this->get(route('hotels.show', $hotel->slug))->assertOk();
        $preview = $this->actingAs(User::factory()->active()->create())->get(route('admin.preview.hotels', $hotel->id))
            ->assertOk()->assertViewIs('catalog.hotel')->assertSee('Privatni pregled')->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame($package->rates->sole()->id, $public->viewData('selected')['id']);
        $this->assertSame($public->viewData('selected')['id'], $preview->viewData('selected')['id']);
        $this->assertSame($public->viewData('message'), $preview->viewData('message'));
        $publicXPath = $this->xpath($public->getContent());
        $privateXPath = $this->xpath($preview->getContent());
        foreach (['//*[@class="hotel-offer-summary"]', '//*[@data-hotel-fixed-stay]'] as $path) {
            $this->assertSame($publicXPath->query($path)->item(0)->textContent, $privateXPath->query($path)->item(0)->textContent);
        }
        $this->assertCount(1, $privateXPath->query('//*[@class="hotel-offer-summary"]//a[@href="#upit"]'));
        $this->assertCount(0, $privateXPath->query('//*[@data-share-offer]'));

    }

    public function test_package_comparisons_show_each_packages_own_facts_and_price_while_the_summary_shows_the_exact_stay(): void
    {
        $hotel = Hotel::factory()->create([
            'status' => 'published', 'address' => 'Obala 24', 'description' => 'Pogled na more <b>iz svake sobe</b>.',
        ]);
        $hotel->labels()->attach(Label::resolveName('amenity', 'Bazen'));
        $family = HotelPackage::factory()->for($hotel)->create([
            'name' => 'Obiteljski paket', 'room_type' => 'Obiteljska soba', 'board' => 'Polupansion', 'nights' => 3,
            'price_basis' => 'room_package', 'notes' => 'Doplata za garažu',
        ]);
        HotelRate::factory()->for($family)->create(['price' => '479.90']);
        $selected = HotelRate::factory()->for($family)->create(['starts_at' => '2027-06-12', 'ends_at' => '2027-06-15', 'price' => '1249.95']);
        $single = HotelPackage::factory()->for($hotel)->create([
            'name' => 'Noćenje s doručkom', 'room_type' => null, 'board' => 'Doručak', 'nights' => 1,
            'price_basis' => 'person_night', 'notes' => 'Doplata za kućnog ljubimca',
        ]);
        HotelRate::factory()->for($single)->count(2)->create(['price' => '79.90']);
        $empty = HotelPackage::factory()->for($hotel)->create();
        $response = $this->get(route('hotels.show', [$hotel->slug, 'package' => $family->id, 'rate' => $selected->id]))->assertOk();
        $xpath = $this->xpath($response->getContent());
        $packages = $xpath->query('//*[@id="paketi"]//button[@role="radio"]');
        $this->assertCount(3, $packages);
        $this->assertMatchesRegularExpression('/Obiteljski paket\s+Obiteljska soba · Polupansion · 3 noćenja\s+Od\s+479,90 KM\s+po sobi \/ paket/', $packages->item(0)->textContent);
        $this->assertMatchesRegularExpression('/Doručak · 1 noćenje\s+79,90 KM\s+po osobi \/ noć/', $packages->item(1)->textContent);
        $this->assertStringNotContainsString('Od 79', $packages->item(1)->textContent);
        $this->assertStringContainsString('Trenutačno nema raspoloživih termina', $packages->item(2)->textContent);
        $this->assertSame('hotel-package-'.$empty->id, $packages->item(2)->getAttribute('data-term-id'));

        foreach (['//*[@class="hotel-offer-summary"]', '//*[@data-hotel-inquiry]'] as $path) {
            $text = $xpath->query($path)->item(0)->textContent;
            $this->assertStringContainsString('12.06.2027. – 15.06.2027.', $text);
            $this->assertStringContainsString('1.249,95 KM', $text);
            $this->assertStringContainsString('po sobi / paket', $text);
            $this->assertStringContainsString('Raspoloživost na upit', $text);
            $this->assertStringNotContainsString('479,90 KM', $text);
        }
        $inquiry = $xpath->query('//*[@data-hotel-inquiry]')->item(0)->textContent;
        $this->assertStringContainsString('Doplata za garažu', $inquiry);
        $this->assertStringNotContainsString('Doplata za kućnog ljubimca', $inquiry);
        $this->assertSame('Pogled na more <b>iz svake sobe</b>.', $xpath->query('//*[@class="hotel-property"]//details/p')->item(0)->textContent);
        $this->assertCount(0, $xpath->query('//*[@class="hotel-property"]//details/p/b'));
        $this->assertCount(1, $xpath->query('//*[@class="hotel-property"]//*[@class="hotel-amenities"]'));
        $this->assertCount(0, $xpath->query('//*[@id="paketi"]//details'));
        $this->assertCount(1, $xpath->query('//*[@class="hotel-address"]//a'));
        $this->assertCount(1, $xpath->query('//*[@id="term-selection-status"]'));

        HotelRate::factory()->for($single)->create(['price' => null]);
        $changed = $this->get(route('hotels.show', [$hotel->slug, 'package' => $single->id]))->assertOk();
        $xpath = $this->xpath($changed->getContent());
        $comparison = $xpath->query('//*[@id="paketi"]//button[@aria-checked="true"]')->item(0)->textContent;
        $this->assertMatchesRegularExpression('/Poznata cijena:\s+79,90 KM\s+po osobi \/ noć\s+Ostale cijene na upit/', $comparison);
        $this->assertStringContainsString('Doplata za kućnog ljubimca', $xpath->query('//*[@id="upit"]')->item(0)->textContent);
    }

    public function test_one_package_and_stay_use_static_content_and_keep_a_valid_hidden_month(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published', 'images' => [], 'address' => null, 'description' => null]);
        $package = HotelPackage::factory()->for($hotel)->create(['price_basis' => 'person_night']);
        $rate = HotelRate::factory()->for($package)->create(['price' => '1249.90']);
        HotelRate::factory()->for($package)->create(['starts_at' => '2027-06-15', 'ends_at' => '2027-06-19', 'availability' => 'sold_out']);
        $url = route('hotels.show', [$hotel->slug, 'month' => '2027-06']);
        $response = $this->get($url)->assertOk()->assertViewHas('month', '2027-06')->assertViewHas('showMonthFilter', false);
        $xpath = $this->xpath($response->getContent());
        $this->assertCount(0, $xpath->query('//*[@data-hotel-detail]//*[@role="radiogroup" or @id="hotel-month"]'));
        $this->assertSame('Paket', $xpath->query('//*[@id="hotel-package-heading"]')->item(0)->textContent);
        $this->assertSame('Termin boravka', $xpath->query('//*[@id="hotel-date-heading"]')->item(0)->textContent);
        $stay = preg_replace('/\s+/', ' ', $xpath->query('//*[@data-hotel-fixed-stay]')->item(0)->textContent);
        foreach (['01.06.2027. – 04.06.2027.', '1.249,90 KM po osobi / noć', 'Raspoloživost na upit'] as $fact) {
            $this->assertStringContainsString($fact, $stay);
        }
        $this->assertCount(1, $xpath->query('//form[.//*[@data-term-id="hotel-sold-out"]]/input[@name="month" and @value="2027-06"]'));
        $this->assertCount(1, $xpath->query('//*[@class="hotel-offer-summary"]//a[@href="#upit"]'));
        $this->assertCount(1, $xpath->query('//*[@class="hotel-offer-summary"]//a'));
        $this->assertSame(route('hotels.show', [$hotel->slug, 'package' => $package->id, 'rate' => $rate->id]), $xpath->query('//*[@data-share-offer]')->item(0)->getAttribute('data-share-url'));
        $this->assertStringContainsString('Termin: 01.06.2027.', $response->viewData('message'));
        $this->assertCount(0, $xpath->query('//*[@class="hotel-address" or @class="hotel-about" or @class="hotel-amenities"]'));
        $this->assertCount(1, $xpath->query('//*[@class="hotel-photo"]//*[@role="img"]'));

        HotelRate::factory()->for($package)->create(['starts_at' => '2027-07-01', 'ends_at' => '2027-07-04', 'availability' => 'sold_out']);
        $filtered = $this->get($url)->assertOk()->assertViewHas('showMonthFilter', true);
        $xpath = $this->xpath($filtered->getContent());
        $this->assertCount(1, $xpath->query('//*[@class="hotel-offer-summary"]//a[@href="#termini"]'));
        $this->assertCount(3, $xpath->query('//*[@id="hotel-month"]/option'));
        $this->assertCount(1, $xpath->query('//*[@data-hotel-fixed-stay]'));
    }

    public function test_hotel_inquiry_orders_configured_channels_before_sharing(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published']);
        foreach ([true, false] as $includeWhatsApp) {
            config(['contact.whatsapp_number' => $includeWhatsApp ? '387600000000' : null]);
            $response = $this->get(route('hotels.show', $hotel->slug))->assertOk();
            $xpath = $this->xpath($response->getContent());
            $inquiry = $xpath->query('//*[@id="upit"]')->item(0)->textContent;
            $viber = $xpath->query('//*[@id="upit"]//a[starts-with(@href, "viber://chat?number=")]');
            $this->assertCount(1, $viber);
            $this->assertSame('Otvorite Viber razgovor', trim($viber->item(0)->textContent));
            $this->assertTrue(strpos($inquiry, 'Otvorite Viber razgovor') < strpos($inquiry, 'Nazovite'));
            $this->assertTrue(strpos($inquiry, 'Nazovite') < strpos($inquiry, 'Podijeli'));
            $whatsApp = $xpath->query('//*[@id="upit"]//a[@data-whatsapp-context]');
            $this->assertCount((int) $includeWhatsApp, $whatsApp);
            if ($includeWhatsApp) {
                $this->assertSame('Pošaljite upit na WhatsApp', trim($whatsApp->item(0)->textContent));
                $this->assertTrue(strpos($inquiry, 'Pošaljite upit na WhatsApp') < strpos($inquiry, 'Otvorite Viber razgovor'));
                $this->assertStringNotContainsString('Termin:', rawurldecode($whatsApp->item(0)->getAttribute('href')));
            }
        }
    }

    private function xpath(string $html): \DOMXPath
    {
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new \DOMXPath($document);
    }
}
