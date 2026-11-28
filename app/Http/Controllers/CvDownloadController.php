<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ActiveCvResolver;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CvDownloadController extends Controller
{
    public function __invoke(ActiveCvResolver $resolver): BinaryFileResponse
    {
        $activeCv = $resolver->resolve();
        $filename = (string) config('portfolio.cv.download_filename', 'Zamzam_Mohammed_CV.pdf');

        return response()->download($activeCv->absolutePath, $filename, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-cache, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
