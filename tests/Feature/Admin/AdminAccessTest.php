<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Filament\Pages\Auth\Login;
use App\Filament\Widgets\LatestContactMessages;
use App\Filament\Widgets\PortfolioStatsOverview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login_and_registration_or_reset_are_disabled(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/register')->assertNotFound();
        $this->get('/admin/password-reset/request')->assertNotFound();
    }

    public function test_non_admin_user_is_denied_panel_access(): void
    {
        $nonAdmin = User::factory()->create([
            'email' => 'visitor@example.test',
        ]);

        $this->actingAs($nonAdmin)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_authenticated_admin_can_access_dashboard_and_widgets(): void
    {
        $this->seed();
        $admin = User::query()->where('email', strtolower((string) config('portfolio.admin.email')))->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Zamzam Portfolio Admin')
            ->assertSee('noindex, nofollow', false);

        Livewire::actingAs($admin)
            ->test(PortfolioStatsOverview::class)
            ->assertSee('Unread Messages')
            ->assertSee('Published Projects')
            ->assertSee('Active Skills')
            ->assertSee('Total Referees');

        Livewire::actingAs($admin)
            ->test(LatestContactMessages::class)
            ->assertSee('Latest Contact Messages');
    }

    public function test_admin_login_lowercases_email_input(): void
    {
        $admin = User::factory()->create([
            'email' => strtolower((string) config('portfolio.admin.email')),
            'password' => 'Strong-Passw0rd!',
        ]);

        Livewire::test(Login::class)
            ->fillForm([
                'email' => strtoupper($admin->email),
                'password' => 'Strong-Passw0rd!',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
    }
}
