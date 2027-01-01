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
            TextColumn::make('channel')->label('Type')->badge()
                ->formatStateUsing(fn (string $state): string => $state === 'sms' ? 'SMS' : 'Contact')
                ->color(fn (string $state): string => $state === 'sms' ? 'info' : 'gray'),
            TextColumn::make('full_name')->label('Full Name')->searchable()->sortable(),
            TextColumn::make('mobile')->label('Mobile')->searchable()->copyable()->placeholder('—'),
            TextColumn::make('email')->searchable()->copyable()->placeholder('—'),
            TextColumn::make('subject')->searchable()->limit(70),
            TextColumn::make('message')->limit(80)->wrap(),
            TextColumn::make('created_at')->label('Date')->dateTime('d M Y, h:i A')->sortable(),
            TextColumn::make('delivery_status')->label('Status')->badge()
                ->state(fn (ContactMessage $record): string => $record->channel === 'sms'
                    ? ucfirst((string) $record->delivery_status)
                    : ($record->read_at ? 'Read' : 'Unread'))
                ->color(fn (ContactMessage $record): string => match ($record->channel === 'sms'
                    ? $record->delivery_status
                    : ($record->read_at ? 'read' : 'unread')) {
                    'sent', 'read' => 'success',
                    'queued', 'retrying', 'unread' => 'warning',
                    'skipped' => 'gray',
                    default => 'danger',
                }),
        ])->filters([TernaryFilter::make('read_at')->label('Read Status')->nullable()])
            ->recordActions([
                Action::make('mark_read')->label('Mark Read')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (ContactMessage $record): bool => $record->channel !== 'sms' && blank($record->read_at))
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
