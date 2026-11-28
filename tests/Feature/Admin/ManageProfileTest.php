<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Filament\Pages\ManageProfile;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ManageProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_profile_upload_cv_and_revert_to_bundled_cv(): void
    {
        $this->seed();
        Storage::fake('local');
        Storage::fake('public');

        $admin = User::query()->where('email', strtolower((string) config('portfolio.admin.email')))->firstOrFail();

        $pdfContent = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";
        $uploadedCv = UploadedFile::fake()->createWithContent('Zamzam_Updated_CV.pdf', $pdfContent);

        Livewire::actingAs($admin)
            ->test(ManageProfile::class)
            ->fillForm([
                'hero_tagline' => 'Reliable ICT support across Mombasa and coastal Kenya.',
                'location' => 'Mombasa, KE',
                'cv_path' => $uploadedCv,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $profile = Profile::current();
        $this->assertSame('Reliable ICT support across Mombasa and coastal Kenya.', $profile->hero_tagline);
        $this->assertSame('Mombasa, KE', $profile->location);
        $this->assertNotNull($profile->cv_path);
        $this->assertNotNull($profile->cv_uploaded_at);
        Storage::disk('local')->assertExists((string) $profile->cv_path);

        $this->get('/')
            ->assertOk()
            ->assertSee('Reliable ICT support across Mombasa and coastal Kenya.');

        $downloadResponse = $this->get('/cv/download');
        $downloadResponse->assertOk();
        $this->assertSame($pdfContent, file_get_contents($downloadResponse->getFile()->getPathname()));

        $storedCvPath = (string) $profile->cv_path;

        Livewire::actingAs($admin)
            ->test(ManageProfile::class)
            ->callAction('revert_cv')
            ->assertHasNoActionErrors();

        $profile->refresh();
        $this->assertNull($profile->cv_path);
        $this->assertNull($profile->cv_uploaded_at);
        Storage::disk('local')->assertMissing($storedCvPath);

        $revertedResponse = $this->get('/cv/download');
        $revertedResponse->assertOk();
        $this->assertSame(50167, filesize($revertedResponse->getFile()->getPathname()));
    }
}
