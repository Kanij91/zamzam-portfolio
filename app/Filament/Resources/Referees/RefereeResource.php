<?php

declare(strict_types=1);

namespace App\Filament\Resources\Referees;

use App\Filament\Resources\Referees\Pages\ManageReferees;
use App\Models\Referee;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class RefereeResource extends Resource
{
    protected static ?string $model = Referee::class;

    protected static string|UnitEnum|null $navigationGroup = 'Portfolio Content';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Public Details')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(100),

                        TextInput::make('position')
                            ->label('Title / Organisation')
                            ->required()
                            ->maxLength(150),

                        TextInput::make('sort_order')
                            ->numeric()
                            ->default(0)
                            ->required()
                            ->minValue(0),

                        Toggle::make('is_public')
                            ->label('Show on public site')
                            ->default(true)
                            ->helperText('Only the name and title/organisation are ever shown publicly.'),
                    ]),

                Section::make('Private Contact (Admin Only)')
                    ->schema([
                        TextInput::make('private_email')
                            ->label('Private email')
                            ->email()
                            ->nullable()
                            ->maxLength(255)
                            ->helperText('Stored for admin reference only — never rendered on the public site. Referee phone numbers are intentionally omitted in v1.0.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('position')
                    ->label('Title / Organisation')
                    ->searchable(),

                ToggleColumn::make('is_public')
                    ->label('Public'),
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
            'index' => ManageReferees::route('/'),
        ];
    }
}
