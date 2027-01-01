<?php

namespace App\Filament\Resources\Leaves\Pages;

use App\Filament\Resources\Leaves\LeaveResource;
use App\Models\AccountingLeave;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Schema;

class ListLeaves extends ListRecords
{
    protected static string $resource = LeaveResource::class;

    protected function getHeaderActions(): array
    {
        return [Action::make('add_leave')->label('Add New Leave')->icon('heroicon-o-plus-circle')
            ->schema(fn (Schema $schema): array => LeaveResource::form($schema->model(AccountingLeave::class))->getComponents())
            ->action(function (array $data): void {
                AccountingLeave::query()->create([...$data, 'status' => 'pending']);
                Notification::make()->title('Leave request added')->success()->send();
            })];
    }
}
