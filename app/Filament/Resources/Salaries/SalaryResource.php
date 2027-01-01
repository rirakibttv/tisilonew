<?php

namespace App\Filament\Resources\Salaries;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\Salaries\Pages\ListSalaries;
use App\Models\AccountingSalary;
use App\Models\AccountingBonus;
use App\Models\FundAccount;
use App\Models\FundTransaction;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class SalaryResource extends Resource
{
    protected static ?string $model = AccountingSalary::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;
    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::CrmHr;
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Salaries';
    protected static ?string $modelLabel = 'Salary';
    protected static ?string $pluralModelLabel = 'Salaries';
    protected static ?string $slug = 'salaries';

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
        return static::canViewAny() && $record->status !== 'paid';
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny() && $record->status !== 'paid';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.name')->label('Employee Details')->searchable()->sortable()
                    ->description(fn (AccountingSalary $record): string => 'ID: '.($record->employee?->id ?? '—')),
                TextColumn::make('salary_month')->label('Month')->date('M Y')->sortable(),
                TextColumn::make('attendance_summary')->label('Attendance Summary')->state(fn (AccountingSalary $record): string => "W: {$record->holiday_days}   P: {$record->present_days}   A: {$record->absent_days}")
                    ->badge()->color('gray'),
                TextColumn::make('gross_salary')->label('Gross Salary')->money('BDT'),
                TextColumn::make('deductions')->label('Deductions')->money('BDT')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('bonuses')->label('Bonuses')->money('BDT')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('net_payable')->label('Net Payable')->money('BDT')->weight('bold'),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state): string => str($state)->headline()->toString())
                    ->color(fn (string $state): string => $state === 'paid' ? 'success' : 'info'),
            ])
            ->filters([
                SelectFilter::make('employee_id')->label('Employee')->relationship('employee', 'name')->searchable()->preload(),
                SelectFilter::make('status')->options(['calculated' => 'Calculated', 'paid' => 'Paid']),
                Filter::make('month')->schema([
                    DatePicker::make('salary_month')->label('Month')->displayFormat('F Y')->native(false),
                ])->query(function (Builder $query, array $data): Builder {
                    if (blank($data['salary_month'] ?? null)) {
                        return $query;
                    }
                    $month = \Carbon\CarbonImmutable::parse($data['salary_month']);

                    return $query->whereYear('salary_month', $month->year)->whereMonth('salary_month', $month->month);
                }),
            ])
            ->recordActions([
                Action::make('view')->label('View')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->schema([
                        TextInput::make('employee')->disabled(),
                        TextInput::make('month')->disabled(),
                        TextInput::make('attendance')->label('Attendance Summary')->disabled(),
                        TextInput::make('gross_salary')->label('Gross Salary')->prefix('৳')->disabled(),
                        TextInput::make('deductions')->label('Deductions')->prefix('৳')->disabled(),
                        TextInput::make('bonuses')->label('Bonuses')->prefix('৳')->disabled(),
                        TextInput::make('net_payable')->label('Net Payable')->prefix('৳')->disabled(),
                        TextInput::make('status')->disabled(),
                    ])
                    ->fillForm(fn (AccountingSalary $record): array => [
                        'employee' => $record->employee?->name,
                        'month' => $record->salary_month->format('F Y'),
                        'attendance' => "Working: {$record->working_days}, Present: {$record->present_days}, Half day: {$record->half_days}, Absent: {$record->absent_days}, Holiday: {$record->holiday_days}",
                        'gross_salary' => $record->gross_salary,
                        'deductions' => $record->deductions,
                        'bonuses' => $record->bonuses,
                        'net_payable' => $record->net_payable,
                        'status' => str($record->status)->headline()->toString(),
                    ]),
                Action::make('pay')->label('Pay')->icon(Heroicon::OutlinedCreditCard)->color('success')
                    ->visible(fn (AccountingSalary $record): bool => $record->status === 'calculated' && (float) $record->net_payable > 0)
                    ->schema([
                        Select::make('fund_account_id')->label('Pay From Bank Account')
                            ->options(fn (): array => FundAccount::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()->preload()->required(),
                        DatePicker::make('transaction_date')->label('Payment Date')->default(now())->required()->native(false),
                        TextInput::make('amount')->label('Net Payable')->prefix('৳')->disabled()->required(),
                    ])
                    ->fillForm(fn (AccountingSalary $record): array => ['amount' => $record->net_payable])
                    ->requiresConfirmation()
                    ->action(function (AccountingSalary $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            $salary = AccountingSalary::query()->lockForUpdate()->findOrFail($record->id);
                            if ($salary->status !== 'calculated') {
                                throw new \RuntimeException('This salary has already been paid.');
                            }
                            $account = FundAccount::query()->lockForUpdate()->findOrFail($data['fund_account_id']);
                            if ($account->balance < (float) $salary->net_payable) {
                                throw ValidationException::withMessages([
                                    'fund_account_id' => 'The selected bank account does not have enough balance for this salary payment.',
                                ]);
                            }
                            FundTransaction::query()->create([
                                'fund_account_id' => $data['fund_account_id'],
                                'employee_id' => $salary->employee_id,
                                'direction' => 'out',
                                'amount' => $salary->net_payable,
                                'transaction_date' => $data['transaction_date'],
                                'created_by' => auth()->id(),
                                'description' => 'Salary payment for '.$salary->salary_month->format('F Y'),
                            ]);
                            $salary->update(['status' => 'paid', 'paid_by' => auth()->id(), 'paid_at' => now()]);
                            AccountingBonus::query()
                                ->where('employee_id', $salary->employee_id)
                                ->whereDate('applicable_month', $salary->salary_month->toDateString())
                                ->where('status', 'awarded')
                                ->update(['status' => 'paid', 'paid_by' => auth()->id(), 'paid_at' => now()]);
                        });
                        Notification::make()->title('Salary paid successfully')->success()->send();
                    }),
            ])
            ->defaultSort('salary_month', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListSalaries::route('/')];
    }
}
