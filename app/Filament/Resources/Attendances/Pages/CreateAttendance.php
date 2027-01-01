<?php

namespace App\Filament\Resources\Attendances\Pages;

use App\Filament\Resources\Attendances\AttendanceResource;
use App\Filament\Resources\Attendances\Pages\ListAttendances;
use Filament\Resources\Pages\CreateRecord;

class CreateAttendance extends CreateRecord
{
    protected static string $resource = AttendanceResource::class;

    public function mount(): void
    {
        $this->authorizeAccess();
        $this->redirect(ListAttendances::getUrl(['action' => 'mark_attendance']));
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['marked_by'] = auth()->id();

        return $data;
    }
}
