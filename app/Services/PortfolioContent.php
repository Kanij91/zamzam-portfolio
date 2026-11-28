<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SkillCategory;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Referee;
use App\Models\Skill;
use App\Services\Data\PortfolioData;
use Illuminate\Support\Collection;

final class PortfolioContent
{
    public function load(): PortfolioData
    {
        $profile = Profile::current();

        $allSkills = Skill::query()->visible()->ordered()->get();
        $grouped = $allSkills->groupBy(static fn (Skill $skill): string => $skill->category->value);

        /** @var Collection<string, array{label: string, skills: Collection<int, Skill>}> $skillsByCategory */
        $skillsByCategory = collect(SkillCategory::cases())
            ->sortBy(static fn (SkillCategory $category): int => $category->order())
            ->mapWithKeys(static function (SkillCategory $category) use ($grouped): array {
                /** @var Collection<int, Skill> $items */
                $items = $grouped->get($category->value, collect());

                if ($items->isEmpty()) {
                    return [];
                }

                return [
                    $category->value => [
                        'label' => $category->label(),
                        'skills' => $items->values(),
                    ],
                ];
            });

        $experiences = Experience::query()->visible()->ordered()->get();
        $education = Education::query()->ordered()->get();
        $projects = Project::query()->published()->ordered()->get();
        $referees = Referee::query()->publicListing()->get();

        $interests = array_values(array_filter(
            array_map(
                static fn (mixed $item): string => is_string($item) ? trim($item) : '',
                $profile->interests ?? []
            ),
            static fn (string $item): bool => $item !== ''
        ));

        $sections = [
            ['id' => 'about', 'label' => 'About'],
        ];

        if ($skillsByCategory->isNotEmpty()) {
            $sections[] = ['id' => 'skills', 'label' => 'Skills'];
        }

        if ($experiences->isNotEmpty()) {
            $sections[] = ['id' => 'experience', 'label' => 'Experience'];
        }

        if ($projects->isNotEmpty()) {
            $sections[] = ['id' => 'projects', 'label' => 'Projects'];
        }

        if ($education->isNotEmpty()) {
            $sections[] = ['id' => 'education', 'label' => 'Education'];
        }

        if ($interests !== []) {
            $sections[] = ['id' => 'interests', 'label' => 'Interests'];
        }

        if ($referees->isNotEmpty()) {
            $sections[] = ['id' => 'referees', 'label' => 'Referees'];
        }

        $sections[] = ['id' => 'contact', 'label' => 'Contact'];

        return new PortfolioData(
            profile: $profile,
            skillsByCategory: $skillsByCategory,
            experiences: $experiences,
            education: $education,
            projects: $projects,
            referees: $referees,
            interests: $interests,
            sections: $sections,
        );
    }
}
