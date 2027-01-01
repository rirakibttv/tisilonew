<?php

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Models\NewsletterSubscriber;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;
    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Marketing;
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Newsletter Subscribers';
    protected static ?string $modelLabel = 'Subscriber';
    protected static ?string $pluralModelLabel = 'Newsletter Subscribers';
    protected static ?string $slug = 'newsletter-subscribers';

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasPermission('marketing.manage') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id')->label('#')->sortable(),
            TextColumn::make('email')->searchable()->copyable()->sortable(),
            TextColumn::make('subscribed_at')->label('Subscribed At')->dateTime('d M Y, h:i A')->sortable(),
        ])->recordActions([DeleteAction::make()])->defaultSort('subscribed_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListNewsletterSubscribers::route('/')];
    }
}
