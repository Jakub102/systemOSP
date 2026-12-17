<?php

declare(strict_types=1);

namespace App\Enums;

enum VehicleStatus: string
{
    case OPERATIONAL = 'operational';
    case MAINTENANCE = 'maintenance';
    case OUT_OF_SERVICE = 'out_of_service';

    public function label(): string
    {
        return match ($this) {
            self::OPERATIONAL => 'W podziale bojowym',
            self::MAINTENANCE => 'W serwisie / przeglądzie',
            self::OUT_OF_SERVICE => 'Wycofany z podziału',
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
