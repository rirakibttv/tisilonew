<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Models\AccountingDepartment;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class CreateEmployee extends CreateRecord
{
    protected static string $resource = EmployeeResource::class;

    public function mount(): void
    {
        $this->authorizeAccess();
        $this->redirect(ListEmployees::getUrl(['action' => 'new_employee']));
    }

    protected ?string $loginPassword = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->loginPassword = $data['login_password'];
        unset($data['login_password']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $department = AccountingDepartment::query()->findOrFail($this->record->department_id);

        $user = User::query()->create([
            'name' => $this->record->name,
            'email' => $this->record->email,
            'phone' => $this->record->phone,
            'password' => $this->loginPassword,
            'role' => UserRole::Employee,
            'rbac_role_id' => $department->access_role_id,
            'status' => $this->record->is_active ? UserStatus::Active : UserStatus::Inactive,
        ]);

        $this->record->user()->associate($user);
        $this->record->save();
    }
}
