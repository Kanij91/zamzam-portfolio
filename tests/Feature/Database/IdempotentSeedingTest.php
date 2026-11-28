<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Models\Profile;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IdempotentSeedingTest extends TestCase
{
    use RefreshDatabase;

    public function test_running_seeders_twice_is_idempotent_and_preserves_admin_edits(): void
    {
        $this->seed();

        $firstCounts = [
            'users' => User::query()->count(),
            'profiles' => Profile::query()->count(),
            'skills' => Skill::query()->count(),
        ];

        $admin = User::query()->firstOrFail();
        $admin->update(['password' => 'Edited-Strong-Passw0rd!']);
        $editedPasswordHash = $admin->fresh()->password;

        $profile = Profile::current();
        $profile->update(['hero_tagline' => 'Custom Admin Tagline']);

        $deletedSkill = Skill::query()->firstOrFail();
        $deletedSkill->delete();

        $this->seed();

        $this->assertSame($firstCounts['users'], User::query()->count());
        $this->assertSame($firstCounts['profiles'], Profile::query()->count());
        $this->assertSame($firstCounts['skills'] - 1, Skill::query()->count());
        $this->assertSame('Custom Admin Tagline', Profile::current()->hero_tagline);
        $this->assertSame($editedPasswordHash, $admin->fresh()->password);
        $this->assertTrue(Hash::check('Edited-Strong-Passw0rd!', $admin->fresh()->password));
    }
}
