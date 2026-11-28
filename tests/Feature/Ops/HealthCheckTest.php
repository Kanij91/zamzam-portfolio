<?php

declare(strict_types=1);

namespace Tests\Feature\Ops;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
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

    public function test_healthcheck_returns_503_when_database_probe_fails(): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with('select 1')
            ->andThrow(new RuntimeException('SQLite probe failed'));

        $response = $this->get('/healthz');

        $response->assertStatus(503);
        $response->assertJson([
            'status' => 'error',
            'database' => 'error',
        ]);
        $this->assertStringNotContainsString('SQLite probe failed', (string) $response->getContent());
    }
}
