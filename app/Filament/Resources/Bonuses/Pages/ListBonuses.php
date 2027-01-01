<?php

namespace App\Filament\Resources\Bonuses\Pages;

use App\Filament\Resources\Bonuses\BonusResource;
use App\Models\AccountingBonus;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Schema;

class ListBonuses extends ListRecords
{
    protected static string $resource = BonusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add_bonus')->label('Add New Bonus')->icon('heroicon-o-plus-circle')
                ->schema(fn (Schema $schema): array => BonusResource::form($schema->model(AccountingBonus::class))->getComponents())
                ->action(function (array $data): void {
                    AccountingBonus::query()->create(BonusResource::prepareCreateData($data));
                    Notification::make()->title('Bonus awarded')->success()->send();
                }),
        ];
    }
}
