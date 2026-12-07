<?php

namespace App\Filament\Resources\Hotels\Tables;

use App\Filament\Resources\CatalogTable;
use App\Models\Hotel;
use Filament\Tables\Columns\TextColumn;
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
                TextColumn::make('name')->label('Hotel')->searchable(['name', 'destination'])->sortable()
                    ->description(fn (Hotel $record): string => $record->destination)->wrap(),
                CatalogTable::status(),
                CatalogTable::updatedAt(),
            ])->defaultSort('updated_at', 'desc')
            ->filters([
                TrashedFilter::make(),
            ])->recordActions(CatalogTable::recordActions());
    }
}
