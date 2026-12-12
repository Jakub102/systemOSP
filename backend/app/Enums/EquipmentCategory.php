<?php

declare(strict_types=1);

namespace App\Enums;

enum EquipmentCategory: string
{
    case BREATHING_APPARATUS = 'breathing_apparatus';
    case HYDRAULIC_RESCUE = 'hydraulic_rescue';
    case MEDICAL = 'medical';
    case PUMPS_AND_HOSES = 'pumps_and_hoses';
    case CUTTING_AND_DEMOLITION = 'cutting_and_demolition';
    case PROTECTIVE_GEAR = 'protective_gear';
    case COMMUNICATION = 'communication';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::BREATHING_APPARATUS => 'Sprzęt ochrony dróg oddechowych (ODO)',
            self::HYDRAULIC_RESCUE => 'Sprzęt ratownictwa technicznego',
            self::MEDICAL => 'Sprzęt medyczny',
            self::PUMPS_AND_HOSES => 'Pompy i armatura wodno-pianowa',
            self::CUTTING_AND_DEMOLITION => 'Pilarki i sprzęt burzący',
            self::PROTECTIVE_GEAR => 'Umundurowanie i ŚOI',
            self::COMMUNICATION => 'Łączność i pomiar',
            self::OTHER => 'Pozostały sprzęt',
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
