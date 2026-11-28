<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SkillCategory;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Skill>
 */
class SkillFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category' => fake()->randomElement(SkillCategory::cases()),
            'name' => fake()->unique()->words(3, true),
            'sort_order' => fake()->numberBetween(1, 10),
            'is_visible' => true,
        ];
    }
}
