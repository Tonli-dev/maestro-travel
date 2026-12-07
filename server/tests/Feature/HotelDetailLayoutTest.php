<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\HotelPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class HotelDetailLayoutTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_hotel_offer_preserves_literal_multiline_copy_and_ignores_legacy_selection(): void
    {
        $offer = "Ljetna ponuda\n\n- Doručak\n- <script>Polupansion</script>";
        $hotel = Hotel::factory()->create([
            'status' => 'published', 'name' => 'Hotel Laguna', 'address' => 'Obala 12',
            'description' => 'Hotel uz šetnicu.', 'offer_description' => $offer,
        ]);
        $package = HotelPackage::factory()->for($hotel)->hasRates(1)->create(['name' => 'Arhivski paket']);
        $legacy = ['package' => $package->id, 'rate' => $package->rates->sole()->id, 'month' => '2027-06'];
        $response = $this->get(route('hotels.show', [$hotel->slug] + $legacy))->assertOk()
            ->assertSeeTextInOrder(['Hotel Laguna', 'Obala 12', 'O hotelu', 'Hotel uz šetnicu.', 'Ponuda', 'Ljetna ponuda', 'Vaš upit'])
            ->assertDontSee('<script>Polupansion</script>', false)->assertDontSeeText('Arhivski paket');
        $xpath = $this->xpath($response->getContent());
        $this->assertSame($offer, $xpath->query('//*[@id="ponuda"]//*[@class="hotel-text"]')->item(0)->textContent);
        $this->assertCount(0, $xpath->query('//*[@data-term-form]'));
        $this->assertCount(1, $xpath->query('//*[@id="upit"]'));
        $this->assertStringContainsString('Zanima me Hotel Laguna.', $response->viewData('message'));
        $this->assertStringNotContainsString('[DATUM]', $response->viewData('message'));
        $whatsapp = $xpath->query('//*[@id="upit"]//a[@data-whatsapp-context]')->item(0)->getAttribute('href');
        $this->assertStringContainsString('Željeni datum boravka: [DATUM].', rawurldecode($whatsapp));
        $this->assertSame($whatsapp, $xpath->query('//*[@id="whatsapp-floating"]')->item(0)->getAttribute('href'));

        $preview = $this->actingAs(User::factory()->active()->create())
            ->get(route('admin.preview.hotels', [$hotel] + $legacy))->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Cache-Control', 'no-store, private')
            ->assertSeeText('Privatni pregled')->assertDontSee('data-share-offer', false);
        $this->assertSame($offer, $this->xpath($preview->getContent())->query('//*[@id="ponuda"]//*[@class="hotel-text"]')->item(0)->textContent);
        $this->assertSame($response->viewData('message'), $preview->viewData('message'));
    }

    public function test_blank_offer_shows_a_contact_prompt_and_a_photo_placeholder(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published', 'address' => null, 'description' => null, 'images' => []]);
        $response = $this->get(route('hotels.show', $hotel->slug))->assertOk()
            ->assertSeeText('Za aktualne hotelske ponude javite se agenciji.')
            ->assertDontSee('id="ponuda"', false)->assertDontSee('hotel-address', false);
        $this->assertCount(1, $this->xpath($response->getContent())->query('//*[@class="hotel-photo"]//*[@role="img"]'));
    }

    public function test_hotel_inquiry_orders_configured_channels_before_sharing(): void
    {
        $hotel = Hotel::factory()->create(['status' => 'published']);
        foreach ([true, false] as $includeWhatsApp) {
            config(['contact.whatsapp_number' => $includeWhatsApp ? '387600000000' : null, 'contact.viber_chat_url' => null]);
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
