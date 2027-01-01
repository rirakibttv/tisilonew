<?php

namespace App\Filament\Resources\Bonuses;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\Bonuses\Pages\CreateBonus;
use App\Filament\Resources\Bonuses\Pages\EditBonus;
use App\Filament\Resources\Bonuses\Pages\ListBonuses;
use App\Models\AccountingBonus;
use App\Models\AccountingSalary;
use App\Models\FundAccount;
use App\Models\FundTransaction;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class BonusResource extends Resource
{
    protected static ?string $model = AccountingBonus::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;
    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::CrmHr;
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Bonuses';
    protected static ?string $modelLabel = 'Bonus';
    protected static ?string $pluralModelLabel = 'Bonuses';
    protected static ?string $slug = 'bonuses';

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
        return static::canViewAny() && $record->status === 'awarded';
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny() && $record->status === 'awarded';
    }

    public static function prepareCreateData(array $data): array
    {
        if (filled($data['applicable_month'] ?? null) && AccountingSalary::query()
            ->where('employee_id', $data['employee_id'])
            ->whereDate('salary_month', \Carbon\CarbonImmutable::parse($data['applicable_month'])->startOfMonth()->toDateString())
            ->where('status', 'paid')->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'applicable_month' => 'Salary for this month has already been paid. Please record this as a separate, non-salary bonus.',
            ]);
        }

        $data['applicable_month'] = filled($data['applicable_month'] ?? null)
            ? \Carbon\CarbonImmutable::parse($data['applicable_month'])->startOfMonth()->toDateString()
            : null;
        $data['status'] = 'awarded';
        $data['created_by'] = auth()->id();

        return $data;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Award Bonus')
                ->description('Add an incentive or festival bonus for an employee.')
                ->columns(2)
                ->schema([
                    Select::make('employee_id')->label('Select Employee')
                        ->options(fn (): array => \App\Models\AccountingEmployee::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()->preload()->required()->columnSpanFull(),
                    TextInput::make('bonus_type')->label('Bonus Type')->placeholder('e.g. Eid Bonus, Performance')->required()->maxLength(120),
                    TextInput::make('amount')->label('Amount')->numeric()->minValue(0.01)->required()->prefix('৳'),
                    DatePicker::make('applicable_month')->label('Applicable Month (Optional)')
                        ->displayFormat('F Y')->native(false)
                        ->helperText('Leave blank if this bonus is not linked to a specific salary month.')
                        ->columnSpanFull(),
                    Textarea::make('reason')->label('Reason / Description')->placeholder('Why is this bonus being given?')->rows(3)->maxLength(3000)->columnSpanFull(),
                    Textarea::make('private_notes')->label('Private Notes')->placeholder('Internal remarks...')->rows(3)->maxLength(3000)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.name')->label('Employee Details')->searchable()->sortable()
                    ->description(fn (AccountingBonus $record): ?string => $record->employee?->designation),
                TextColumn::make('bonus_type')->label('Bonus Type')->searchable()->sortable(),
                TextColumn::make('amount')->money('BDT')->sortable(),
                TextColumn::make('applicable_month')->label('Month')->date('M Y')->placeholder('Not linked')->sortable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state): string => str($state)->headline()->toString())
                    ->color(fn (string $state): string => $state === 'paid' ? 'success' : 'warning'),
                TextColumn::make('reason')->limit(50)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('employee_id')->label('Employee')->relationship('employee', 'name')->searchable()->preload(),
                SelectFilter::make('status')->options(['awarded' => 'Awarded', 'paid' => 'Paid']),
                Filter::make('bonus_type')->schema([
                    TextInput::make('value')->label('Bonus Type')->placeholder('e.g. Eid Bonus'),
                ])->query(fn (Builder $query, array $data): Builder => $query->when(
                    filled($data['value'] ?? null),
                    fn (Builder $q) => $q->where('bonus_type', 'like', '%'.$data['value'].'%'),
                )),
            ])
            ->recordActions([
                Action::make('pay')->label('Pay Bonus')->icon(Heroicon::OutlinedCreditCard)->color('success')
                    ->visible(fn (AccountingBonus $record): bool => $record->status === 'awarded' && blank($record->applicable_month))
                    ->schema([
                        Select::make('fund_account_id')->label('Pay From Bank Account')
                            ->options(fn (): array => FundAccount::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()->preload()->required(),
                        DatePicker::make('transaction_date')->label('Payment Date')->default(now())->required()->native(false),
                    ])
                    ->requiresConfirmation()
                    ->action(function (AccountingBonus $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            $bonus = AccountingBonus::query()->lockForUpdate()->findOrFail($record->id);
                            if ($bonus->status !== 'awarded' || filled($bonus->applicable_month)) {
                                throw new \RuntimeException('This bonus is no longer available for separate payment.');
                            }
                            $account = FundAccount::query()->lockForUpdate()->findOrFail($data['fund_account_id']);
                            if ($account->balance < (float) $bonus->amount) {
                                throw ValidationException::withMessages(['fund_account_id' => 'The selected bank account does not have enough balance.']);
                            }
                            FundTransaction::query()->create([
                                'fund_account_id' => $account->id,
                                'employee_id' => $bonus->employee_id,
                                'direction' => 'out',
                                'amount' => $bonus->amount,
                                'transaction_date' => $data['transaction_date'],
                                'created_by' => auth()->id(),
                                'description' => 'Bonus payment: '.$bonus->bonus_type,
                            ]);
                            $bonus->update(['status' => 'paid', 'paid_by' => auth()->id(), 'paid_at' => now()]);
                        });
                        Notification::make()->title('Bonus paid successfully')->success()->send();
                    }),
                EditAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBonuses::route('/'),
            'create' => CreateBonus::route('/create'),
            'edit' => EditBonus::route('/{record}/edit'),
        ];
    }
}
