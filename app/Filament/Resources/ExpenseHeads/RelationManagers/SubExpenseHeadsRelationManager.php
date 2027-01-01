<?php

namespace App\Filament\Resources\ExpenseHeads\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SubExpenseHeadsRelationManager extends RelationManager
{
    protected static string $relationship = 'children';

    protected static ?string $title = 'Sub Expense Heads';

    protected static ?string $modelLabel = 'Sub Expense Head';

    protected static ?string $pluralModelLabel = 'Sub Expense Heads';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Sub Expense Head Details')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(160)->placeholder('e.g. Electricity'),
                Toggle::make('is_active')->label('Active')->default(true),
                TextInput::make('sort_order')->label('Display Order')->numeric()->default(0)->minValue(0),
            ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->label('Sub Expense Head')->searchable()->sortable(),
                TextColumn::make('expenses_count')->counts('expenses')->label('Expenses')->sortable(),
                TextColumn::make('sort_order')->label('Display Order')->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean()->sortable(),
            ])
            ->headerActions([
                CreateAction::make()->label('Add Sub Expense Head'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->visible(fn ($record): bool => ! $record->expenses()->exists()),
            ])
            ->defaultSort('sort_order');
    }
}
