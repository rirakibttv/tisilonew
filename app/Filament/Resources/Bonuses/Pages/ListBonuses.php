<?php

namespace App\Filament\Resources\Bonuses\Pages;

use App\Filament\Resources\Bonuses\BonusResource;
use App\Filament\Resources\Bonuses\Pages\CreateBonus;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListBonuses extends ListRecords
{
    protected static string $resource = BonusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add_bonus')->label('Add New Bonus')->icon('heroicon-o-plus-circle')
                ->url(fn (): string => CreateBonus::getUrl()),
        ];
    }
}
