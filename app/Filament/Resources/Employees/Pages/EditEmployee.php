<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\AccountingDepartment;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;

class EditEmployee extends EditRecord
{
    protected static string $resource = EmployeeResource::class;

    protected ?string $loginPassword = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['email'] = $this->record->email ?? $this->record->user?->email;
        $data['phone'] = $this->record->phone ?? $this->record->user?->phone;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->loginPassword = $data['login_password'] ?? null;
        unset($data['login_password']);

        return $data;
    }

    protected function afterSave(): void
    {
        $department = AccountingDepartment::query()->findOrFail($this->record->department_id);
        $attributes = [
            'name' => $this->record->name,
            'email' => $this->record->email,
            'phone' => $this->record->phone,
            'role' => UserRole::Employee,
            'rbac_role_id' => $department->access_role_id,
            'status' => $this->record->is_active ? UserStatus::Active : UserStatus::Inactive,
        ];

        if (filled($this->loginPassword)) {
            $attributes['password'] = $this->loginPassword;
        }

        $user = $this->record->user;

        if ($user) {
            $user->update($attributes);

            return;
        }

        $attributes['password'] = $this->loginPassword;
        $user = User::query()->create($attributes);
        $this->record->user()->associate($user);
        $this->record->save();
    }
}
