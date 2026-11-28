<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class ContactRateLimitExceeded extends RuntimeException
{
    public function __construct(public readonly int $availableInSeconds)
    {
        parent::__construct('Contact rate limit exceeded.');
    }

    public function retryAfterMinutes(): int
    {
        return max(1, (int) ceil($this->availableInSeconds / 60));
    }
}
