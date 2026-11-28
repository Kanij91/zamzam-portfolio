<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\PhoneNumber;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    public function test_converts_local_kenyan_number_to_e164(): void
    {
        $this->assertSame('+254746666074', PhoneNumber::toE164('0746 666 074'));
        $this->assertSame('+254746666074', PhoneNumber::toE164('+254 746 666 074'));
    }
}
