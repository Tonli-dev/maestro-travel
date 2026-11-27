<?php

namespace Database\Seeders;

use App\Models\Trip;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

class InstagramOffersSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('Uvoz objava dopušten je samo lokalno ili u testovima.');
        }

        $offers = [
            ['instagram-advent-budimpesta-2026', 'Advent u Budimpešti i Sent Andreji', 'Budimpešta, Sent Andreja', 'bus', 'Advent u Budimpešti uz fakultativne izlete u Sent Andreju i krstarenje Dunavom. Jedno noćenje s doručkom u hotelu s tri zvjezdice.', 'Fakultativni izleti, boravišna pristojba i putničko osiguranje plaćaju se dodatno.', ['2026-12-04', '2026-12-11', '2026-12-18', '2026-12-25'], 3, '219.00', 'DfpCBFqIwWy'],
            ['instagram-advent-bec-2026', 'Advent u Beču', 'Beč', 'bus', 'Advent u Beču uz jedno noćenje s doručkom u hotelu Eventhotel Pyramide 4★.', 'Fakultativni izleti i dodatne usluge plaćaju se posebno.', ['2026-12-18'], 3, '275.00', 'DfpB7e1Ies8'],
            ['instagram-advent-zagreb-2026', 'Advent u Zagrebu – jednodnevni izlet', 'Zagreb', 'bus', 'Jednodnevni adventski izlet u Zagreb, bez noćenja. Učenici, studenti i umirovljenici: 59 KM; djeca do 6 godina u pratnji dvije odrasle osobe: 49 KM.', null, ['2026-12-05', '2026-12-12', '2026-12-19', '2026-12-26'], 1, '69.00', 'DfpArYxopG5'],
            ['instagram-istanbul-nova-godina-2027', 'Nova godina u Istanbulu', 'Istanbul', 'plane', 'Avionski prijevoz iz Sarajeva i pet noćenja u hotelu 3★. Oglašena cijena od 949 KM po osobi; aktualnu cijenu za termin potvrđuje agencija.', 'Fakultativni izleti plaćaju se dodatno.', ['2026-12-28'], 6, null, 'DfmSEGjI7FD'],
            ['instagram-bar-nova-godina-2027', 'Nova godina u Baru', 'Bar', 'bus', 'Nova godina u Baru uz dvije noći s doručkom u hotelu Pharos 3★ i autobusni prijevoz. Redovna cijena 330 KM po osobi.', null, ['2026-12-30'], 4, '330.00', 'DfmRfLLo8Kw'],
            ['instagram-budimpesta-nova-godina-2027', 'Nova godina u Budimpešti – bez noćenja', 'Budimpešta', 'bus', 'Novogodišnje putovanje u Budimpeštu bez noćenja, uz prijevoz turističkim autobusom.', 'Fakultativni sadržaji plaćaju se dodatno.', ['2026-12-31'], 2, '99.00', 'DfmQs6yo-zt'],
            ['instagram-bec-parndorf-sijecanj-2027', 'Beč i Parndorf', 'Beč, Parndorf', null, 'Razgledavanje Beča i shopping u Parndorfu. Oglašena cijena od 219 KM; cijenu pojedinog termina potvrđuje agencija.', null, ['2027-01-08', '2027-01-15', '2027-01-22'], 3, null, 'DgMzXNEIcsP'],
            ['instagram-venecija-karneval-2027', 'Karneval u Veneciji', 'Venecija', null, 'Karneval u Veneciji. Oglašena cijena od 119 KM; cijenu pojedinog termina potvrđuje agencija.', null, ['2027-01-22', '2027-01-29'], 3, null, 'DgMzXNEIcsP'],
        ];

        DB::transaction(function () use ($offers): void {
            foreach ($offers as [$slug, $title, $destination, $transport, $description, $excluded, $dates, $days, $price, $post]) {
                $trip = Trip::firstOrCreate(['slug' => $slug], [
                    'title' => $title, 'destination' => $destination, 'transport' => $transport,
                    'description' => $description.' Izvor: https://www.instagram.com/p/'.$post.'/',
                    'excluded' => $excluded, 'status' => 'published',
                ]);
                if (! $trip->wasRecentlyCreated) {
                    continue;
                }
                foreach ($dates as $date) {
                    $start = CarbonImmutable::parse($date);
                    $trip->departures()->create([
                        'starts_at' => $date, 'ends_at' => $start->addDays($days - 1)->toDateString(),
                        'price' => $price, 'currency' => 'BAM', 'availability' => 'on_request',
                        'departure_place' => $slug === 'instagram-istanbul-nova-godina-2027' ? 'Sarajevo' : null,
                    ]);
                }
            }
        });
    }
}
