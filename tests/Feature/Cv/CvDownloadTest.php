<?php

declare(strict_types=1);

namespace Tests\Feature\Cv;

use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CvDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_cv_download_serves_bundled_pdf_by_default(): void
    {
        $this->seed();

        $response = $this->get('/cv/download');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString(
            'Zamzam_Mohammed_CV.pdf',
            (string) $response->headers->get('Content-Disposition')
        );
        $this->assertSame(50167, filesize($response->getFile()->getPathname()));
    }

    public function test_cv_download_serves_uploaded_cv_when_present(): void
    {
        $this->seed();
        Storage::fake('local');

        $fakePdf = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";
        Storage::disk('local')->put('cv/custom-cv.pdf', $fakePdf);

        Profile::current()->update([
            'cv_path' => 'cv/custom-cv.pdf',
            'cv_original_name' => 'Custom_CV.pdf',
            'cv_uploaded_at' => now(),
        ]);

        $response = $this->get('/cv/download');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame($fakePdf, file_get_contents($response->getFile()->getPathname()));
    }

    public function test_cv_download_falls_back_to_bundled_pdf_if_uploaded_file_is_missing(): void
    {
        $this->seed();
        Storage::fake('local');

        Profile::current()->update([
            'cv_path' => 'cv/missing-after-restart.pdf',
            'cv_original_name' => 'Missing.pdf',
            'cv_uploaded_at' => now(),
        ]);

        $response = $this->get('/cv/download');

        $response->assertOk();
        $this->assertSame(50167, filesize($response->getFile()->getPathname()));
    }

    public function test_legacy_cv_route_redirects_permanently_to_cv_download(): void
    {
        $response = $this->get('/cv');

        $response->assertStatus(301);
        $response->assertRedirect('/cv/download');
    }
}
