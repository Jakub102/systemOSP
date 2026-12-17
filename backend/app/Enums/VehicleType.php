<?php

declare(strict_types=1);

namespace App\Enums;

enum VehicleType: string
{
    case GBA = 'GBA';
    case GCBA = 'GCBA';
    case GBART = 'GBARt';
    case GLBA = 'GLBA';
    case SLRT = 'SLRt';
    case SLOP = 'SLOp';
    case OTHER = 'OTHER';

    public function label(): string
    {
        return match ($this) {
            self::GBA => 'Średni samochód gaśniczy (GBA)',
            self::GCBA => 'Ciężki samochód gaśniczy (GCBA)',
            self::GBART => 'Średni samochód gaśniczy z ratownictwem technicznym (GBARt)',
            self::GLBA => 'Lekki samochód gaśniczy (GLBA)',
            self::SLRT => 'Lekki samochód ratownictwa technicznego (SLRt)',
            self::SLOP => 'Lekki samochód operacyjny (SLOp)',
            self::OTHER => 'Inny pojazd',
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
