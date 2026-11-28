<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestContactMessages extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest Contact Messages')
            ->query(ContactMessage::query()->latestFirst()->limit(5))
            ->paginated(false)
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
                    ->weight(static fn (ContactMessage $record): string => $record->isRead() ? 'normal' : 'bold'),

                TextColumn::make('subject')
                    ->placeholder('(no subject)')
                    ->limit(50),

                TextColumn::make('created_at')
                    ->label('Received')
                    ->since(),
            ])
            ->headerActions([
                Action::make('viewAll')
                    ->label('Open Inbox')
                    ->url(ContactMessageResource::getUrl())
                    ->icon('heroicon-o-inbox'),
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
                        TextEntry::make('email'),
                        TextEntry::make('subject')
                            ->placeholder('(no subject)'),
                        TextEntry::make('message')
                            ->columnSpanFull(),
                        TextEntry::make('created_at')
                            ->label('Received')
                            ->dateTime('d M Y, H:i'),
                    ]),
            ])
            ->emptyStateHeading('No messages yet')
            ->emptyStateDescription('Enquiries submitted via your portfolio contact form will appear here.');
    }
}
