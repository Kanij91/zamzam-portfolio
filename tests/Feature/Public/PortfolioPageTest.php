<?php

declare(strict_types=1);

namespace Tests\Feature\Public;

use App\Models\Experience;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_portfolio_renders_seeded_content_and_semantics(): void
    {
        $this->seed();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<html lang="en">', false);
        $response->assertSee('Skip to content');
        $response->assertSee('<h1', false);
        $response->assertSee('Zamzam Mohammed');
        $response->assertSee('Keeping computers, networks and information systems running reliably');
        $response->assertSee('Kenya Coast National Polytechnic');
        $response->assertSee('mailto:Zamzammoha100@gmail.com', false);
        $response->assertSee('tel:+254746666074', false);
        $response->assertSee('Hardware & Software Support');
        $response->assertSee('Networking & Surveillance');
        $response->assertSee('Data & Information Systems');
        $response->assertSee('ICT Practical Attachment');
        $response->assertSee('Online research & emerging technology trends');
        $response->assertSee('Muniir Abubakar');
        $response->assertSee('Thomas Kombo');
        $response->assertSee('Zamzam Mohammed monogram');
        $response->assertSee('rel="canonical"', false);
        $response->assertSee('property="og:title"', false);

        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertSame(1, substr_count($html, '<h1'));

        $aboutPos = strpos($html, 'id="about"');
        $skillsPos = strpos($html, 'id="skills"');
        $experiencePos = strpos($html, 'id="experience"');
        $educationPos = strpos($html, 'id="education"');
        $interestsPos = strpos($html, 'id="interests"');
        $refereesPos = strpos($html, 'id="referees"');
        $contactPos = strpos($html, 'id="contact"');

        $this->assertNotFalse($aboutPos);
        $this->assertNotFalse($skillsPos);
        $this->assertNotFalse($experiencePos);
        $this->assertNotFalse($educationPos);
        $this->assertNotFalse($interestsPos);
        $this->assertNotFalse($refereesPos);
        $this->assertNotFalse($contactPos);

        $this->assertTrue($aboutPos < $skillsPos);
        $this->assertTrue($skillsPos < $experiencePos);
        $this->assertTrue($experiencePos < $educationPos);
        $this->assertTrue($educationPos < $interestsPos);
        $this->assertTrue($interestsPos < $refereesPos);
        $this->assertTrue($refereesPos < $contactPos);
    }

    public function test_hidden_skills_and_null_experience_metadata_are_handled_cleanly(): void
    {
        $this->seed();

        $skill = Skill::query()->firstOrFail();
        $skill->update(['is_visible' => false]);

        Experience::query()->update([
            'organisation' => null,
            'period_label' => null,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee($skill->name);

        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertSame(1, preg_match('/<section id="experience".*?<\/section>/s', $html, $matches));
        $this->assertStringNotContainsString('null', $matches[0]);
        $this->assertStringContainsString('ICT Practical Attachment', $matches[0]);
    }
}
