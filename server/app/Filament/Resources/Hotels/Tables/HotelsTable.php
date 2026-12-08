<?php

namespace App\Filament\Resources\Hotels\Tables;

use App\Filament\Resources\CatalogTable;
use App\Models\Hotel;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

/**
 * Compact hotels list: name with destination and status. Status tabs live on ListHotels.
 */
class HotelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                IconColumn::make('is_featured')->label('')->width('1%')
                    ->state(fn (Hotel $record): bool => $record->is_featured && $record->canBeFeatured())
                    ->icon(fn (bool $state): Heroicon => $state ? Heroicon::Star : Heroicon::OutlinedStar)
                    ->color(fn (bool $state, Hotel $record): string => match (true) {
                        ! $record->canBeFeatured() => 'gray',
                        $state => 'warning',
                        default => 'gray',
                    })
                    ->extraAttributes(fn (Hotel $record): array => $record->canBeFeatured() ? [] : ['style' => 'opacity:.4', 'aria-disabled' => 'true'])
                    ->tooltip(fn (Hotel $record): string => match (true) {
                        ! $record->canBeFeatured() => 'Samo objavljen hotel može biti izdvojeno.',
                        $record->is_featured => 'Ukloni iz naslovnog karusela.',
                        default => 'Dodaj u naslovni karusel. Prikazuje se na naslovnici.',
                    })
                    ->action(function (Hotel $record): void {
                        if ($record->canBeFeatured()) {
                            $record->update(['is_featured' => ! $record->is_featured]);
                        }
                    })
                    ->disabledClick(fn (Hotel $record): bool => ! $record->canBeFeatured())
                    ->alignCenter()->sortable(),
                TextColumn::make('name')->label('Hotel')->searchable(['name', 'destination'])->sortable()
                    ->description(fn (Hotel $record): string => $record->destination)->wrap(),
                CatalogTable::status(),
                CatalogTable::updatedAt(),
            ])->defaultSort('updated_at', 'desc')
            ->filters([
                TernaryFilter::make('is_featured')->label('Izdvojeno')->trueLabel('Samo izdvojena')->falseLabel('Bez izdvojenih'),
                TrashedFilter::make(),
            ])->recordActions(CatalogTable::recordActions());
    }
}
