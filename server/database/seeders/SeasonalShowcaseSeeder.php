<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Hotel;
use App\Models\Label;
use App\Models\Trip;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;

class SeasonalShowcaseSeeder extends Seeder
{
    public const ZAGREB_DESCRIPTION = 'Adventske kućice, miris kuhanog vina i svjetla zagrebačkih trgova daju gradu poseban ugođaj u prosincu. Odaberite termin za svoj izlet u Zagreb.';

    public const ZAGREB_IMAGE = 'showcase/zagreb-advent.webp';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Ogledne sezonske ponude dozvoljene su samo lokalno ili u testovima.');
        }

        DB::transaction(function (): void {
            $summer = Label::resolveName('category', 'Ljetovanje 2027', true);
            $advent = Label::resolveName('category', 'Advent 2026', true);
            $croatia = Country::where('code', 'HR')->sole();
            $amenities = collect(['Bazen', 'Besplatan parking', 'Privatna plaža'])
                ->map(fn (string $name): int => Label::resolveName('amenity', $name)->id);

            foreach ([
                ['ogledni-zadar-ljeto', 'Ljeto u Zadru', 'Zadar', '2027-07-10', '2027-07-17', [$summer->id]],
                ['ogledni-zagreb-advent', 'Advent u Zagrebu', 'Zagreb', '2026-12-12', '2026-12-13', [$advent->id]],
            ] as [$slug, $name, $destination, $start, $end, $labels]) {
                $trip = Trip::firstOrCreate(['slug' => $slug], [
                    'title' => $name.' · ogledna ponuda', 'destination' => $destination, 'transport' => 'bus', 'status' => 'published',
                ]);
                if ($trip->wasRecentlyCreated) {
                    if ($slug === 'ogledni-zagreb-advent') {
                        Storage::disk('public')->put(self::ZAGREB_IMAGE, file_get_contents(__DIR__.'/assets/zagreb-advent.webp'));
                        $trip->description = self::ZAGREB_DESCRIPTION;
                        $trip->images = [self::ZAGREB_IMAGE];
                        $trip->is_featured = true;
                        $trip->save();
                    }
                    $trip->labels()->attach($labels);
                    $trip->countries()->attach($croatia);
                    $trip->departures()->create(['starts_at' => $start, 'ends_at' => $end]);
                }
            }
            $hotel = Hotel::firstOrCreate(['slug' => 'ogledni-hotel-ljeto-zadar'], [
                'name' => 'Ljetni boravak u Zadru · ogledni hotel', 'destination' => 'Zadar', 'status' => 'published', 'country_id' => $croatia->id,
                'description' => 'Izmišljeni hotel za pregled sezonskih ponuda i sadržaja.',
            ]);
            if ($hotel->wasRecentlyCreated) {
                $hotel->labels()->attach([$summer->id, ...$amenities]);
                $package = $hotel->packages()->create(['name' => 'Tjedan uz more', 'price_basis' => 'person_package', 'nights' => 7]);
                $package->rates()->create(['starts_at' => '2027-07-10', 'ends_at' => '2027-07-17']);
            }
        });
    }
}
