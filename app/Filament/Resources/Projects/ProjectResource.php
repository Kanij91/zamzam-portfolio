<?php

declare(strict_types=1);

namespace App\Filament\Resources\Projects;

use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\Project;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static string|UnitEnum|null $navigationGroup = 'Portfolio Content';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?int $navigationSort = 5;

    public static function getNavigationBadge(): ?string
    {
        $count = Project::query()->published()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'gray';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(150),

                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0)
                    ->required()
                    ->minValue(0),

                Textarea::make('description')
                    ->required()
                    ->rows(3)
                    ->maxLength(500)
                    ->columnSpanFull(),

                TagsInput::make('tags')
                    ->reorderable()
                    ->nestedRecursiveRules(['string', 'max:30'])
                    ->helperText('Up to 8 technology or skill tags.')
                    ->columnSpanFull(),

                TextInput::make('url')
                    ->label('External URL')
                    ->url()
                    ->rules(['nullable', 'url:http,https'])
                    ->nullable()
                    ->maxLength(2048)
                    ->placeholder('https://example.com'),

                FileUpload::make('image_path')
                    ->label('Project image')
                    ->image()
                    ->disk('public')
                    ->directory('projects')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(2048)
                    ->helperText('Optional 16:9 image. Leave empty to show the ZM monogram.'),

                Toggle::make('is_published')
                    ->label('Published')
                    ->default(false)
                    ->helperText('The Projects section appears on the public site only when at least one project is published.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Image')
                    ->disk('public')
                    ->defaultImageUrl(asset('favicon.svg')),

                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tags')
                    ->badge(),

                ToggleColumn::make('is_published')
                    ->label('Published'),

                TextColumn::make('updated_at')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_published')
                    ->label('Published status'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->after(static function (Project $record): void {
                        if (is_string($record->image_path) && $record->image_path !== '') {
                            Storage::disk('public')->delete($record->image_path);
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')
                        ->label('Publish selected')
                        ->icon('heroicon-o-eye')
                        ->action(static fn (Collection $records) => $records->each->update(['is_published' => true])),

                    BulkAction::make('unpublish')
                        ->label('Unpublish selected')
                        ->icon('heroicon-o-eye-slash')
                        ->action(static fn (Collection $records) => $records->each->update(['is_published' => false])),

                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No projects yet')
            ->emptyStateDescription('Add your first project; it stays hidden on the public site until published.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjects::route('/'),
            'create' => CreateProject::route('/create'),
            'edit' => EditProject::route('/{record}/edit'),
        ];
    }
}
