<?php

namespace App\Filament\Resources;

use App\Models\Departure;
use App\Models\Hotel;
use App\Models\HotelPackage;
use App\Models\HotelRate;
use App\Models\Trip;
use App\Support\CatalogPostPrompt;
use App\Support\CatalogPresentation;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\GridDirection;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Relations\Relation;

class CatalogPostAction
{
    public static function make(): Action
    {
        return Action::make('createPost')
            ->label('Izradi objavu')
            ->visible(fn (Trip|Hotel $record): bool => ! $record->trashed())
            ->modalDescription('Prompt koristi posljednje spremljene podatke ponude.')
            ->modalWidth(Width::ExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Zatvori')
            ->formWrapper(false)
            ->schema(self::schema(...));
    }

    /** @return array<Component> */
    private static function schema(Trip|Hotel $record): array
    {
        $upcoming = function (Relation $query): void {
            app(CatalogPresentation::class)->future($query);
            $query->orderBy('starts_at')->orderBy('id');
        };
        $offer = $record->fresh($record instanceof Trip ? ['departures' => $upcoming] : ['packages.rates' => $upcoming]);

        if ($offer === null || $offer->trashed()) {
            return [Text::make('Ponuda više nije dostupna.')];
        }

        return [
            Select::make('template')
                ->label('Predložak')
                ->options(CatalogPostPrompt::templates($offer))
                ->default($offer instanceof Trip ? 'destination' : 'hotel')
                ->selectablePlaceholder(false)
                ->live(),
            ...($offer instanceof Trip ? self::tripFields($offer) : self::hotelFields($offer)),
            Radio::make('output')
                ->label('Sadržaj')
                ->options(CatalogPostPrompt::OUTPUTS)
                ->default('both')
                ->inline()
                ->live(),
            Select::make('imageFormat')
                ->label('Vrsta slike')
                ->options(CatalogPostPrompt::IMAGE_FORMATS)
                ->default('background')
                ->selectablePlaceholder(false)
                ->visible(fn (Get $get): bool => in_array($get('output'), ['image', 'both'], true))
                ->helperText(fn (Get $get): ?string => $get('imageFormat') === 'graphic'
                    ? 'Prije objave provjerite datume, cijene, jedinice i pravopis na grafici.'
                    : null)
                ->live(),
            View::make('filament.catalog-post-preview')
                ->viewData(fn (Get $get): array => self::preview($offer, $get)),
        ];
    }

    /** @return array<Component> */
    private static function tripFields(Trip $trip): array
    {
        return [
            CheckboxList::make('departures')
                ->label('Termini putovanja')
                ->gridDirection(GridDirection::Row)
                ->options($trip->departures->mapWithKeys(fn (Departure $departure): array => [
                    $departure->id => CatalogPostPrompt::optionLabel($departure),
                ])->all())
                ->disableOptionWhen(fn (string $value): bool => ! self::selectable($trip->departures->find($value)))
                ->searchable($trip->departures->count() > 5)
                ->searchPrompt('Pretraži termine')
                ->noSearchResultsMessage('Nema rezultata.')
                ->extraAttributes(['class' => 'max-h-48 overflow-y-auto p-1'])
                ->visible($trip->departures->isNotEmpty())
                ->live(),
        ];
    }

    /** @return array<Component> */
    private static function hotelFields(Hotel $hotel): array
    {
        return [
            Select::make('package')
                ->label('Paket')
                ->options($hotel->packages->pluck('name', 'id')->all())
                ->placeholder('Odaberite paket')
                ->visible($hotel->packages->isNotEmpty())
                ->afterStateUpdated(fn (Set $set) => $set('rate', null))
                ->live(),
            Radio::make('rate')
                ->label('Termin i cijena')
                ->options(function (Get $get) use ($hotel): array {
                    $package = self::package($hotel, $get('package'));

                    return $package?->rates->mapWithKeys(fn (HotelRate $rate): array => [
                        $rate->id => CatalogPostPrompt::optionLabel($rate, $package),
                    ])->all() ?? [];
                })
                ->disableOptionWhen(function (string $value, Get $get) use ($hotel): bool {
                    $package = self::package($hotel, $get('package'));

                    return ! self::selectable($package?->rates->find($value));
                })
                ->extraAttributes(['class' => 'max-h-48 overflow-y-auto p-1'])
                ->visible(fn (Get $get): bool => self::package($hotel, $get('package'))?->rates->isNotEmpty() ?? false)
                ->live(),
        ];
    }

    /** @return array{prompt: ?string, message: ?string} */
    private static function preview(Trip|Hotel $offer, Get $get): array
    {
        $invalidSelection = 'Odabrani termin više nije dostupan.';
        $package = null;
        $message = null;
        $options = collect();

        if ($offer instanceof Trip) {
            $eligible = $offer->departures->filter(self::selectable(...));
            $selection = $get('departures') ?? [];
            $invalidDepartures = $invalidSelection.' Zatvorite prozor i ponovno odaberite termine.';
            if ($eligible->isEmpty()) {
                $message = 'Putovanje nema nadolazećih termina za odabir.';
            } elseif (! is_array($selection) || ! array_is_list($selection)) {
                $message = $invalidDepartures;
            } else {
                $selectedIds = collect($selection)->map(self::id(...));
                $options = $eligible->filter(fn (Departure $departure): bool => $selectedIds->containsStrict((string) $departure->id));
                if ($options->count() !== count($selection)) {
                    $message = $invalidDepartures;
                }
            }
        } else {
            $packageId = $get('package');
            $package = self::package($offer, $packageId);
            if ($offer->packages->isEmpty()) {
                $message = 'Hotel nema spremljenih paketa.';
            } elseif ($package === null && filled($packageId)) {
                $message = 'Odabrani paket više nije dostupan. Odaberite paket ponovno.';
            } elseif ($package !== null) {
                $rateId = $get('rate');
                $rate = $package->rates->find(self::id($rateId));
                if (! $package->rates->contains(self::selectable(...))) {
                    $message = 'Odabrani paket nema nadolazećih termina za odabir.';
                } elseif (self::selectable($rate)) {
                    $options = collect([$rate]);
                } elseif (filled($rateId)) {
                    $message = $invalidSelection.' Odaberite termin ponovno.';
                }
            }
        }

        if ($message !== null || $options->isEmpty()) {
            return ['prompt' => null, 'message' => $message];
        }

        $template = $get('template');
        $output = $get('output');
        $imageFormat = $output === 'caption' ? null : $get('imageFormat');
        if (! self::validChoice($template, CatalogPostPrompt::templates($offer))
            || ! self::validChoice($output, CatalogPostPrompt::OUTPUTS)
            || ($output !== 'caption' && ! self::validChoice($imageFormat, CatalogPostPrompt::IMAGE_FORMATS))) {
            return ['prompt' => null, 'message' => 'Provjerite odabir predloška i sadržaja.'];
        }

        return [
            'prompt' => CatalogPostPrompt::build($offer, $template, $output, $imageFormat, $options, $package),
            'message' => null,
        ];
    }

    private static function package(Hotel $hotel, mixed $id): ?HotelPackage
    {
        return $hotel->packages->find(self::id($id));
    }

    private static function id(mixed $value): ?string
    {
        return (is_int($value) || is_string($value)) && ctype_digit((string) $value) ? (string) $value : null;
    }

    private static function selectable(Departure|HotelRate|null $option): bool
    {
        return in_array($option?->availability, ['available', 'on_request'], true);
    }

    /** @param array<string, string> $choices */
    private static function validChoice(mixed $value, array $choices): bool
    {
        return is_string($value) && isset($choices[$value]);
    }
}
