<?php

namespace Tests\Feature;

use App\Filament\Resources\Hotels\Pages\EditHotel;
use App\Filament\Resources\Trips\Pages\EditTrip;
use App\Models\Departure;
use App\Models\Hotel;
use App\Models\HotelPackage;
use App\Models\HotelRate;
use App\Models\Trip;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CatalogPostTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2027-06-01 00:30:00', 'Europe/Sarajevo'));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    #[TestWith([EditTrip::class, Trip::class, 'trips'])]
    #[TestWith([EditHotel::class, Hotel::class, 'hotels'])]
    public function test_post_action_is_for_active_employees_on_saved_non_deleted_offers(string $page, string $model, string $routeSegment): void
    {
        $offer = $model::factory()->create();
        $url = "/admin/{$routeSegment}/{$offer->id}/edit";

        $this->get($url)->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->active()->create())->get($url)->assertOk()->assertSee('Generiraj prompt');

        $offer->delete();
        Livewire::test($page, ['record' => $offer->id])->assertActionHidden('createPost');
    }

    public function test_trip_prompt_pairs_saved_dates_prices_and_availability_without_changing_the_offer(): void
    {
        $this->actingAs(User::factory()->active()->create());
        $trip = Trip::factory()->create([
            'title' => 'Izlet <script>test</script>',
            'destination' => 'Split',
            'transport' => 'bus',
            'description' => 'Stara cijena 30 KM',
        ]);
        $later = Departure::factory()->for($trip)->create(['starts_at' => '2027-07-01', 'ends_at' => '2027-07-04', 'price' => '329.00', 'availability' => 'available']);
        $earlier = Departure::factory()->for($trip)->create(['price' => '229.00', 'departure_place' => 'Orašje']);
        $onRequest = Departure::factory()->for($trip)->create(['starts_at' => '2027-08-02', 'ends_at' => '2027-08-02', 'price' => null, 'availability' => 'available']);
        Departure::factory()->for($trip)->create(['starts_at' => '2027-05-31', 'ends_at' => '2027-06-02', 'price' => '111.00']);
        Departure::factory()->for($trip)->create(['price' => '339.00', 'availability' => 'sold_out']);

        $component = Livewire::test(EditTrip::class, ['record' => $trip->id])
            ->set('data.title', 'Nespremljeni naziv')
            ->mountAction('createPost')
            ->assertSet('mountedActions.0.name', 'createPost');
        $this->modal($component)->assertSee('Prompt koristi posljednje spremljene podatke ponude.')
            ->assertSee('Popunjeno')
            ->assertDontSee('111,00 KM')
            ->assertDontSee('Kopiraj prompt');

        $component->set('mountedActions.0.data.departures', [(string) $later->id, (string) $onRequest->id, (string) $earlier->id])
            ->assertSet('data.title', 'Nespremljeni naziv');

        $this->modal($component)->assertSee('Kopiraj prompt')
            ->assertSee('Putovanje: Izlet <script>test</script>')
            ->assertDontSee('<script>test</script>', escape: false)
            ->assertSee('Prijevoz: Autobusom')
            ->assertSee('Predložak: Fotografija destinacije.')
            ->assertSee('Izradi sliku i napiši opis objave')
            ->assertSee('Na slici izostavi datume, cijene, dostupnost')
            ->assertSee('Koristi samo navedene činjenice o ponudi.')
            ->assertSeeInOrder([
                '- 01.06.2027. – 05.06.2027. · 229,00 KM po osobi · Raspoloživost na upit · Polazište: Orašje',
                '- 01.07.2027. – 04.07.2027. · 329,00 KM po osobi · Raspoloživo',
                '- 02.08.2027. · Cijena na upit · Raspoloživo',
            ])
            ->assertDontSee('Putovanje: Nespremljeni naziv')
            ->assertDontSee('Stara cijena 30 KM');

        $this->assertSame('Izlet <script>test</script>', $trip->refresh()->title);
        $this->assertSame('229.00', $earlier->refresh()->price);
    }

    public function test_output_and_template_selection_change_the_prompt(): void
    {
        $this->actingAs(User::factory()->active()->create());
        $departure = Departure::factory()->create();
        $component = Livewire::test(EditTrip::class, ['record' => $departure->trip_id])
            ->mountAction('createPost')
            ->set('mountedActions.0.data.departures', [(string) $departure->id])
            ->set('mountedActions.0.data.output', 'caption');
        $this->modal($component)->assertSee('Napiši samo opis objave na hrvatskom za sliku koju već imam.')
            ->assertDontSee('Vrsta slike')
            ->assertDontSee('Odaberi fotografski pristup');

        foreach ([
            'destination' => ['U prvi plan stavi destinaciju.', 'Mjesto i atmosfera su u prvom planu.'],
            'promotion' => ['Istakni glavne podatke ponude.', 'Ističe glavne uvjete ponude'],
            'last_minute' => ['Koristi kratke i izravne formulacije.', 'Za ponudu pred polazak ili kraj akcije.'],
            'minimal' => ['Koristi sažet tekst.', 'Za jednostavnu objavu s malo teksta.'],
        ] as $template => [$instruction, $description]) {
            $this->modal($component->set('mountedActions.0.data.template', $template))
                ->assertSee($instruction)
                ->assertSee($description);
        }

        $component->set('mountedActions.0.data.output', 'image')
            ->set('mountedActions.0.data.imageFormat', 'graphic');
        $this->modal($component)->assertSee('Izradi samo sliku za objavu Maestro Travel.')
            ->assertSee('Izradi gotovu promotivnu grafiku.')
            ->assertSee('Prije objave provjerite datume, cijene, jedinice i pravopis na grafici.')
            ->assertDontSee('Na slici izostavi datume, cijene');
        $this->modal($component->set('mountedActions.0.data.template', 'hotel'))
            ->assertSee('Provjerite odabir predloška i sadržaja.')
            ->assertDontSee('Kopiraj prompt');
    }

    public function test_trip_prompt_rejects_foreign_and_stale_departures_as_a_whole(): void
    {
        $this->actingAs(User::factory()->active()->create());
        $selected = Departure::factory()->create();
        $other = Departure::factory()->for($selected->trip)->create();
        $foreign = Departure::factory()->create();
        $component = Livewire::test(EditTrip::class, ['record' => $selected->trip_id])
            ->mountAction('createPost');
        $this->modal($component->set('mountedActions.0.data.departures', [$selected->id, $foreign->id]))
            ->assertSee('Odabrani termin više nije dostupan.')
            ->assertDontSee('Kopiraj prompt');
        $this->modal($component->set('mountedActions.0.data.departures', [$selected->id, $other->id]))
            ->assertSee('Kopiraj prompt');

        $selected->update(['availability' => 'sold_out']);
        $this->modal($component->set('mountedActions.0.data.output', 'caption'))
            ->assertSee('Odabrani termin više nije dostupan.')
            ->assertDontSee('Kopiraj prompt');

        $other->delete();
        $this->modal($component->set('mountedActions.0.data.output', 'both'))
            ->assertSee('Putovanje nema nadolazećih termina za odabir.')
            ->assertDontSee('Kopiraj prompt');
    }

    public function test_hotel_prompt_uses_saved_descriptions_without_packages(): void
    {
        $this->actingAs(User::factory()->active()->create());
        $hotel = Hotel::factory()->create([
            'description' => "Hotel uz more\nSobe s pogledom <script>test</script>",
            'offer_description' => "Ljetni paket od 1. do 5. srpnja\n420 KM po sobi",
        ]);

        $component = Livewire::test(EditHotel::class, ['record' => $hotel->id])
            ->set('data.offer_description', 'Nespremljena ponuda')
            ->mountAction('createPost');

        $this->modal($component)->assertSee('Kopiraj prompt')
            ->assertSee('Predložak: Boravak u hotelu.')
            ->assertSee('Predstavlja hotel, pogodnosti boravka i pakete navedene u opisima.')
            ->assertSee('Slika za više objava.')
            ->assertSee("Opis hotela\nHotel uz more\nSobe s pogledom <script>test</script>")
            ->assertDontSee('<script>test</script>', escape: false)
            ->assertSee("Opis ponude\nLjetni paket od 1. do 5. srpnja\n420 KM po sobi")
            ->assertDontSee('Nespremljena ponuda')
            ->assertDontSee('Termin i cijena');

        $this->modal($component->set('mountedActions.0.data.imageFormat', 'graphic'))
            ->assertSee('Slika za jednu konkretnu ponudu')
            ->assertSee('Istakni ključne podatke iz opisa ponude ili hotela.')
            ->assertDontSee('Unesi odabrane datume');

        $this->modal($component->set('mountedActions.0.data.output', 'caption'))
            ->assertSee('Napiši samo opis objave')
            ->assertSee('420 KM po sobi')
            ->assertDontSee('Vrsta slike');
    }

    #[TestWith(['Hotel uz more', null])]
    #[TestWith([null, 'Doručak uključen'])]
    #[TestWith([null, '   '])]
    public function test_hotel_prompt_omits_empty_sections_and_ignores_legacy_packages(?string $description, ?string $offerDescription): void
    {
        $this->actingAs(User::factory()->active()->create());
        $hotel = Hotel::factory()->create([
            'name' => 'Hotel Jadran',
            'description' => $description,
            'offer_description' => $offerDescription,
        ]);
        $package = HotelPackage::factory()->for($hotel)->create(['name' => 'Stari ljetni paket']);
        HotelRate::factory()->for($package)->create(['price' => '149.90']);

        $response = $this->modal(Livewire::test(EditHotel::class, ['record' => $hotel->id])->mountAction('createPost'))
            ->assertSee('Kopiraj prompt')
            ->assertSee('Hotel: Hotel Jadran')
            ->assertDontSee('Stari ljetni paket')
            ->assertDontSee('149,90 KM')
            ->assertDontSee('Cijena na upit');

        foreach (['Opis hotela' => $description, 'Opis ponude' => $offerDescription] as $label => $value) {
            if (filled($value)) {
                $response->assertSee($label."\n".$value);
            } else {
                $response->assertDontSee($label."\n");
            }
        }
    }

    private function modal(Testable $component): TestResponse
    {
        $partials = $component->effects['partials'];
        $html = $partials['action-modals.0'] ?? $partials['action-modals'];

        return TestResponse::fromBaseResponse(new Response($html));
    }
}
