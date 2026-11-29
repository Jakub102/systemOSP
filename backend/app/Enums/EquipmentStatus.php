<?php

declare(strict_types=1);

namespace App\Enums;

enum EquipmentStatus: string
{
    case OPERATIONAL = 'operational';
    case MAINTENANCE = 'maintenance';
    case DAMAGED = 'damaged';
    case DECOMMISSIONED = 'decommissioned';

    public function label(): string
    {
        return match ($this) {
            self::OPERATIONAL => 'Sprawny',
            self::MAINTENANCE => 'W serwisie / przeglądzie',
            self::DAMAGED => 'Uszkodzony',
            self::DECOMMISSIONED => 'Wycofany',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
