<?php

declare(strict_types=1);

namespace Tests\Feature\Contact;

use App\Livewire\ContactForm;
use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_messages_table_stores_no_ip_or_user_agent_and_renders_kdpa_notice(): void
    {
        $this->seed();

        $this->assertSame([
            'id',
            'name',
            'email',
            'subject',
            'message',
            'read_at',
            'created_at',
            'updated_at',
        ], Schema::getColumnListing('contact_messages'));

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Kenya Data Protection Act, 2019');
    }

    public function test_livewire_contact_form_validates_without_consuming_rate_limit(): void
    {
        for ($i = 0; $i < 4; $i++) {
            Livewire::test(ContactForm::class)
                ->set('name', 'A')
                ->set('email', 'not-an-email')
                ->set('message', 'short')
                ->call('submit')
                ->assertHasErrors(['name', 'email', 'message']);
        }

        $this->assertDatabaseCount('contact_messages', 0);

        for ($i = 1; $i <= 3; $i++) {
            Livewire::test(ContactForm::class)
                ->set('name', 'Recruiter '.$i)
                ->set('email', "recruiter{$i}@example.com")
                ->set('subject', 'ICT Support Role')
                ->set('message', 'We would love to discuss an ICT support opportunity in Mombasa.')
                ->call('submit')
                ->assertHasNoErrors()
                ->assertSet('status', 'sent')
                ->assertSet('name', '')
                ->assertSet('email', '')
                ->assertSet('message', '');
        }

        $this->assertDatabaseCount('contact_messages', 3);
        $this->assertNull(ContactMessage::query()->firstOrFail()->read_at);
    }

    public function test_honeypot_silently_discards_message_while_counting_toward_rate_limit(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            Livewire::test(ContactForm::class)
                ->set('name', 'Bot Visitor')
                ->set('email', 'bot@example.com')
                ->set('message', 'Automated spam message content long enough.')
                ->set('company_website', 'https://spam.example')
                ->call('submit')
                ->assertSet('status', 'sent');
        }

        $this->assertDatabaseCount('contact_messages', 0);

        Livewire::test(ContactForm::class)
            ->set('name', 'Real Visitor')
            ->set('email', 'real@example.com')
            ->set('message', 'Valid message blocked because IP quota was consumed by bot.')
            ->call('submit')
            ->assertSet('status', 'limited');

        $this->travel(601)->seconds();

        Livewire::test(ContactForm::class)
            ->set('name', 'Real Visitor')
            ->set('email', 'real@example.com')
            ->set('message', 'Now the 10-minute window has reset and this succeeds.')
            ->call('submit')
            ->assertSet('status', 'sent');

        $this->assertDatabaseCount('contact_messages', 1);
    }

    public function test_non_js_fallback_endpoint_persists_and_enforces_429_rate_limit(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $response = $this->post('/contact', [
                'name' => 'Fallback Sender '.$i,
                'email' => "sender{$i}@example.com",
                'subject' => '',
                'message' => 'Testing the progressive-enhancement POST fallback endpoint.',
            ]);

            $response->assertStatus(303);
            $response->assertRedirect('/#contact');
            $response->assertSessionHas('contact_status', 'sent');
        }

        $this->assertDatabaseCount('contact_messages', 3);

        $limitedResponse = $this->post('/contact', [
            'name' => 'Fourth Sender',
            'email' => 'fourth@example.com',
            'message' => 'This fourth attempt within 10 minutes must be throttled.',
        ]);

        $limitedResponse->assertStatus(429);
        $this->assertTrue($limitedResponse->headers->has('Retry-After'));
        $this->assertDatabaseCount('contact_messages', 3);
    }
}
