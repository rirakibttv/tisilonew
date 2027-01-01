<?php

namespace App\Filament\Resources\Departments\Pages;

use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Resources\Departments\Pages\ListDepartments;
use Filament\Resources\Pages\CreateRecord;

class CreateDepartment extends CreateRecord
{
    protected static string $resource = DepartmentResource::class;

    public function mount(): void
    {
        $this->authorizeAccess();
        $this->redirect(ListDepartments::getUrl(['action' => 'create_department']));
    }
}
