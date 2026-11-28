<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => 'Zamzam Mohammed',
            'headline' => 'ICT Professional | Computer Hardware, Software & Network Support',
            'hero_tagline' => fake()->sentence(8),
            'hero_lead' => fake()->paragraph(),
            'about_summary' => fake()->paragraphs(2, true),
            'location' => 'Mombasa, Kenya',
            'email' => fake()->safeEmail(),
            'phone' => '0746 666 074',
            'interests' => [
                'Online research & emerging technology trends',
                'Web design and development',
                'Problem-solving and continuous reading',
            ],
            'avatar_path' => null,
            'cv_path' => null,
            'cv_original_name' => null,
            'cv_uploaded_at' => null,
        ];
    }
}
