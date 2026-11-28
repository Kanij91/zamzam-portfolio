<?php

declare(strict_types=1);

namespace App\Services\Data;

use Carbon\CarbonImmutable;

final readonly class ActiveCv
{
    public function __construct(
        public string $absolutePath,
        public bool $isUploaded,
        public ?CarbonImmutable $uploadedAt,
    ) {
    }
}
