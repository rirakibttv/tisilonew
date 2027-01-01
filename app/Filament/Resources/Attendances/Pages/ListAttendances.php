<?php

namespace App\Filament\Resources\Attendances\Pages;

use App\Filament\Resources\Attendances\AttendanceResource;
use App\Models\AccountingAttendance;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Schema;

class ListAttendances extends ListRecords
{
    protected static string $resource = AttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('mark_attendance')
                ->label('Mark Attendance')
                ->icon('heroicon-o-plus-circle')
                ->schema(fn (Schema $schema): array => AttendanceResource::form($schema->model(AccountingAttendance::class))->getComponents())
                ->action(function (array $data): void {
                    AccountingAttendance::query()->create([...$data, 'marked_by' => auth()->id()]);
                    Notification::make()->title('Attendance submitted')->success()->send();
                }),
        ];
    }
}
