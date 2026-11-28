<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContactMessageResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_message_inbox_badge_view_marks_read_toggle_and_delete(): void
    {
        $this->seed();
        $admin = User::query()->where('email', strtolower((string) config('portfolio.admin.email')))->firstOrFail();

        $unread = ContactMessage::factory()->create([
            'name' => 'Hiring Lead',
            'email' => 'lead@example.com',
            'subject' => 'Interview Invitation',
            'read_at' => null,
        ]);

        $this->assertFalse(ContactMessageResource::canCreate());
        $this->assertFalse(ContactMessageResource::canEdit($unread));
        $this->assertSame('1', ContactMessageResource::getNavigationBadge());

        Livewire::actingAs($admin)
            ->test(ListContactMessages::class)
            ->mountTableAction('view', $unread)
            ->assertSee('Interview Invitation')
            ->unmountTableAction();

        $this->assertTrue($unread->fresh()->isRead());
        $this->assertNull(ContactMessageResource::getNavigationBadge());

        Livewire::actingAs($admin)
            ->test(ListContactMessages::class)
            ->callTableAction('markUnread', $unread);

        $this->assertFalse($unread->fresh()->isRead());
        $this->assertSame('1', ContactMessageResource::getNavigationBadge());

        Livewire::actingAs($admin)
            ->test(ListContactMessages::class)
            ->callTableAction('markRead', $unread);

        $this->assertTrue($unread->fresh()->isRead());

        Livewire::actingAs($admin)
            ->test(ListContactMessages::class)
            ->callTableAction('delete', $unread);

        $this->assertModelMissing($unread);
    }
}
