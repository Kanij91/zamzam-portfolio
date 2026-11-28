<?php

declare(strict_types=1);

namespace App\Services\Data;

use App\Models\Education;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Referee;
use App\Models\Skill;
use Illuminate\Support\Collection;

final readonly class PortfolioData
{
    /**
     * @param  Collection<string, array{label: string, skills: Collection<int, Skill>}>  $skillsByCategory
     * @param  Collection<int, Experience>  $experiences
     * @param  Collection<int, Education>  $education
     * @param  Collection<int, Project>  $projects
     * @param  Collection<int, Referee>  $referees
     * @param  list<string>  $interests
     * @param  list<array{id: string, label: string}>  $sections
     */
    public function __construct(
        public Profile $profile,
        public Collection $skillsByCategory,
        public Collection $experiences,
        public Collection $education,
        public Collection $projects,
        public Collection $referees,
        public array $interests,
        public array $sections,
    ) {
    }
}
