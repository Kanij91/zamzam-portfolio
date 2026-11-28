<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Education;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Education>
 */
class EducationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'qualification' => 'Diploma in Information Communication Technology',
            'institution' => fake()->company(),
            'period_label' => 'Completed 2021',
            'sort_order' => 1,
        ];
    }
}
