<?php

namespace Tests\Feature;

use App\Filament\Resources\CatalogFields;
use App\Filament\Resources\Hotels\Pages\CreateHotel;
use App\Filament\Resources\Hotels\Pages\EditHotel;
use App\Filament\Resources\Trips\Pages\CreateTrip;
use App\Filament\Resources\Trips\Pages\EditTrip;
use App\Models\Country;
use App\Models\Hotel;
use App\Models\HotelPackage;
use App\Models\Label;
use App\Models\Trip;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class CountryCatalogTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-26', 'Europe/Sarajevo'));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_migration_installs_localized_country_choices(): void
    {
        $this->assertDatabaseCount('countries', 250);
        $this->assertSame(
            ['AQ' => 'Antarktika', 'HR' => 'Hrvatska', 'HU' => 'Mađarska', 'XK' => 'Kosovo'],
            Country::whereIn('code', ['AQ', 'HR', 'HU', 'XK'])->orderBy('code')->pluck('name', 'code')->all(),
        );
        $this->assertDatabaseMissing('countries', ['code' => 'EU']);
        $this->assertSame(['Mađarska'], array_values(CatalogFields::country()->getSearchResults('MADARSKA')));
        $this->assertSame(['Kosovo'], array_values(CatalogFields::country(multiple: true)->getSearchResults('kosovo')));
    }

    public function test_staff_can_assign_multiple_trip_countries_and_one_hotel_country(): void
    {
        $this->actingAs(User::factory()->active()->create());
        $codes = Country::whereIn('code', ['AT', 'HR', 'HU'])->pluck('id', 'code');
        $trip = Livewire::test(CreateTrip::class)
            ->fillForm(['title' => 'Dvije prijestolnice', 'destination' => 'Beč i Budimpešta', 'countries' => [$codes['AT'], $codes['HU']]])
            ->call('create')->assertHasNoFormErrors();
        $trip = $trip->instance()->getRecord();
        $this->assertSame(['AT', 'HU'], $trip->countries()->orderBy('code')->pluck('code')->all());
        $edit = Livewire::test(EditTrip::class, ['record' => $trip->id])->assertFormSet(['countries' => [(string) $codes['AT'], (string) $codes['HU']]]);
        $edit->fillForm(['countries' => []])->call('save')->assertHasNoFormErrors();
        $this->assertFalse($trip->countries()->exists());

        $hotel = Livewire::test(CreateHotel::class)
            ->fillForm(['name' => 'Hotel Rivijera', 'destination' => 'Makarska', 'country_id' => $codes['HR']])
            ->call('create')->assertHasNoFormErrors()->instance()->getRecord();
        $this->assertSame('HR', $hotel->country->code);
        $edit = Livewire::test(EditHotel::class, ['record' => $hotel->id])->assertFormSet(['country_id' => (string) $codes['HR']]);
        $edit->fillForm(['country_id' => null])->call('save')->assertHasNoFormErrors();
        $this->assertNull($hotel->fresh()->country_id);
    }

    public function test_staff_cannot_submit_unknown_country_ids(): void
    {
        $this->actingAs(User::factory()->active()->create());
        Livewire::test(CreateTrip::class)
            ->fillForm(['title' => 'Putovanje', 'destination' => 'Beč', 'countries' => [9999]])
            ->call('create')->assertHasFormErrors(['countries.0']);
        Livewire::test(CreateHotel::class)
            ->fillForm(['name' => 'Hotel', 'destination' => 'Zadar', 'country_id' => 9999])
            ->call('create')->assertHasFormErrors(['country_id']);
        $this->assertDatabaseCount('trips', 0);
        $this->assertDatabaseCount('hotels', 0);
    }

    public function test_search_combines_title_destination_and_country_and_filter_covers_both_trip_countries(): void
    {
        $trip = Trip::factory()->hasDepartures(1)->create([
            'title' => 'Vikend u prijestolnicama', 'destination' => 'Beč i Budimpešta', 'status' => 'published',
        ]);
        $trip->countries()->attach(Country::whereIn('code', ['AT', 'HU'])->pluck('id'));
        $legacy = Trip::factory()->hasDepartures(1)->create([
            'title' => 'Ljetni izlet', 'destination' => 'Makarska, Hrvatska', 'status' => 'published',
        ]);
        $legacy->regions()->attach(Label::resolveName('region', 'Jadran'));
        $draft = Trip::factory()->hasDepartures(1)->create(['status' => 'draft']);
        $draft->countries()->attach(Country::where('code', 'XK')->sole());
        $hotel = Hotel::factory()->has(HotelPackage::factory()->hasRates(1), 'packages')->create([
            'name' => 'Hotel Rivijera', 'destination' => 'Makarska', 'status' => 'published',
            'country_id' => Country::where('code', 'HR')->sole()->id,
        ]);

        foreach (['PRIJESTOLNICAMA', 'bec', 'MADARSKA', 'Bec Austrija', 'Madarska Austrija'] as $term) {
            $this->get(route('home', ['q' => $term]))->assertOk()
                ->assertViewHas('offers', fn ($offers) => $offers->pluck('title')->all() === [$trip->title]);
        }
        foreach (['AT', 'HU'] as $code) {
            $this->get(route('home', ['country' => $code]))->assertOk()
                ->assertViewHas('offers', fn ($offers) => $offers->pluck('title')->all() === [$trip->title])
                ->assertViewHas('countryChoices', fn ($choices) => $choices->keys()->all() === ['AT', 'HU']);
        }
        $this->get('/?country=HR')->assertOk()->assertViewHas('offers', fn ($offers) => $offers->isEmpty())
            ->assertSee('Ukloni filtar: Hrvatska')->assertSee(route('home', ['type' => 'hotel', 'country' => 'HR']).'#ponude');
        $this->get('/?type=hotel&country=HR&q=Rivijera+Hrvatska')->assertOk()
            ->assertViewHas('offers', fn ($offers) => $offers->pluck('title')->all() === [$hotel->name]);
        $this->get('/?q=Hrvatska')->assertViewHas('offers', fn ($offers) => $offers->pluck('title')->all() === [$legacy->title]);
        $this->get('/?region=jadran&country=ZZ')->assertViewHas('offers', fn ($offers) => $offers->total() === 2)
            ->assertViewHas('filters', ['type' => 'trip'])->assertDontSee('catalog-region');
    }

    public function test_catalog_disables_the_country_filter_without_assigned_countries(): void
    {
        Trip::factory()->hasDepartures(1)->create(['status' => 'published']);

        $this->get('/')->assertOk()->assertViewHas('offers', fn ($offers) => $offers->total() === 1)
            ->assertSee('id="catalog-country" disabled', false);
    }
}
