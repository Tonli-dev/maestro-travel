<?php

namespace App\Support;

use App\Models\Departure;
use App\Models\Hotel;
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
            'description' => 'Mjesto i atmosfera su u prvom planu. Odaberite za objavu koja predstavlja destinaciju.',
            'instruction' => 'U prvi plan stavi destinaciju.',
            'image' => 'Odaberi fotografski pristup i osloni se na priložene referentne fotografije ako su dostupne.',
        ],
        'promotion' => [
            'label' => 'Promotivna ponuda',
            'description' => 'Ističe glavne uvjete ponude, poput cijene, termina ili pogodnosti, kada su navedeni.',
            'instruction' => 'Istakni glavne podatke ponude. Spomeni popuste ili posebne uvjete samo ako su izričito navedeni.',
        ],
        'last_minute' => [
            'label' => 'Last minute',
            'description' => 'Za ponudu pred polazak ili kraj akcije. Koristi kratke poruke i samo navedene rokove.',
            'instruction' => 'Koristi kratke i izravne formulacije. Izostavi tvrdnje o žurnosti, preostalim mjestima, popustima i rokovima koji nisu navedeni.',
        ],
        'hotel' => [
            'label' => 'Boravak u hotelu',
            'description' => 'Predstavlja hotel, pogodnosti boravka i pakete navedene u opisima.',
            'instruction' => 'Istakni hotel, sadržaje i uvjete boravka koji su navedeni u opisima.',
            'image' => 'Za prikaz konkretnog hotela upotrijebi dostupnu referentnu fotografiju. Bez nje koristi općenit hotelski motiv.',
        ],
        'minimal' => [
            'label' => 'Minimalistički dizajn',
            'description' => 'Za jednostavnu objavu s malo teksta. Slika ostavlja više praznog prostora.',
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

    public static function templateDescription(mixed $template): ?string
    {
        return is_string($template) ? self::TEMPLATES[$template]['description'] ?? null : null;
    }

    public static function optionLabel(Departure $option): string
    {
        $start = $option->starts_at->format('d.m.Y.');
        $end = $option->ends_at->format('d.m.Y.');
        $range = $start === $end ? $start : $start.' – '.$end;
        $price = CatalogPresentation::money($option->price);
        if ($option->price !== null) {
            $price .= ' po osobi';
        }

        $availability = CatalogPresentation::AVAILABILITY[$option->availability] ?? 'Nedostupno';

        return implode(' · ', [$range, $price, $availability]);
    }

    /** @param Collection<int, Departure> $options */
    public static function build(
        Trip|Hotel $offer,
        string $template,
        string $output,
        ?string $imageFormat,
        Collection $options,
    ): string {
        $preset = self::TEMPLATES[$template];
        $instructions = [
            match ($output) {
                'image' => 'Izradi samo sliku za objavu Maestro Travel.',
                'caption' => 'Napiši samo opis objave na hrvatskom za sliku koju već imam.',
                'both' => 'Izradi sliku i napiši opis objave na hrvatskom za Maestro Travel.',
            },
            'Slijedi smjernice brenda i pisanja iz ovog ChatGPT projekta. Koristi samo navedene činjenice o ponudi. Izostavi sve podatke koji nedostaju.',
            $offer instanceof Hotel
                ? 'Iz opisa hotela i ponude preuzmi samo navedene pakete, cijene, datume i uvjete. Sačuvaj valutu, osnovu cijene i vezu svakog iznosa s pripadajućim paketom ili terminom.'
                : 'Ako piše „Cijena na upit“, zadrži taj izraz i ne dodaj iznos. Svaku cijenu i dostupnost zadrži uz pripadajući termin.',
            'Predložak: '.$preset['label'].'. '.$preset['instruction'],
        ];

        if ($output !== 'caption') {
            if (isset($preset['image'])) {
                $instructions[] = $preset['image'];
            }

            $instructions[] = $imageFormat === 'background'
                ? 'Za sliku izradi pozadinu za ponovnu upotrebu. Na slici izostavi datume, cijene, dostupnost i ostali vremenski osjetljiv tekst ponude. Te podatke koristi samo u opisu ako je zatražen.'
                : 'Izradi gotovu promotivnu grafiku. '.($offer instanceof Hotel
                    ? 'Istakni ključne podatke iz opisa ponude ili hotela. Ako navodiš cijenu ili datum, prepiši ga točno uz pripadajući paket i uvjete. Zadrži čitljiv raspored.'
                    : 'Unesi odabrane datume i pripadajuće cijene s točnom osnovom cijene. Prepiši ih točno kako su navedeni i zadrži čitljiv raspored.');
        }

        $facts = [
            $offer instanceof Trip ? 'Putovanje: '.$offer->title : 'Hotel: '.$offer->name,
        ];
        $details = ['Destinacija' => $offer->destination];

        if ($offer instanceof Trip) {
            $details['Prijevoz'] = CatalogPresentation::TRANSPORT[$offer->transport] ?? null;
        }

        foreach ($details as $label => $value) {
            if (filled($value)) {
                $facts[] = $label.': '.trim((string) $value);
            }
        }

        $prompt = implode("\n\n", $instructions)."\n\nPodaci o ponudi\n".implode("\n", $facts);

        if ($offer instanceof Hotel) {
            foreach (['Opis hotela' => $offer->description, 'Opis ponude' => $offer->offer_description] as $label => $description) {
                if (filled($description)) {
                    $prompt .= "\n\n".$label."\n".trim($description);
                }
            }

            return $prompt;
        }

        $dates = $options->map(function (Departure $option): string {
            $line = '- '.self::optionLabel($option);
            if (filled($option->departure_place)) {
                $line .= ' · Polazište: '.trim($option->departure_place);
            }

            return $line;
        });

        return $prompt."\n\nTermini\n".$dates->implode("\n");
    }
}
