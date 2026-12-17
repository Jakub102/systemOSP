<?php

namespace Database\Seeders;

use App\Enums\QualificationType;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserQualificationSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $today = Carbon::today();

        // Symulacja ewidencji uprawnień dla strażaków z UserSeeder (ID 2–14; bez konta System ID 1):
        // zawiera terminy ważne, wygasające w ciągu 30 dni, przeterminowane oraz kursy bezterminowe.
        $records = [
            // User 2: Jan Kowalski (Admin, Strażak) — wszystko ważne + kurs podstawowy bezterminowy
            [
                'user_id' => 2,
                'type' => QualificationType::MEDICAL_EXAM->value,
                'name' => 'Badania lekarskie',
                'certificate_number' => 'MED/2025/001',
                'issued_at' => $today->copy()->subMonths(10)->toDateString(),
                'expires_at' => $today->copy()->addMonths(26)->toDateString(),
                'notes' => 'Medycyna pracy Gdynia — brak przeciwwskazań',
            ],
            [
                'user_id' => 2,
                'type' => QualificationType::SMOKE_CHAMBER->value,
                'name' => 'Komora dymowa',
                'certificate_number' => 'KD/GD/2024/112',
                'issued_at' => $today->copy()->subYears(2)->toDateString(),
                'expires_at' => $today->copy()->addYears(3)->toDateString(),
                'notes' => 'KM PSP Gdynia',
            ],
            [
                'user_id' => 2,
                'type' => QualificationType::OTHER_COURSE->value,
                'name' => 'Kurs podstawowy strażaków ratowników OSP',
                'certificate_number' => 'OSP/2021/045',
                'issued_at' => $today->copy()->subYears(5)->toDateString(),
                'expires_at' => null,
                'notes' => 'Uprawnienie bezterminowe',
            ],

            // User 3: Adam Nowak (Dowódca, Kierowca, Ratownik) — KPP wygasa za 12 dni!
            [
                'user_id' => 3,
                'type' => QualificationType::MEDICAL_EXAM->value,
                'name' => 'Badania lekarskie',
                'certificate_number' => 'MED/2025/014',
                'issued_at' => $today->copy()->subMonths(6)->toDateString(),
                'expires_at' => $today->copy()->addMonths(30)->toDateString(),
                'notes' => 'Zdolny do działań ratowniczych i kierowania pojazdem uprzywilejowanym',
            ],
            [
                'user_id' => 3,
                'type' => QualificationType::SMOKE_CHAMBER->value,
                'name' => 'Komora dymowa',
                'certificate_number' => 'KD/GD/2025/019',
                'issued_at' => $today->copy()->subMonths(14)->toDateString(),
                'expires_at' => $today->copy()->addMonths(46)->toDateString(),
                'notes' => 'KM PSP Gdynia',
            ],
            [
                'user_id' => 3,
                'type' => QualificationType::KPP_COURSE->value,
                'name' => 'Kurs KPP',
                'certificate_number' => 'KPP/2023/884',
                'issued_at' => $today->copy()->subYears(3)->addDays(12)->toDateString(),
                'expires_at' => $today->copy()->addDays(12)->toDateString(),
                'notes' => 'Wymagana recertyfikacja KPP',
            ],
            [
                'user_id' => 3,
                'type' => QualificationType::OTHER_COURSE->value,
                'name' => 'Kurs kierowców-konserwatorów sprzętu ratowniczego OSP',
                'certificate_number' => 'KK/2022/301',
                'issued_at' => $today->copy()->subYears(4)->toDateString(),
                'expires_at' => null,
                'notes' => 'Uprawnienia na GBA i GCBA',
            ],
            [
                'user_id' => 3,
                'type' => QualificationType::OTHER_COURSE->value,
                'name' => 'Kurs kierujących działaniami ratowniczymi (Dowódca OSP)',
                'certificate_number' => 'DOW/2023/077',
                'issued_at' => $today->copy()->subYears(3)->toDateString(),
                'expires_at' => null,
                'notes' => null,
            ],

            // User 4: Piotr Wiśniewski (Naczelnik, Dowódca, Ratownik) — badania wygasają za 24 dni
            [
                'user_id' => 4,
                'type' => QualificationType::MEDICAL_EXAM->value,
                'name' => 'Badania lekarskie',
                'certificate_number' => 'MED/2023/198',
                'issued_at' => $today->copy()->subYears(3)->addDays(24)->toDateString(),
                'expires_at' => $today->copy()->addDays(24)->toDateString(),
                'notes' => 'Skierowanie do wystawienia przez naczelnika',
            ],
            [
                'user_id' => 4,
                'type' => QualificationType::SMOKE_CHAMBER->value,
                'name' => 'Komora dymowa',
                'certificate_number' => 'KD/GD/2023/088',
                'issued_at' => $today->copy()->subYears(3)->toDateString(),
                'expires_at' => $today->copy()->addYears(2)->toDateString(),
                'notes' => null,
            ],
            [
                'user_id' => 4,
                'type' => QualificationType::KPP_COURSE->value,
                'name' => 'Kurs KPP',
                'certificate_number' => 'KPP/2025/210',
                'issued_at' => $today->copy()->subMonths(9)->toDateString(),
                'expires_at' => $today->copy()->addMonths(27)->toDateString(),
                'notes' => 'Recertyfikacja zdana z wyróżnieniem',
            ],
            [
                'user_id' => 4,
                'type' => QualificationType::OTHER_COURSE->value,
                'name' => 'Kurs naczelników OSP',
                'certificate_number' => 'NACZ/2022/012',
                'issued_at' => $today->copy()->subYears(4)->toDateString(),
                'expires_at' => null,
                'notes' => null,
            ],

            // User 5: Michał Wójcik (Kierowca, Ratownik) — komora dymowa wygasa za 5 dni!
            [
                'user_id' => 5,
                'type' => QualificationType::MEDICAL_EXAM->value,
                'name' => 'Badania lekarskie',
                'certificate_number' => 'MED/2025/055',
                'issued_at' => $today->copy()->subMonths(8)->toDateString(),
                'expires_at' => $today->copy()->addMonths(28)->toDateString(),
                'notes' => 'Zezwolenie na pojazdy uprzywilejowane kat. C',
            ],
            [
                'user_id' => 5,
                'type' => QualificationType::SMOKE_CHAMBER->value,
                'name' => 'Komora dymowa',
                'certificate_number' => 'KD/GD/2021/402',
                'issued_at' => $today->copy()->subYears(5)->addDays(5)->toDateString(),
                'expires_at' => $today->copy()->addDays(5)->toDateString(),
                'notes' => 'Umówić termin w KM PSP Gdynia',
            ],
            [
                'user_id' => 5,
                'type' => QualificationType::KPP_COURSE->value,
                'name' => 'Kurs KPP',
                'certificate_number' => 'KPP/2024/512',
                'issued_at' => $today->copy()->subMonths(18)->toDateString(),
                'expires_at' => $today->copy()->addMonths(18)->toDateString(),
                'notes' => null,
            ],
            [
                'user_id' => 5,
                'type' => QualificationType::OTHER_COURSE->value,
                'name' => 'Kurs kierowców-konserwatorów sprzętu ratowniczego OSP',
                'certificate_number' => 'KK/2023/115',
                'issued_at' => $today->copy()->subYears(3)->toDateString(),
                'expires_at' => null,
                'notes' => null,
            ],

            // User 6: Tomasz Kamiński (Ratownik) — badania lekarskie PRZETERMINOWANE o 14 dni!
            [
                'user_id' => 6,
                'type' => QualificationType::MEDICAL_EXAM->value,
                'name' => 'Badania lekarskie',
                'certificate_number' => 'MED/2023/089',
                'issued_at' => $today->copy()->subYears(3)->subDays(14)->toDateString(),
                'expires_at' => $today->copy()->subDays(14)->toDateString(),
                'notes' => 'PILNE — do czasu odnowienia wykluczony z podziału bojowego',
            ],
            [
                'user_id' => 6,
                'type' => QualificationType::SMOKE_CHAMBER->value,
                'name' => 'Komora dymowa',
                'certificate_number' => 'KD/GD/2024/204',
                'issued_at' => $today->copy()->subYears(2)->toDateString(),
                'expires_at' => $today->copy()->addYears(3)->toDateString(),
                'notes' => null,
            ],
            [
                'user_id' => 6,
                'type' => QualificationType::KPP_COURSE->value,
                'name' => 'Kurs KPP',
                'certificate_number' => 'KPP/2025/091',
                'issued_at' => $today->copy()->subMonths(11)->toDateString(),
                'expires_at' => $today->copy()->addMonths(25)->toDateString(),
                'notes' => null,
            ],

            // User 7: Kamil Zieliński (Kierowca, Ratownik) — KPP PRZETERMINOWANE o 4 dni
            [
                'user_id' => 7,
                'type' => QualificationType::MEDICAL_EXAM->value,
                'name' => 'Badania lekarskie',
                'certificate_number' => 'MED/2025/118',
                'issued_at' => $today->copy()->subMonths(5)->toDateString(),
                'expires_at' => $today->copy()->addMonths(31)->toDateString(),
                'notes' => null,
            ],
            [
                'user_id' => 7,
                'type' => QualificationType::KPP_COURSE->value,
                'name' => 'Kurs KPP',
                'certificate_number' => 'KPP/2023/602',
                'issued_at' => $today->copy()->subYears(3)->subDays(4)->toDateString(),
                'expires_at' => $today->copy()->subDays(4)->toDateString(),
                'notes' => 'Zapisany na najbliższą recertyfikację',
            ],
            [
                'user_id' => 7,
                'type' => QualificationType::OTHER_COURSE->value,
                'name' => 'Kurs ratownictwa technicznego',
                'certificate_number' => 'RT/2024/033',
                'issued_at' => $today->copy()->subYears(2)->toDateString(),
                'expires_at' => null,
                'notes' => 'Obsługa narzędzi hydraulicznych',
            ],

            // User 8: Łukasz Szymański (Ratownik) — badania wygasają za 29 dni
            [
                'user_id' => 8,
                'type' => QualificationType::MEDICAL_EXAM->value,
                'name' => 'Badania lekarskie',
                'certificate_number' => 'MED/2023/311',
                'issued_at' => $today->copy()->subYears(3)->addDays(29)->toDateString(),
                'expires_at' => $today->copy()->addDays(29)->toDateString(),
                'notes' => null,
            ],
            [
                'user_id' => 8,
                'type' => QualificationType::SMOKE_CHAMBER->value,
                'name' => 'Komora dymowa',
                'certificate_number' => 'KD/GD/2025/103',
                'issued_at' => $today->copy()->subMonths(10)->toDateString(),
                'expires_at' => $today->copy()->addMonths(50)->toDateString(),
                'notes' => null,
            ],

            // User 9: Marcin Dąbrowski (Kierowca, Ratownik) — ważne
            [
                'user_id' => 9,
                'type' => QualificationType::MEDICAL_EXAM->value,
                'name' => 'Badania lekarskie',
                'certificate_number' => 'MED/2025/202',
                'issued_at' => $today->copy()->subMonths(7)->toDateString(),
                'expires_at' => $today->copy()->addMonths(29)->toDateString(),
                'notes' => null,
            ],
            [
                'user_id' => 9,
                'type' => QualificationType::OTHER_COURSE->value,
                'name' => 'Patent sternika motorowodnego',
                'certificate_number' => 'SM/2023/9901',
                'issued_at' => $today->copy()->subYears(3)->toDateString(),
                'expires_at' => null,
                'notes' => 'Działania na akwenach wodnych',
            ],

            // User 10: Paweł Kozłowski (Ratownik) — KPP wygasa za 18 dni
            [
                'user_id' => 10,
                'type' => QualificationType::MEDICAL_EXAM->value,
                'name' => 'Badania lekarskie',
                'certificate_number' => 'MED/2024/410',
                'issued_at' => $today->copy()->subYear()->toDateString(),
                'expires_at' => $today->copy()->addYears(2)->toDateString(),
                'notes' => null,
            ],
            [
                'user_id' => 10,
                'type' => QualificationType::KPP_COURSE->value,
                'name' => 'Kurs KPP',
                'certificate_number' => 'KPP/2023/777',
                'issued_at' => $today->copy()->subYears(3)->addDays(18)->toDateString(),
                'expires_at' => $today->copy()->addDays(18)->toDateString(),
                'notes' => null,
            ],

            // User 11: Maciej Jankowski (Dowódca, Ratownik) — wszystko ważne
            [
                'user_id' => 11,
                'type' => QualificationType::MEDICAL_EXAM->value,
                'name' => 'Badania lekarskie',
                'certificate_number' => 'MED/2025/305',
                'issued_at' => $today->copy()->subMonths(4)->toDateString(),
                'expires_at' => $today->copy()->addMonths(32)->toDateString(),
                'notes' => null,
            ],
            [
                'user_id' => 11,
                'type' => QualificationType::SMOKE_CHAMBER->value,
                'name' => 'Komora dymowa',
                'certificate_number' => 'KD/GD/2024/311',
                'issued_at' => $today->copy()->subMonths(20)->toDateString(),
                'expires_at' => $today->copy()->addMonths(40)->toDateString(),
                'notes' => null,
            ],
            [
                'user_id' => 11,
                'type' => QualificationType::OTHER_COURSE->value,
                'name' => 'Kurs pilarza (pilarki spalinowe do drewna)',
                'certificate_number' => 'PIL/2024/044',
                'issued_at' => $today->copy()->subYear()->toDateString(),
                'expires_at' => $today->copy()->addYears(2)->toDateString(),
                'notes' => null,
            ],

            // User 12: Krzysztof Mazur (in_active) — ważne badania + komora wygasła 30 dni temu
            [
                'user_id' => 12,
                'type' => QualificationType::MEDICAL_EXAM->value,
                'name' => 'Badania lekarskie',
                'certificate_number' => 'MED/2024/512',
                'issued_at' => $today->copy()->subMonths(15)->toDateString(),
                'expires_at' => $today->copy()->addMonths(21)->toDateString(),
                'notes' => null,
            ],
            [
                'user_id' => 12,
                'type' => QualificationType::SMOKE_CHAMBER->value,
                'name' => 'Komora dymowa',
                'certificate_number' => 'KD/GD/2021/105',
                'issued_at' => $today->copy()->subYears(5)->subDays(30)->toDateString(),
                'expires_at' => $today->copy()->subDays(30)->toDateString(),
                'notes' => 'Do odnowienia po powrocie do gotowości',
            ],

            // User 13: Marek Krawczyk (Dowódca, Kierowca, Ratownik) — wszystko ważne
            [
                'user_id' => 13,
                'type' => QualificationType::MEDICAL_EXAM->value,
                'name' => 'Badania lekarskie',
                'certificate_number' => 'MED/2025/401',
                'issued_at' => $today->copy()->subMonths(3)->toDateString(),
                'expires_at' => $today->copy()->addMonths(33)->toDateString(),
                'notes' => null,
            ],
            [
                'user_id' => 13,
                'type' => QualificationType::SMOKE_CHAMBER->value,
                'name' => 'Komora dymowa',
                'certificate_number' => 'KD/GD/2025/055',
                'issued_at' => $today->copy()->subMonths(6)->toDateString(),
                'expires_at' => $today->copy()->addMonths(54)->toDateString(),
                'notes' => null,
            ],
            [
                'user_id' => 13,
                'type' => QualificationType::KPP_COURSE->value,
                'name' => 'Kurs KPP',
                'certificate_number' => 'KPP/2025/330',
                'issued_at' => $today->copy()->subMonths(5)->toDateString(),
                'expires_at' => $today->copy()->addMonths(31)->toDateString(),
                'notes' => null,
            ],

            // User 14: Szymon Wróbel (Strażak, in_active) — podstawowe badania wygasają za 9 dni
            [
                'user_id' => 14,
                'type' => QualificationType::MEDICAL_EXAM->value,
                'name' => 'Badania lekarskie',
                'certificate_number' => 'MED/2023/420',
                'issued_at' => $today->copy()->subYears(3)->addDays(9)->toDateString(),
                'expires_at' => $today->copy()->addDays(9)->toDateString(),
                'notes' => null,
            ],
            [
                'user_id' => 14,
                'type' => QualificationType::OTHER_COURSE->value,
                'name' => 'Kurs podstawowy strażaków ratowników OSP',
                'certificate_number' => 'OSP/2024/119',
                'issued_at' => $today->copy()->subYears(2)->toDateString(),
                'expires_at' => null,
                'notes' => null,
            ],
        ];

        $rows = array_map(fn (array $row) => [
            ...$row,
            'created_at' => $now,
            'updated_at' => $now,
        ], $records);

        DB::table('user_qualifications')->insert($rows);
    }
}
