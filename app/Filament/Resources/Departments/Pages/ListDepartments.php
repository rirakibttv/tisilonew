<?php

namespace App\Filament\Resources\Departments\Pages;

use App\Filament\Resources\Departments\DepartmentResource;
use App\Models\AccountingDepartment;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Schema;

class ListDepartments extends ListRecords
{
    protected static string $resource = DepartmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create_department')->label('Create Department')->icon('heroicon-o-plus-circle')
                ->schema(fn (Schema $schema): array => DepartmentResource::form($schema->model(AccountingDepartment::class))->getComponents())
                ->action(function (array $data): void {
                    AccountingDepartment::query()->create($data);
                    Notification::make()->title('Department created')->success()->send();
                }),
        ];
    }
}
