<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\SkillCategory;
use App\Filament\Resources\Education\Pages\ManageEducation;
use App\Filament\Resources\Experiences\Pages\CreateExperience;
use App\Filament\Resources\Experiences\Pages\EditExperience;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Referees\Pages\ManageReferees;
use App\Filament\Resources\Skills\Pages\ManageSkills;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Project;
use App\Models\Referee;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PortfolioResourcesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::query()->where('email', strtolower((string) config('portfolio.admin.email')))->firstOrFail();
    }

    public function test_skill_resource_crud(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ManageSkills::class)
            ->callAction('create', [
                'category' => SkillCategory::HardwareSoftware->value,
                'name' => 'Printer & peripheral maintenance',
                'sort_order' => 4,
                'is_visible' => true,
            ])
            ->assertHasNoActionErrors();

        $skill = Skill::query()->where('name', 'Printer & peripheral maintenance')->firstOrFail();

        Livewire::actingAs($this->admin)
            ->test(ManageSkills::class)
            ->callTableAction('edit', $skill, [
                'name' => 'Printer & scanner diagnostics',
                'is_visible' => false,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('skills', [
            'id' => $skill->id,
            'name' => 'Printer & scanner diagnostics',
            'is_visible' => false,
        ]);

        Livewire::actingAs($this->admin)
            ->test(ManageSkills::class)
            ->callTableAction('delete', $skill);

        $this->assertModelMissing($skill);
    }

    public function test_experience_resource_crud(): void
    {
        Livewire::actingAs($this->admin)
            ->test(CreateExperience::class)
            ->fillForm([
                'title' => 'Junior ICT Support Technician',
                'organisation' => 'Mombasa Health Clinic',
                'period_label' => 'May 2025 – Aug 2025',
                'duties' => [
                    ['duty' => 'Configured workstation backups'],
                    ['duty' => 'Maintained clinic LAN'],
                ],
                'sort_order' => 2,
                'is_visible' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $experience = Experience::query()->where('title', 'Junior ICT Support Technician')->firstOrFail();
        $this->assertSame(['Configured workstation backups', 'Maintained clinic LAN'], $experience->duties);

        Livewire::actingAs($this->admin)
            ->test(EditExperience::class, ['record' => $experience->getRouteKey()])
            ->fillForm([
                'period_label' => 'May 2025 – Present',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('May 2025 – Present', $experience->fresh()->period_label);
    }

    public function test_education_resource_crud(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ManageEducation::class)
            ->callAction('create', [
                'qualification' => 'Certificate in Computer Applications',
                'institution' => 'Coast Technical Institute',
                'period_label' => 'Completed 2023',
                'sort_order' => 4,
            ])
            ->assertHasNoActionErrors();

        $entry = Education::query()->where('qualification', 'Certificate in Computer Applications')->firstOrFail();

        Livewire::actingAs($this->admin)
            ->test(ManageEducation::class)
            ->callTableAction('edit', $entry, [
                'period_label' => 'Completed 2022',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Completed 2022', $entry->fresh()->period_label);
    }

    public function test_project_resource_publish_toggle_controls_public_visibility(): void
    {
        Livewire::actingAs($this->admin)
            ->test(CreateProject::class)
            ->fillForm([
                'title' => 'CCTV Uptime Tracker',
                'description' => 'Lightweight monitoring script for IP camera availability.',
                'tags' => ['CCTV', 'Networking'],
                'url' => 'https://example.com/cctv-tracker',
                'sort_order' => 1,
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $project = Project::query()->where('title', 'CCTV Uptime Tracker')->firstOrFail();

        $this->get('/')
            ->assertOk()
            ->assertSee('id="projects"', false)
            ->assertSee('CCTV Uptime Tracker');

        Livewire::actingAs($this->admin)
            ->test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['is_published' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="projects"', false)
            ->assertDontSee('CCTV Uptime Tracker');
    }

    public function test_referee_resource_saves_private_email_without_leaking_publicly(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ManageReferees::class)
            ->callAction('create', [
                'name' => 'Amina Hassan',
                'position' => 'Systems Administrator',
                'sort_order' => 3,
                'is_public' => true,
                'private_email' => 'admin.only.ref@example.test',
            ])
            ->assertHasNoActionErrors();

        $referee = Referee::query()->where('name', 'Amina Hassan')->firstOrFail();
        $this->assertSame('admin.only.ref@example.test', $referee->private_email);

        $this->get('/')
            ->assertOk()
            ->assertSee('Amina Hassan')
            ->assertSee('Systems Administrator')
            ->assertDontSee('admin.only.ref@example.test');
    }
}
