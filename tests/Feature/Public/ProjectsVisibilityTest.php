<?php

declare(strict_types=1);

namespace Tests\Feature\Public;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectsVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_projects_section_and_nav_link_are_hidden_when_no_published_projects_exist(): void
    {
        $this->seed();

        Project::factory()->create([
            'title' => 'Draft Internal Tool',
            'is_published' => false,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('id="projects"', false);
        $response->assertDontSee('href="#projects"', false);
        $response->assertDontSee('Draft Internal Tool');
    }

    public function test_only_published_projects_render_with_monogram_fallback_and_safe_links(): void
    {
        $this->seed();

        Project::factory()->create([
            'title' => 'Campus LAN Monitoring',
            'description' => 'Automated switch uptime monitoring dashboard.',
            'tags' => ['Networking', 'Monitoring'],
            'url' => 'https://example.com/lan-monitor',
            'image_path' => null,
            'is_published' => true,
        ]);

        Project::factory()->create([
            'title' => 'Unpublished Prototype',
            'is_published' => false,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('id="projects"', false);
        $response->assertSee('href="#projects"', false);
        $response->assertSee('Campus LAN Monitoring');
        $response->assertSee('Campus LAN Monitoring monogram');
        $response->assertSee('target="_blank"', false);
        $response->assertSee('rel="noopener noreferrer"', false);
        $response->assertDontSee('Unpublished Prototype');
    }
}
