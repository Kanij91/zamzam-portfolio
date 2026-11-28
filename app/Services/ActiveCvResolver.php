<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Profile;
use App\Services\Data\ActiveCv;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

final class ActiveCvResolver
{
    public function resolve(?Profile $profile = null): ActiveCv
    {
        $profile ??= Profile::query()->orderBy('id')->first();

        if ($profile !== null && $profile->hasUploadedCv()) {
            return new ActiveCv(
                absolutePath: Storage::disk('local')->path((string) $profile->cv_path),
                isUploaded: true,
                uploadedAt: $profile->cv_uploaded_at,
            );
        }

        $defaultPath = (string) config('portfolio.cv.default_path');

        if (! is_file($defaultPath)) {
            Log::critical('Bundled default CV file is missing.', ['path' => $defaultPath]);
            abort(500, 'CV file is unavailable.');
        }

        return new ActiveCv(
            absolutePath: $defaultPath,
            isUploaded: false,
            uploadedAt: null,
        );
    }
}
