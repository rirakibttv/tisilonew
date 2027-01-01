<?php

namespace App\Filament\Resources\Employees\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UploadedProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'uploadedProducts';

    protected static ?string $title = 'Uploaded Products';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Product')->searchable()->sortable(),
            TextColumn::make('product_type')->label('Type')->badge()->formatStateUsing(fn (string $state): string => ucfirst($state)),
            TextColumn::make('status')->badge()->sortable(),
            TextColumn::make('created_at')->label('Uploaded')->dateTime('d M Y, h:i A')->sortable(),
        ])->defaultSort('created_at', 'desc');
    }
}
