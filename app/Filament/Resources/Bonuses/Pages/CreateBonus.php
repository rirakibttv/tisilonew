<?php

namespace App\Filament\Resources\Bonuses\Pages;

use App\Filament\Resources\Bonuses\BonusResource;
use App\Filament\Resources\Bonuses\Pages\ListBonuses;
use Filament\Resources\Pages\CreateRecord;

class CreateBonus extends CreateRecord
{
    protected static string $resource = BonusResource::class;

    public function mount(): void
    {
        $this->authorizeAccess();
        $this->redirect(ListBonuses::getUrl(['action' => 'add_bonus']));
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return BonusResource::prepareCreateData($data);
    }
}
