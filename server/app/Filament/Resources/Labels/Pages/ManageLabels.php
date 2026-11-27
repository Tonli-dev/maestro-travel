<?php

namespace App\Filament\Resources\Labels\Pages;

use App\Filament\Resources\Labels\LabelResource;
use App\Models\Label;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ManageLabels extends ManageRecords
{
    protected static string $resource = LabelResource::class;

    public function getTabs(): array
    {
        return [
            'sve' => Tab::make('Sve'),
            'kategorije' => Tab::make(Label::GROUPS['category'])
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('kind', 'category')),
            'sadrzaji' => Tab::make(Label::GROUPS['amenity'])
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('kind', 'amenity')),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Dodaj oznaku')->using(fn (array $data): Label => Label::resolveName($data['kind'], $data['name'], $data['featured'] ?? false)),
        ];
    }
}
