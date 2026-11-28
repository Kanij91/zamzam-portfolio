<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Profile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageProfile extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Portfolio Content';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';

    protected static ?string $navigationLabel = 'Profile & CV Settings';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Profile & CV Settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(Profile::current()->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->model(Profile::current())
            ->components([
                Section::make('Identity & Hero')
                    ->columns(2)
                    ->schema([
                        TextInput::make('full_name')
                            ->label('Full name')
                            ->required()
                            ->maxLength(100),

                        TextInput::make('headline')
                            ->label('Professional title')
                            ->required()
                            ->maxLength(150),

                        TextInput::make('hero_tagline')
                            ->label('Hero sub-headline')
                            ->required()
                            ->maxLength(200)
                            ->columnSpanFull(),

                        Textarea::make('hero_lead')
                            ->label('Hero lead paragraph')
                            ->rows(3)
                            ->required()
                            ->maxLength(600)
                            ->columnSpanFull(),
                    ]),

                Section::make('Professional Profile')
                    ->schema([
                        Textarea::make('about_summary')
                            ->label('About summary')
                            ->rows(8)
                            ->required()
                            ->maxLength(3000)
                            ->helperText('Separate paragraphs with a blank line.'),
                    ]),

                Section::make('Contact Details (Public)')
                    ->columns(3)
                    ->schema([
                        TextInput::make('location')
                            ->required()
                            ->maxLength(100),

                        TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255),

                        TextInput::make('phone')
                            ->tel()
                            ->required()
                            ->maxLength(30)
                            ->regex('/^(\+254\s?|0)\d{3}\s?\d{3}\s?\d{3}$/'),
                    ]),

                Section::make('Interests')
                    ->schema([
                        TagsInput::make('interests')
                            ->reorderable()
                            ->nestedRecursiveRules(['string', 'max:80'])
                            ->helperText('Press Enter after each interest.'),
                    ]),

                Section::make('Profile Photo')
                    ->schema([
                        FileUpload::make('avatar_path')
                            ->label('Profile photo')
                            ->image()
                            ->disk('public')
                            ->directory('avatars')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(2048)
                            ->helperText('Leave empty to show the ZM monogram fallback on the public site.'),
                    ]),

                Section::make('Curriculum Vitae (CV)')
                    ->schema([
                        TextEntry::make('active_cv_status')
                            ->label('Active CV')
                            ->state(static function (): string {
                                $profile = Profile::current();

                                if ($profile->hasUploadedCv()) {
                                    $name = $profile->cv_original_name ?: basename((string) $profile->cv_path);
                                    $date = $profile->cv_uploaded_at?->format('d M Y, H:i') ?? 'Uploaded';

                                    return "Uploaded — {$name} ({$date})";
                                }

                                return 'Bundled default (Zamzam_Mohammed_CV.pdf)';
                            }),

                        FileUpload::make('cv_path')
                            ->label('Upload replacement CV (PDF)')
                            ->disk('local')
                            ->directory('cv')
                            ->visibility('private')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(5120)
                            ->storeFileNamesIn('cv_original_name')
                            ->helperText('PDF only, up to 5 MB. Replaces the active download immediately.'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Save changes')
                                ->submit('save'),
                        ]),
                    ]),
            ]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_cv')
                ->label('Download Active CV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->url(route('cv.download'))
                ->openUrlInNewTab(),

            Action::make('revert_cv')
                ->label('Revert to Bundled CV')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Revert to bundled CV?')
                ->modalDescription('This removes the uploaded CV file and restores the bundled default PDF.')
                ->visible(static fn (): bool => filled(Profile::current()->cv_path))
                ->action(function (): void {
                    $profile = Profile::current();

                    if (is_string($profile->cv_path) && $profile->cv_path !== '') {
                        Storage::disk('local')->delete($profile->cv_path);
                    }

                    $profile->update([
                        'cv_path' => null,
                        'cv_original_name' => null,
                        'cv_uploaded_at' => null,
                    ]);

                    $this->form->fill($profile->fresh()->attributesToArray());

                    Notification::make()
                        ->title('Reverted to bundled CV.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $profile = Profile::current();

        $previousAvatar = $profile->avatar_path;
        $previousCv = $profile->cv_path;

        $newAvatar = filled($state['avatar_path'] ?? null) ? (string) $state['avatar_path'] : null;
        $newCv = filled($state['cv_path'] ?? null) ? (string) $state['cv_path'] : null;

        if (is_string($previousAvatar) && $previousAvatar !== '' && $previousAvatar !== $newAvatar) {
            Storage::disk('public')->delete($previousAvatar);
        }

        if (is_string($previousCv) && $previousCv !== '' && $previousCv !== $newCv) {
            Storage::disk('local')->delete($previousCv);
        }

        $cvUploadedAt = $profile->cv_uploaded_at;
        $cvOriginalName = $state['cv_original_name'] ?? $profile->cv_original_name;

        if ($newCv === null) {
            $cvUploadedAt = null;
            $cvOriginalName = null;
        } elseif ($newCv !== $previousCv) {
            $cvUploadedAt = now();
        }

        $profile->update([
            'full_name' => $state['full_name'],
            'headline' => $state['headline'],
            'hero_tagline' => $state['hero_tagline'],
            'hero_lead' => $state['hero_lead'],
            'about_summary' => $state['about_summary'],
            'location' => $state['location'],
            'email' => $state['email'],
            'phone' => $state['phone'],
            'interests' => array_values($state['interests'] ?? []),
            'avatar_path' => $newAvatar,
            'cv_path' => $newCv,
            'cv_original_name' => $cvOriginalName,
            'cv_uploaded_at' => $cvUploadedAt,
        ]);

        $this->form->fill($profile->fresh()->attributesToArray());

        Notification::make()
            ->title('Profile updated.')
            ->success()
            ->send();
    }
}
