<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Experience;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Experience>
 */
class ExperienceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->jobTitle(),
            'organisation' => fake()->company(),
            'period_label' => '2024 – Present',
            'duties' => [
                fake()->sentence(),
                fake()->sentence(),
            ],
            'sort_order' => 1,
            'is_visible' => true,
        ];
    }
}
