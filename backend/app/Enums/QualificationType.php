<?php

declare(strict_types=1);

namespace App\Enums;

enum QualificationType: string
{
    case MEDICAL_EXAM = 'medical_exam';
    case SMOKE_CHAMBER = 'smoke_chamber';
    case KPP_COURSE = 'kpp_course';
    case OTHER_COURSE = 'other_course';

    public function label(): string
    {
        return match ($this) {
            self::MEDICAL_EXAM => 'Badania lekarskie',
            self::SMOKE_CHAMBER => 'Komora dymowa',
            self::KPP_COURSE => 'Kurs KPP',
            self::OTHER_COURSE => 'Inny kurs',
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
