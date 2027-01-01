<?php

namespace App\Filament\Resources\Attendances;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\Attendances\Pages\CreateAttendance;
use App\Filament\Resources\Attendances\Pages\EditAttendance;
use App\Filament\Resources\Attendances\Pages\ListAttendances;
use App\Models\AccountingAttendance;
use App\Models\AccountingEmployee;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Get;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use UnitEnum;

class AttendanceResource extends Resource
{
    protected static ?string $model = AccountingAttendance::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;
    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::CrmHr;
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Attendance';
    protected static ?string $modelLabel = 'Attendance';
    protected static ?string $pluralModelLabel = 'Attendance';
    protected static ?string $slug = 'attendances';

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
            Section::make('Mark Attendance')
                ->description('Record daily attendance for an employee.')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('employee_id')
                        ->label('Select Employee')
                        ->options(fn (): array => AccountingEmployee::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()->preload()->required()
                        ->rules(fn (Get $get, ?AccountingAttendance $record): array => [
                            Rule::unique('accounting_attendances', 'employee_id')
                                ->where(fn ($query) => $query->where('attendance_date', $get('attendance_date')))
                                ->ignore($record?->id),
                        ]),
                    DatePicker::make('attendance_date')->label('Attendance Date')->required()->default(now())->native(false),
                    TimePicker::make('check_in')->label('Check In')->seconds(false),
                    TimePicker::make('check_out')->label('Check Out')->seconds(false)->after('check_in'),
                    Select::make('status')->options(AccountingAttendance::statusOptions())->required()->default('present')->native(false)->columnSpanFull(),
                    Textarea::make('notes')->label('Notes (Optional)')->placeholder('Any remarks regarding attendance...')->rows(3)->maxLength(2000)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.name')->label('Employee Details')->searchable()->sortable()
                    ->description(fn (AccountingAttendance $record): ?string => $record->employee?->designation),
                TextColumn::make('attendance_date')->label('Date')->date()->sortable(),
                TextColumn::make('check_in')->label('Check In')->time('h:i A')->placeholder('—'),
                TextColumn::make('check_out')->label('Check Out')->time('h:i A')->placeholder('—'),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state): string => AccountingAttendance::statusOptions()[$state] ?? str($state)->headline()->toString())
                    ->color(fn (string $state): string => match ($state) {
                        'present' => 'success', 'late' => 'warning', 'half_day' => 'info', 'absent' => 'danger', default => 'gray',
                    }),
                TextColumn::make('notes')->label('Notes')->limit(45)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('employee_id')->label('Employee')->relationship('employee', 'name')->searchable()->preload(),
                SelectFilter::make('status')->options(AccountingAttendance::statusOptions()),
                Filter::make('date')->schema([
                    DatePicker::make('from')->label('From Date')->native(false),
                    DatePicker::make('until')->label('To Date')->native(false),
                ])->query(function (Builder $query, array $data): Builder {
                    return $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('attendance_date', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('attendance_date', '<=', $date));
                }),
                Filter::make('month')->schema([
                    Select::make('month')->label('Month')->options(collect(range(1, 12))->mapWithKeys(fn (int $month): array => [$month => now()->startOfYear()->month($month)->format('F')])->all())->native(false),
                    Select::make('year')->label('Year')->options(collect(range(now()->year - 3, now()->year + 1))->mapWithKeys(fn (int $year): array => [$year => $year])->all())->default(now()->year)->native(false),
                ])->query(function (Builder $query, array $data): Builder {
                    return $query->when($data['month'] ?? null, fn (Builder $q, $month) => $q->whereMonth('attendance_date', $month))
                        ->when($data['year'] ?? null, fn (Builder $q, $year) => $q->whereYear('attendance_date', $year));
                }),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('attendance_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAttendances::route('/'),
            'create' => CreateAttendance::route('/create'),
            'edit' => EditAttendance::route('/{record}/edit'),
        ];
    }
}
