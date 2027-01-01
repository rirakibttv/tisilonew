<?php

namespace App\Filament\Resources\ContactMessages;

use App\Enums\AdminNavigationGroup;
use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;
    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Marketing;
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Messages';
    protected static ?string $modelLabel = 'Message';
    protected static ?string $pluralModelLabel = 'Messages';
    protected static ?string $slug = 'contact-messages';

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
            TextColumn::make('full_name')->label('Full Name')->searchable()->sortable(),
            TextColumn::make('mobile')->label('Mobile')->searchable()->copyable()->placeholder('—'),
            TextColumn::make('email')->searchable()->copyable()->placeholder('—'),
            TextColumn::make('subject')->searchable()->limit(70),
            TextColumn::make('message')->limit(80)->wrap(),
            TextColumn::make('created_at')->label('Received')->dateTime('d M Y, h:i A')->sortable(),
            TextColumn::make('read_at')->label('Status')->badge()
                ->formatStateUsing(fn ($state): string => $state ? 'Read' : 'Unread')
                ->color(fn ($state): string => $state ? 'gray' : 'warning'),
        ])->filters([TernaryFilter::make('read_at')->label('Read Status')->nullable()])
            ->recordActions([
                Action::make('mark_read')->label('Mark Read')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (ContactMessage $record): bool => blank($record->read_at))
                    ->action(function (ContactMessage $record): void {
                        $record->update(['read_at' => now()]);
                        Notification::make()->title('Message marked as read')->success()->send();
                    }),
                DeleteAction::make(),
            ])->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ListContactMessages::route('/')];
    }
}
