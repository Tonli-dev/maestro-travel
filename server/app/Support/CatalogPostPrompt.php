<?php

namespace App\Support;

use App\Models\Departure;
use App\Models\Hotel;
use App\Models\HotelPackage;
use App\Models\HotelRate;
use App\Models\Trip;
use Illuminate\Support\Collection;

class CatalogPostPrompt
{
    public const OUTPUTS = [
        'image' => 'Slika',
        'caption' => 'Opis objave',
        'both' => 'Oboje',
    ];

    public const IMAGE_FORMATS = [
        'background' => 'Pozadina za ponovnu upotrebu',
        'graphic' => 'Gotova promotivna grafika',
    ];

    private const TEMPLATES = [
        'destination' => [
            'label' => 'Fotografija destinacije',
            'instruction' => 'U prvi plan stavi destinaciju.',
            'image' => 'Odaberi fotografski pristup i osloni se na priložene referentne fotografije ako su dostupne.',
        ],
        'promotion' => [
            'label' => 'Promotivna ponuda',
            'instruction' => 'Istakni glavne podatke ponude. Spomeni popuste ili posebne uvjete samo ako su izričito navedeni.',
        ],
        'last_minute' => [
            'label' => 'Last minute',
            'instruction' => 'Koristi kratke i izravne formulacije. Izostavi tvrdnje o žurnosti, preostalim mjestima, popustima i rokovima koji nisu navedeni.',
        ],
        'hotel' => [
            'label' => 'Boravak u hotelu',
            'instruction' => 'Usredotoči se na odabrani paket i spremljene pojedinosti o boravku.',
            'image' => 'Za prikaz konkretnog hotela upotrijebi dostupnu referentnu fotografiju. Bez nje koristi općenit hotelski motiv.',
        ],
        'minimal' => [
            'label' => 'Minimalistički dizajn',
            'instruction' => 'Koristi sažet tekst.',
            'image' => 'Odaberi jednostavnu kompoziciju s dovoljno praznog prostora.',
        ],
    ];

    /** @return array<string, string> */
    public static function templates(Trip|Hotel $offer): array
    {
        $templates = array_map(fn (array $template): string => $template['label'], self::TEMPLATES);

        if ($offer instanceof Trip) {
            unset($templates['hotel']);
        }

        return $templates;
    }

    public static function optionLabel(Departure|HotelRate $option, ?HotelPackage $package = null): string
    {
        $start = $option->starts_at->format('d.m.Y.');
        $end = $option->ends_at->format('d.m.Y.');
        $range = $start === $end ? $start : $start.' – '.$end;
        $price = CatalogPresentation::money($option->price);
        $basis = $package ? (CatalogPresentation::BASES[$package->price_basis] ?? null) : 'po osobi';
        if ($basis !== null) {
            $price .= $option->price === null
                ? ($package ? ' (osnova cijene: '.$basis.')' : '')
                : ' '.$basis;
        }

        $availability = CatalogPresentation::AVAILABILITY[$option->availability] ?? 'Nedostupno';

        return implode(' · ', [$range, $price, $availability]);
    }

    /** @param Collection<int, Departure|HotelRate> $options */
    public static function build(
        Trip|Hotel $offer,
        string $template,
        string $output,
        ?string $imageFormat,
        Collection $options,
        ?HotelPackage $package = null,
    ): string {
        $preset = self::TEMPLATES[$template];
        $instructions = [
            match ($output) {
                'image' => 'Izradi samo sliku za objavu Maestro Travel.',
                'caption' => 'Napiši samo opis objave na hrvatskom za sliku koju već imam.',
                'both' => 'Izradi sliku i napiši opis objave na hrvatskom za Maestro Travel.',
            },
            'Slijedi smjernice brenda i pisanja iz ovog ChatGPT projekta. Koristi samo navedene činjenice o ponudi. Izostavi sve podatke koji nedostaju. Ako piše „Cijena na upit“, zadrži taj izraz i ne dodaj iznos. Svaku cijenu i dostupnost zadrži uz pripadajući termin.',
            'Predložak: '.$preset['label'].'. '.$preset['instruction'],
        ];

        if ($output !== 'caption') {
            if (isset($preset['image'])) {
                $instructions[] = $preset['image'];
            }

            $instructions[] = $imageFormat === 'background'
                ? 'Za sliku izradi pozadinu za ponovnu upotrebu. Na slici izostavi datume, cijene, dostupnost i ostali vremenski osjetljiv tekst ponude. Te podatke koristi samo u opisu ako je zatražen.'
                : 'Izradi gotovu promotivnu grafiku. Unesi odabrane datume i pripadajuće cijene s točnom osnovom cijene. Prepiši ih točno kako su navedeni i zadrži čitljiv raspored.';
        }

        $facts = [
            $offer instanceof Trip ? 'Putovanje: '.$offer->title : 'Hotel: '.$offer->name,
        ];
        $details = ['Destinacija' => $offer->destination];

        if ($offer instanceof Trip) {
            $details['Prijevoz'] = CatalogPresentation::TRANSPORT[$offer->transport] ?? null;
        }

        if ($package !== null) {
            $details += [
                'Paket' => $package->name,
                'Tip sobe' => $package->room_type,
                'Usluga prehrane' => $package->board,
                'Broj noćenja' => $package->nights,
            ];
        }

        foreach ($details as $label => $value) {
            if (filled($value)) {
                $facts[] = $label.': '.trim((string) $value);
            }
        }

        $dates = $options->map(function (Departure|HotelRate $option) use ($package): string {
            $line = '- '.self::optionLabel($option, $package);
            if ($option instanceof Departure && filled($option->departure_place)) {
                $line .= ' · Polazište: '.trim($option->departure_place);
            }

            return $line;
        });

        return implode("\n\n", $instructions)
            ."\n\nPodaci o ponudi\n".implode("\n", $facts)
            ."\n\nTermini\n".$dates->implode("\n");
    }
}
