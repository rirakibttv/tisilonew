<?php

namespace App\Filament\Resources\Attendances\Pages;

use App\Filament\Resources\Attendances\AttendanceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAttendances extends ListRecords
{
    protected static string $resource = AttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Mark Attendance')
                ->icon('heroicon-o-plus-circle')
                ->createAnother(false)
                ->mutateDataUsing(fn (array $data): array => [...$data, 'marked_by' => auth()->id()]),
        ];
    }
}
