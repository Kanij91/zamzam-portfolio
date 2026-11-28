<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum SkillCategory: string implements HasLabel
{
    case HardwareSoftware = 'hardware_software';
    case NetworkingSurveillance = 'networking_surveillance';
    case DataInformationSystems = 'data_information_systems';

    public function getLabel(): string
    {
        return $this->label();
    }

    public function label(): string
    {
        return match ($this) {
            self::HardwareSoftware => 'Hardware & Software Support',
            self::NetworkingSurveillance => 'Networking & Surveillance',
            self::DataInformationSystems => 'Data & Information Systems',
        };
    }

    public function order(): int
    {
        return match ($this) {
            self::HardwareSoftware => 1,
            self::NetworkingSurveillance => 2,
            self::DataInformationSystems => 3,
        };
    }
}
