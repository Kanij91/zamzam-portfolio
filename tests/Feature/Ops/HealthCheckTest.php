<?php

declare(strict_types=1);

namespace Tests\Feature\Ops;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_healthcheck_returns_stateless_ok_json(): void
    {
        $response = $this->get('/healthz');

        $response->assertOk();
        $response->assertJsonStructure(['status', 'database', 'timestamp']);
        $response->assertJson([
            'status' => 'ok',
            'database' => 'ok',
        ]);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertEmpty($response->headers->getCookies());
    }
}
