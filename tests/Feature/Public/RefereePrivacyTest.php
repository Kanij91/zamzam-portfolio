<?php

declare(strict_types=1);

namespace Tests\Feature\Public;

use App\Models\Referee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RefereePrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_referees_table_has_no_phone_column_in_v1(): void
    {
        $this->assertFalse(Schema::hasColumn('referees', 'phone'));
        $this->assertFalse(Schema::hasColumn('referees', 'private_phone'));
    }

    public function test_public_page_renders_public_referees_without_private_email(): void
    {
        $this->seed();

        Referee::factory()->create([
            'name' => 'Public Referee',
            'position' => 'Senior Systems Engineer',
            'private_email' => 'secret.referee@example.test',
            'is_public' => true,
        ]);

        Referee::factory()->create([
            'name' => 'Hidden Referee',
            'position' => 'Private Advisor',
            'private_email' => 'hidden.referee@example.test',
            'is_public' => false,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Muniir Abubakar');
        $response->assertSee('Thomas Kombo');
        $response->assertSee('Public Referee');
        $response->assertSee('Direct contact details available upon request or via the downloadable CV.');
        $response->assertDontSee('Hidden Referee');
        $response->assertDontSee('secret.referee@example.test');
        $response->assertDontSee('hidden.referee@example.test');
    }
}
