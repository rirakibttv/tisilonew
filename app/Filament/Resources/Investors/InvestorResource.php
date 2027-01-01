<?php

namespace App\Filament\Resources\Investors;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\Investors\Pages\CreateInvestor;
use App\Filament\Resources\Investors\Pages\EditInvestor;
use App\Filament\Resources\Investors\Pages\ListInvestors;
use App\Models\AccountingInvestor;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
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
use UnitEnum;

class InvestorResource extends Resource
{
    protected static ?string $model = AccountingInvestor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Accounts;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = 'Investors';

    protected static ?string $modelLabel = 'Investor';

    protected static ?string $pluralModelLabel = 'Investors';

    protected static ?string $slug = 'investors';

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('accounts.manage') ?? false;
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
        return static::canViewAny() && ! $record->fundTransactions()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Investor Details')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('contact_person')->label('Contact Person')->maxLength(255),
                TextInput::make('phone')->tel()->maxLength(32),
                TextInput::make('email')->email()->maxLength(255),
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
            TextColumn::make('contact_person')->label('Contact')->searchable(),
            TextColumn::make('phone')->searchable()->copyable(),
            TextColumn::make('fund_transactions_sum_amount')->label('Funds Received')->state(fn (AccountingInvestor $record): float => $record->total_invested)->money('BDT'),
            IconColumn::make('is_active')->label('Active')->boolean(),
        ])->filters([TernaryFilter::make('is_active')->label('Status')])
            ->recordActions([EditAction::make()])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvestors::route('/'),
            'create' => CreateInvestor::route('/create'),
            'edit' => EditInvestor::route('/{record}/edit'),
        ];
    }
}
