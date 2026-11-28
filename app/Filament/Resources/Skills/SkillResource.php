<?php

declare(strict_types=1);

namespace App\Filament\Resources\Skills;

use App\Enums\SkillCategory;
use App\Filament\Resources\Skills\Pages\ManageSkills;
use App\Models\Skill;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class SkillResource extends Resource
{
    protected static ?string $model = Skill::class;

    protected static string|UnitEnum|null $navigationGroup = 'Portfolio Content';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('category')
                    ->options(SkillCategory::class)
                    ->required()
                    ->native(false),

                TextInput::make('name')
                    ->required()
                    ->maxLength(150)
                    ->unique(
                        table: Skill::class,
                        column: 'name',
                        ignoreRecord: true,
                        modifyRuleUsing: static function (Unique $rule, Get $get): Unique {
                            $category = $get('category');

                            return $rule->where(
                                'category',
                                $category instanceof SkillCategory ? $category->value : $category
                            );
                        },
                    ),

                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0)
                    ->required()
                    ->minValue(0),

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
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category')
                    ->badge(),

                TextColumn::make('sort_order')
                    ->label('Order')
                    ->numeric()
                    ->sortable(),

                ToggleColumn::make('is_visible')
                    ->label('Visible'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->options(SkillCategory::class),

                TernaryFilter::make('is_visible')
                    ->label('Visibility'),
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
            'index' => ManageSkills::route('/'),
        ];
    }
}
