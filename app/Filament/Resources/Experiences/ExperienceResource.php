<?php

declare(strict_types=1);

namespace App\Filament\Resources\Experiences;

use App\Filament\Resources\Experiences\Pages\CreateExperience;
use App\Filament\Resources\Experiences\Pages\EditExperience;
use App\Filament\Resources\Experiences\Pages\ListExperiences;
use App\Models\Experience;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class ExperienceResource extends Resource
{
    protected static ?string $model = Experience::class;

    protected static string|UnitEnum|null $navigationGroup = 'Portfolio Content';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Role / Title')
                    ->required()
                    ->maxLength(150),

                TextInput::make('organisation')
                    ->nullable()
                    ->maxLength(150),

                TextInput::make('period_label')
                    ->label('Period')
                    ->nullable()
                    ->maxLength(60)
                    ->placeholder('e.g. Jan 2025 – Apr 2025'),

                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0)
                    ->required()
                    ->minValue(0),

                Repeater::make('duties')
                    ->simple(
                        TextInput::make('duty')
                            ->required()
                            ->maxLength(200)
                    )
                    ->reorderable()
                    ->minItems(1)
                    ->maxItems(15)
                    ->required()
                    ->addActionLabel('Add duty')
                    ->columnSpanFull(),

                Toggle::make('is_visible')
                    ->label('Visible on public site')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('organisation')
                    ->placeholder('—'),

                TextColumn::make('period_label')
                    ->label('Period')
                    ->placeholder('—'),

                TextColumn::make('duties_count')
                    ->label('Duties')
                    ->state(static fn (Experience $record): int => is_array($record->duties) ? count($record->duties) : 0)
                    ->badge(),

                ToggleColumn::make('is_visible')
                    ->label('Visible'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListExperiences::route('/'),
            'create' => CreateExperience::route('/create'),
            'edit' => EditExperience::route('/{record}/edit'),
        ];
    }
}
