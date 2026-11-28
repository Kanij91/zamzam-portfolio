<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|UnitEnum|null $navigationGroup = 'Inbox';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static ?int $navigationSort = 1;

    protected static string|Htmlable|null $navigationBadgeTooltip = 'Unread messages';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $unread = ContactMessage::query()->unread()->count();

        return $unread > 0 ? (string) $unread : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->description('Messages are automatically deleted after 12 months (KDPA retention policy).')
            ->columns([
                IconColumn::make('read_at')
                    ->label('Status')
                    ->boolean()
                    ->state(static fn (ContactMessage $record): bool => $record->isRead())
                    ->trueIcon('heroicon-o-envelope-open')
                    ->falseIcon('heroicon-s-envelope')
                    ->trueColor('gray')
                    ->falseColor('warning'),

                TextColumn::make('name')
                    ->searchable()
                    ->weight(static fn (ContactMessage $record): string => $record->isRead() ? 'normal' : 'bold'),

                TextColumn::make('email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('subject')
                    ->searchable()
                    ->limit(50)
                    ->placeholder('(no subject)'),

                TextColumn::make('created_at')
                    ->label('Received')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('read_at')
                    ->label('Read status')
                    ->nullable()
                    ->trueLabel('Read')
                    ->falseLabel('Unread'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->slideOver()
                    ->modalHeading(static fn (ContactMessage $record): string => $record->subject ?: 'Contact Enquiry')
                    ->mutateRecordDataUsing(static function (array $data, ContactMessage $record): array {
                        $record->markAsRead();

                        return $data;
                    })
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('email')
                            ->url(static fn (ContactMessage $record): string => 'mailto:'.$record->email),
                        TextEntry::make('subject')
                            ->placeholder('(no subject)'),
                        TextEntry::make('created_at')
                            ->label('Received')
                            ->dateTime('d M Y, H:i'),
                        TextEntry::make('message')
                            ->columnSpanFull(),
                    ]),

                Action::make('markRead')
                    ->label('Mark read')
                    ->icon('heroicon-o-envelope-open')
                    ->visible(static fn (ContactMessage $record): bool => ! $record->isRead())
                    ->action(static fn (ContactMessage $record) => $record->markAsRead()),

                Action::make('markUnread')
                    ->label('Mark unread')
                    ->icon('heroicon-o-envelope')
                    ->visible(static fn (ContactMessage $record): bool => $record->isRead())
                    ->action(static fn (ContactMessage $record) => $record->markAsUnread()),

                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markSelectedRead')
                        ->label('Mark as read')
                        ->icon('heroicon-o-envelope-open')
                        ->action(static fn (Collection $records) => $records->each->markAsRead()),

                    BulkAction::make('markSelectedUnread')
                        ->label('Mark as unread')
                        ->icon('heroicon-o-envelope')
                        ->action(static fn (Collection $records) => $records->each->markAsUnread()),

                    DeleteBulkAction::make()
                        ->modalHeading('Delete selected messages permanently?'),
                ]),
            ])
            ->emptyStateHeading('No messages yet')
            ->emptyStateDescription('Messages from the contact form on your portfolio appear here.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContactMessages::route('/'),
        ];
    }
}
