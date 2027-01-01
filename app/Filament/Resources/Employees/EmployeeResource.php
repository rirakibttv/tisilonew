<?php

namespace App\Filament\Resources\Employees;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Resources\Employees\Pages\EditEmployee;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Employees\RelationManagers\SalaryPaymentsRelationManager;
use App\Filament\Resources\Employees\RelationManagers\UploadedProductsRelationManager;
use App\Models\AccountingEmployee;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use UnitEnum;

class EmployeeResource extends Resource
{
    protected static ?string $model = AccountingEmployee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::CrmHr;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'Employees';

    protected static ?string $modelLabel = 'Employee';

    protected static ?string $pluralModelLabel = 'Employees';

    protected static ?string $slug = 'employees';

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('crm_hr.manage') ?? false;
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny() && ! $record->user_id && ! $record->salaryPayments()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Employee Details')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('designation')->label('Designation')->maxLength(255),
                Select::make('department_id')
                    ->relationship('department', 'name')
                    ->searchable()->preload()->required()
                    ->helperText('The employee will automatically receive the access role assigned to this department.'),
                TextInput::make('email')
                    ->email()->maxLength(255)->requiredWithout('phone')
                    ->rules(fn (?AccountingEmployee $record): array => [
                        $record?->user_id
                            ? Rule::unique('users', 'email')->ignore($record->user_id)
                            : Rule::unique('users', 'email'),
                    ]),
                TextInput::make('phone')
                    ->tel()->maxLength(32)->requiredWithout('email')
                    ->rules(fn (?AccountingEmployee $record): array => [
                        $record?->user_id
                            ? Rule::unique('users', 'phone')->ignore($record->user_id)
                            : Rule::unique('users', 'phone'),
                    ]),
                TextInput::make('login_password')
                    ->label('Panel Password')
                    ->password()->revealable()->minLength(8)
                    ->required(fn (string $operation, ?AccountingEmployee $record): bool => $operation === 'create' || blank($record?->user_id))
                    ->dehydrated(fn ($state): bool => filled($state))
                    ->helperText('Employees can sign in with either their email or phone number.'),
                Textarea::make('address')->rows(3)->columnSpanFull(),
                Toggle::make('is_active')->label('Active')->default(true),
                Textarea::make('notes')->rows(3)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('designation')->label('Designation')->searchable(),
            TextColumn::make('phone')->searchable()->copyable(),
            TextColumn::make('uploaded_products_count')
                ->counts('uploadedProducts')
                ->label('Products')
                ->badge()
                ->color('primary')
                ->url(fn (AccountingEmployee $record): string => static::getUrl('edit', [
                    'record' => $record,
                    'relation' => '1',
                ])),
            TextColumn::make('total_salary_paid')->label('Salary Paid')->money('BDT'),
            IconColumn::make('is_active')->label('Active')->boolean(),
        ])->filters([TernaryFilter::make('is_active')->label('Status')])
            ->recordActions([EditAction::make()])
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [SalaryPaymentsRelationManager::class, UploadedProductsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployees::route('/'),
            'create' => CreateEmployee::route('/create'),
            'edit' => EditEmployee::route('/{record}/edit'),
        ];
    }
}
