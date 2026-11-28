<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Referees\RefereeResource;
use App\Filament\Resources\Skills\SkillResource;
use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\Referee;
use App\Models\Skill;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PortfolioStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $unreadCount = ContactMessage::query()->unread()->count();
        $publishedProjects = Project::query()->published()->count();
        $totalProjects = Project::query()->count();
        $activeSkills = Skill::query()->visible()->count();
        $totalReferees = Referee::query()->count();
        $publicReferees = Referee::query()->where('is_public', true)->count();

        return [
            Stat::make('Unread Messages', (string) $unreadCount)
                ->description($unreadCount > 0 ? 'Awaiting review' : 'Inbox caught up')
                ->color($unreadCount > 0 ? 'warning' : 'success')
                ->url(ContactMessageResource::getUrl()),

            Stat::make('Published Projects', "{$publishedProjects} / {$totalProjects}")
                ->description($publishedProjects > 0 ? 'Visible on portfolio' : 'Section hidden until published')
                ->color($publishedProjects > 0 ? 'primary' : 'gray')
                ->url(ProjectResource::getUrl()),

            Stat::make('Active Skills', (string) $activeSkills)
                ->description('Across 3 categories')
                ->color('primary')
                ->url(SkillResource::getUrl()),

            Stat::make('Total Referees', (string) $totalReferees)
                ->description("Public: {$publicReferees}")
                ->color('gray')
                ->url(RefereeResource::getUrl()),
        ];
    }
}
