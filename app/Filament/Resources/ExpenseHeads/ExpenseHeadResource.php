<?php

namespace App\Filament\Resources\ExpenseHeads;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\ExpenseHeads\Pages\CreateExpenseHead;
use App\Filament\Resources\ExpenseHeads\Pages\EditExpenseHead;
use App\Filament\Resources\ExpenseHeads\Pages\ListExpenseHeads;
use App\Models\AccountingExpenseCategory;
use BackedEnum;
use Filament\Actions\EditAction;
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
use UnitEnum;

class ExpenseHeadResource extends Resource
{
    protected static ?string $model = AccountingExpenseCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Accounts;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'Expense Head';

    protected static ?string $pluralModelLabel = 'Expense Heads';

    protected static ?string $recordTitleAttribute = 'name';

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
        return static::canViewAny()
            && ! $record->expenses()->exists()
            && ! $record->children()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Expense Head Details')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(160)->placeholder('e.g. Office supplies'),
                Select::make('parent_id')
                    ->label('Main Expense Head')
                    ->placeholder('No parent — this is a main expense head')
                    ->options(fn (?AccountingExpenseCategory $record): array => AccountingExpenseCategory::query()
                        ->whereNull('parent_id')
                        ->when($record?->exists, fn ($query) => $query->where('id', '!=', $record->getKey()))
                        ->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload()
                    ->disabled(fn (?AccountingExpenseCategory $record): bool => $record?->children()->exists() ?? false),
                Toggle::make('is_active')->label('Active')->default(true),
                TextInput::make('sort_order')->label('Display Order')->numeric()->default(0)->minValue(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Expense Head')->searchable()->sortable(),
            TextColumn::make('parent.name')->label('Main Head')->placeholder('Main category')->searchable()->sortable(),
            TextColumn::make('children_count')->counts('children')->label('Sub Heads')->sortable(),
            TextColumn::make('expenses_count')->counts('expenses')->label('Expenses')->sortable(),
            IconColumn::make('is_active')->label('Active')->boolean(),
        ])->filters([
            TernaryFilter::make('is_active')->label('Status'),
        ])->recordActions([
            EditAction::make(),
        ])->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExpenseHeads::route('/'),
            'create' => CreateExpenseHead::route('/create'),
            'edit' => EditExpenseHead::route('/{record}/edit'),
        ];
    }
}
