<?php

namespace App\Filament\Seller\Resources\ProductSubmissions;

use App\Filament\Resources\Products\RelationManagers\VariationsRelationManager;
use App\Filament\Resources\Products\Schemas\ProfessionalProductForm;
use App\Filament\Seller\Resources\ProductSubmissions\Pages\CreateProductSubmission;
use App\Filament\Seller\Resources\ProductSubmissions\Pages\EditProductSubmission;
use App\Filament\Seller\Resources\ProductSubmissions\Pages\ListProductSubmissions;
use App\Models\Product;
use App\Support\SellerAccess;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductSubmissionResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentPlus;

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?string $navigationLabel = 'Product Submissions';

    protected static ?string $modelLabel = 'Product Submission';

    protected static ?string $pluralModelLabel = 'Product Submissions';

    protected static ?string $slug = 'product-submissions';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return ProfessionalProductForm::configure($schema, sellerSubmission: true);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Product')->searchable()->sortable(),
            TextColumn::make('product_type')->label('Type')->badge()->formatStateUsing(fn (string $state): string => ucfirst($state)),
            TextColumn::make('brand.name')->label('Brand')->placeholder('Set during review'),
            TextColumn::make('category.name')->label('Category')->placeholder('Set during review'),
            TextColumn::make('status')->label('Approval Status')->badge()->color(fn (string $state): string => match ($state) {
                'published' => 'success',
                'pending' => 'warning',
                default => 'gray',
            })->formatStateUsing(fn (string $state): string => match ($state) {
                'published' => 'Approved',
                'pending' => 'Pending Review',
                default => ucfirst($state),
            }),
            TextColumn::make('updated_at')->label('Updated')->since()->sortable(),
        ])->recordActions([
            EditAction::make()->visible(fn (Product $record): bool => static::canEdit($record)),
        ])->defaultSort('updated_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [VariationsRelationManager::class];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('submitted_by_vendor_id', SellerAccess::currentVendor()?->getKey() ?? 0);
    }

    public static function canViewAny(): bool
    {
        return SellerAccess::can(SellerAccess::PRODUCTS_VIEW);
    }

    public static function canCreate(): bool
    {
        return SellerAccess::can(SellerAccess::PRODUCTS_MANAGE);
    }

    public static function canEdit(Model $record): bool
    {
        return SellerAccess::can(SellerAccess::PRODUCTS_MANAGE)
            && (int) $record->submitted_by_vendor_id === (int) SellerAccess::currentVendor()?->getKey();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record)
            && ! $record->vendorListings()->exists()
            && ! $record->orderItems()->exists();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProductSubmissions::route('/'),
            'create' => CreateProductSubmission::route('/create'),
            'edit' => EditProductSubmission::route('/{record}/edit'),
        ];
    }
}
