<?php

namespace App\Filament\Resources\Leaves;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\Leaves\Pages\CreateLeave;
use App\Filament\Resources\Leaves\Pages\EditLeave;
use App\Filament\Resources\Leaves\Pages\ListLeaves;
use App\Models\AccountingEmployee;
use App\Models\AccountingLeave;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class LeaveResource extends Resource
{
    protected static ?string $model = AccountingLeave::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;
    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::CrmHr;
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Leaves';
    protected static ?string $modelLabel = 'Leave Request';
    protected static ?string $pluralModelLabel = 'Leave Requests';
    protected static ?string $slug = 'leaves';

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
        return static::canViewAny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Request Leave')
                ->description('Create a new leave application for an employee.')
                ->columns(2)
                ->schema([
                    Select::make('employee_id')
                        ->label('Employee Name')
                        ->options(fn (): array => AccountingEmployee::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()->preload()->required()->columnSpanFull(),
                    Select::make('leave_type')->label('Type of Leave')->options(AccountingLeave::leaveTypeOptions())->required()->native(false)->columnSpanFull(),
                    DatePicker::make('start_date')->label('Start Date')->required()->native(false),
                    DatePicker::make('end_date')->label('End Date')->required()->native(false)->afterOrEqual('start_date'),
                    Textarea::make('reason')->label('Reason for Leave')->placeholder('Briefly describe the reason...')->rows(4)->maxLength(3000)->columnSpanFull(),
                    Select::make('status')->options(AccountingLeave::statusOptions())->required()->default('pending')->native(false)
                        ->visible(fn (string $operation): bool => $operation === 'edit'),
                    Textarea::make('review_notes')->label('Review Note')->rows(2)->maxLength(2000)
                        ->visible(fn (string $operation): bool => $operation === 'edit'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.name')->label('Employee Details')->searchable()->sortable()
                    ->description(fn (AccountingLeave $record): ?string => $record->employee?->designation),
                TextColumn::make('leave_type')->label('Leave Type')->badge()
                    ->formatStateUsing(fn (string $state): string => AccountingLeave::leaveTypeOptions()[$state] ?? str($state)->headline()->toString()),
                TextColumn::make('date_range')->label('Duration')->state(fn (AccountingLeave $record): string => $record->start_date->format('d M Y').' – '.$record->end_date->format('d M Y')),
                TextColumn::make('days')->label('Days')->suffix(fn (int $state): string => $state === 1 ? ' day' : ' days'),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state): string => AccountingLeave::statusOptions()[$state] ?? str($state)->headline()->toString())
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success', 'rejected' => 'danger', default => 'warning',
                    }),
                TextColumn::make('reason')->limit(55)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('employee_id')->label('Employee')->relationship('employee', 'name')->searchable()->preload(),
                SelectFilter::make('status')->options(AccountingLeave::statusOptions()),
                SelectFilter::make('leave_type')->label('Leave Type')->options(AccountingLeave::leaveTypeOptions()),
            ])
            ->recordActions([
                Action::make('approve')->label('Approve')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->requiresConfirmation()->visible(fn (AccountingLeave $record): bool => $record->status === 'pending')
                    ->action(function (AccountingLeave $record): void {
                        $record->update(['status' => 'approved', 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
                        Notification::make()->title('Leave request approved')->success()->send();
                    }),
                Action::make('reject')->label('Reject')->icon(Heroicon::OutlinedXCircle)->color('danger')
                    ->requiresConfirmation()->visible(fn (AccountingLeave $record): bool => $record->status === 'pending')
                    ->schema([Textarea::make('review_notes')->label('Reason (Optional)')->rows(2)->maxLength(2000)])
                    ->action(function (AccountingLeave $record, array $data): void {
                        $record->update(['status' => 'rejected', 'review_notes' => $data['review_notes'] ?? null, 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
                        Notification::make()->title('Leave request rejected')->warning()->send();
                    }),
                EditAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeaves::route('/'),
            'create' => CreateLeave::route('/create'),
            'edit' => EditLeave::route('/{record}/edit'),
        ];
    }
}
