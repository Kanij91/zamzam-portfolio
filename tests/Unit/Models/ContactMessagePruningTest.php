<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactMessagePruningTest extends TestCase
{
    use RefreshDatabase;

    public function test_prunable_query_removes_messages_older_than_twelve_months(): void
    {
        $expired = ContactMessage::factory()->create([
            'created_at' => now()->subMonths(12)->subDay(),
        ]);

        $recent = ContactMessage::factory()->create([
            'created_at' => now()->subMonths(11),
        ]);

        $pruned = (new ContactMessage())->pruneAll();

        $this->assertSame(1, $pruned);
        $this->assertDatabaseMissing('contact_messages', ['id' => $expired->id]);
        $this->assertDatabaseHas('contact_messages', ['id' => $recent->id]);
    }
}
